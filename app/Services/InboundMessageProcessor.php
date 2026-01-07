<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\InboundMessage;
use App\Models\ConversationThread;
use App\Models\InfobipNumber;

class InboundMessageProcessor
{
    protected $autoReplyService;
    protected $keywordProcessor;
    protected $costTracker;
    
    public function __construct()
    {
        $this->autoReplyService = new AutoReplyService();
        $this->keywordProcessor = new KeywordProcessor();
        $this->costTracker = new CostTracker();
    }

    /**
     * Process inbound SMS message from InfoBip webhook
     */
    public function processSmsInbound($payload)
    {
        Log::info('Processing inbound SMS message', [
            'message_count' => count($payload['results'] ?? []),
            'payload_sample' => isset($payload['results'][0]) ? [
                'from' => $payload['results'][0]['sender'] ?? $payload['results'][0]['from'] ?? 'unknown',
                'to' => $payload['results'][0]['destination'] ?? $payload['results'][0]['to'] ?? 'unknown',
                'text_preview' => isset($payload['results'][0]['content'][0]['text']) ? 
                    substr($payload['results'][0]['content'][0]['text'], 0, 50) : 
                    substr($payload['results'][0]['text'] ?? '', 0, 50)
            ] : 'no_results'
        ]);

        try {
            $results = $payload['results'] ?? [];
            $processedCount = 0;
            $errorCount = 0;

            foreach ($results as $message) {
                try {
                    $this->processSingleSmsMessage($message);
                    $processedCount++;
                } catch (\Exception $e) {
                    Log::error('Failed to process individual SMS message', [
                        'message' => $message,
                        'error' => $e->getMessage()
                    ]);
                    $errorCount++;
                }
            }

            Log::info('Inbound SMS processing completed', [
                'processed' => $processedCount,
                'errors' => $errorCount
            ]);

            return [
                'status' => 'success',
                'processed' => $processedCount,
                'errors' => $errorCount
            ];

        } catch (\Exception $e) {
            Log::error('Inbound SMS processing failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process inbound MMS message from InfoBip webhook
     */
    public function processMmsInbound($payload)
    {
        Log::info('Processing inbound MMS message', [
            'message_count' => $payload['messageCount'] ?? 0,
            'payload' => $payload
        ]);

        try {
            $results = $payload['results'] ?? [];
            $processedCount = 0;
            $errorCount = 0;

            foreach ($results as $message) {
                try {
                    $this->processSingleMmsMessage($message);
                    $processedCount++;
                } catch (\Exception $e) {
                    Log::error('Failed to process individual MMS message', [
                        'message' => $message,
                        'error' => $e->getMessage()
                    ]);
                    $errorCount++;
                }
            }

            Log::info('Inbound MMS processing completed', [
                'processed' => $processedCount,
                'errors' => $errorCount
            ]);

            return [
                'status' => 'success',
                'processed' => $processedCount,
                'errors' => $errorCount
            ];

        } catch (\Exception $e) {
            Log::error('Inbound MMS processing failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Process individual SMS message
     */
    protected function processSingleSmsMessage($message)
    {
        // Map Infobip webhook field names to our expected format
        $from = $message['sender'] ?? $message['from'] ?? null;
        $to = $message['destination'] ?? $message['to'] ?? null;
        
        // Extract text from content array (Infobip format)
        $text = '';
        $cleanText = '';
        $keyword = null;
        
        if (isset($message['content']) && is_array($message['content'])) {
            foreach ($message['content'] as $content) {
                if ($content['type'] === 'TEXT') {
                    $text = $content['text'] ?? '';
                    $cleanText = $content['cleanText'] ?? $text;
                    $keyword = $content['keyword'] ?? null;
                    break;
                }
            }
        } else {
            // Fallback for other formats
            $text = $message['text'] ?? '';
            $cleanText = $message['cleanText'] ?? $text;
            $keyword = $message['keyword'] ?? null;
        }
        
        $receivedAt = $message['receivedAt'] ?? null;
        $messageId = $message['messageId'] ?? null;
        $smsCount = $message['smsCount'] ?? 1;
        $price = $message['price'] ?? null;

        if (!$from || !$to || !$messageId) {
            throw new \Exception('Missing required fields: from, to, or messageId');
        }

        Log::info('Processing SMS message', [
            'from' => $from,
            'to' => $to,
            'message_id' => $messageId,
            'keyword' => $keyword,
            'text_length' => strlen($text)
        ]);

        // Find the customer who owns this phone number
        $customer = $this->findCustomerByNumber($to);
        
        if (!$customer) {
            Log::warning('No customer found for inbound SMS number', [
                'to_number' => $to,
                'from' => $from
            ]);
            return;
        }

        // STORE IN UTC: Keep consistent UTC storage, convert to user timezone on frontend
        $normalizedReceivedAt = $receivedAt ? 
            Carbon::parse($receivedAt)->utc() : 
            now()->utc();

        // Store the inbound message using new model
        $inboundMessage = InboundMessage::create([
            'customer_id' => $customer->id,
            'from_number' => $from,
            'to_number' => $to,
            'message_text' => $text,
            'clean_text' => $cleanText,
            'keyword' => $keyword,
            'message_type' => 'SMS',
            'infobip_message_id' => $messageId,
            'received_at' => $normalizedReceivedAt,
            'sms_parts' => $smsCount,
            'price_per_message' => $price['pricePerMessage'] ?? null,
            'currency' => $price['currency'] ?? 'EUR',
            'status' => 'pending',
            'webhook_data' => $message, // Store original webhook data
        ]);

        // Update or create contact record
        $this->updateOrCreateContact($customer->id, $from, $text);

        // Process keyword if present
        if ($keyword) {
            $this->keywordProcessor->processKeyword($keyword, $from, $to, $text, $customer->id);
        }

        // Check for auto-reply rules
        $this->autoReplyService->processAutoReply($customer->id, $from, $to, $text, $keyword);

        // Create conversation thread entry
        ConversationThread::createFromInbound($inboundMessage);

        // Mark message as processed
        $inboundMessage->markAsProcessed();

        Log::info('SMS message processed successfully', [
            'inbound_message_id' => $inboundMessage->id,
            'customer_id' => $customer->id,
            'from' => $from
        ]);
    }

    /**
     * Process individual MMS message
     */
    protected function processSingleMmsMessage($message)
    {
        // Map Infobip webhook field names to our expected format
        $from = $message['sender'] ?? $message['from'] ?? null;
        $to = $message['destination'] ?? $message['to'] ?? null;
        
        // Extract text and media from content array (Infobip format)
        $text = '';
        $media = [];
        
        if (isset($message['content']) && is_array($message['content'])) {
            foreach ($message['content'] as $content) {
                if ($content['type'] === 'TEXT') {
                    $text = $content['text'] ?? '';
                } elseif ($content['type'] === 'IMAGE' || $content['type'] === 'VIDEO' || $content['type'] === 'AUDIO') {
                    $media[] = [
                        'url' => $content['url'] ?? null,
                        'contentType' => $this->getMimeTypeFromType($content['type']),
                        'type' => $content['type']
                    ];
                }
            }
        } else {
            // Fallback for other formats
            $text = $message['text'] ?? '';
            $media = $message['media'] ?? [];
        }
        
        $messageId = $message['messageId'] ?? null;
        $receivedAt = $message['receivedAt'] ?? null;
        $price = $message['price'] ?? null;

        if (!$from || !$to || !$messageId) {
            throw new \Exception('Missing required fields: from, to, or messageId');
        }

        Log::info('Processing MMS message', [
            'from' => $from,
            'to' => $to,
            'message_id' => $messageId,
            'media_count' => count($media),
            'text_length' => strlen($text)
        ]);

        // Find the customer who owns this phone number
        $customer = $this->findCustomerByNumber($to);
        
        if (!$customer) {
            Log::warning('No customer found for inbound MMS number', [
                'to_number' => $to,
                'from' => $from
            ]);
            return;
        }

        // Download and store media files if present
        $mediaFiles = [];
        foreach ($media as $mediaItem) {
            try {
                $mediaFile = $this->downloadAndStoreMedia($mediaItem, $messageId);
                if ($mediaFile) {
                    $mediaFiles[] = $mediaFile;
                }
            } catch (\Exception $e) {
                Log::error('Failed to download MMS media', [
                    'media_item' => $mediaItem,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Store the inbound MMS message
        $inboundMessageId = $this->storeInboundMessage([
            'customer_id' => $customer->id,
            'from_number' => $from,
            'to_number' => $to,
            'message_text' => $text,
            'message_type' => 'MMS',
            'infobip_message_id' => $messageId,
            'received_at' => $receivedAt ? Carbon::parse($receivedAt)->utc() : now()->utc(),
            'media_files' => json_encode($mediaFiles),
            'media_count' => count($mediaFiles),
            'price_per_message' => $price['pricePerMessage'] ?? null,
            'currency' => $price['currency'] ?? 'EUR'
        ]);

        // Update or create contact record
        $this->updateOrCreateContact($customer->id, $from, $text);

        // Check for auto-reply rules (MMS can also trigger auto-replies)
        $this->autoReplyService->processAutoReply($customer->id, $from, $to, $text, null, 'MMS');

        // Update conversation thread
        $this->updateConversationThread($customer->id, $from, $to, $text, 'inbound', $mediaFiles);

        Log::info('MMS message processed successfully', [
            'inbound_message_id' => $inboundMessageId,
            'customer_id' => $customer->id,
            'from' => $from,
            'media_files' => count($mediaFiles)
        ]);
    }

    /**
     * Find customer by phone number
     */
    protected function findCustomerByNumber($phoneNumber)
    {
        $normalizedNumber = $this->normalizePhoneNumber($phoneNumber);
        
        // First check InfobipNumber table (preferred for two-way messaging)
        $infobipNumber = InfobipNumber::where('phone_number', $normalizedNumber)
            ->orWhere('phone_number', $phoneNumber)
            ->active()
            ->first();
            
        if ($infobipNumber) {
            return Customer::find($infobipNumber->customer_id);
        }
        
        // Check customer numbers table 
        $customerNumber = DB::table('customer_numbers')
            ->where('number', $normalizedNumber)
            ->orWhere('number', $phoneNumber)
            ->first();

        if ($customerNumber) {
            return Customer::find($customerNumber->customer_id);
        }

        // Fallback: check if number exists in any customer's sender IDs
        $senderIdNumber = DB::table('sender_ids')
            ->where('sender_id', $normalizedNumber)
            ->orWhere('sender_id', $phoneNumber)
            ->first();

        if ($senderIdNumber) {
            return DB::table('customers')->where('id', $senderIdNumber->customer_id)->first();
        }

        return null;
    }

    /**
     * Store inbound message in database
     */
    protected function storeInboundMessage($data)
    {
        $inboundMessageId = DB::table('inbound_messages')->insertGetId([
            'customer_id' => $data['customer_id'],
            'from_number' => $data['from_number'],
            'to_number' => $data['to_number'],
            'message_text' => $data['message_text'],
            'clean_text' => $data['clean_text'] ?? null,
            'keyword' => $data['keyword'] ?? null,
            'message_type' => $data['message_type'],
            'infobip_message_id' => $data['infobip_message_id'],
            'received_at' => $data['received_at'],
            'sms_parts' => $data['sms_parts'] ?? 1,
            'media_files' => $data['media_files'] ?? null,
            'media_count' => $data['media_count'] ?? 0,
            'price_per_message' => $data['price_per_message'],
            'currency' => $data['currency'],
            'processed_at' => now(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return $inboundMessageId;
    }

    /**
     * Update or create contact record
     */
    protected function updateOrCreateContact($customerId, $phoneNumber, $messageText)
    {
        $normalizedNumber = $this->normalizePhoneNumber($phoneNumber);
        
        try {
            $contact = Contact::where('customer_id', $customerId)
                ->where('number', $normalizedNumber)
                ->first();

            if ($contact) {
                // Update existing contact
                $contact->update([
                    'last_message_at' => now(),
                    'last_message_text' => substr($messageText, 0, 255),
                    'message_count' => DB::raw('message_count + 1'),
                    'updated_at' => now()
                ]);
            } else {
                // Create new contact
                Contact::create([
                    'customer_id' => $customerId,
                    'number' => $normalizedNumber,
                    'contact_dial_code' => $this->extractDialCode($phoneNumber),
                    'first_name' => null, // Will be updated if user provides info
                    'last_name' => null,
                    'last_message_at' => now(),
                    'last_message_text' => substr($messageText, 0, 255),
                    'message_count' => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            Log::info('Contact updated/created for inbound message', [
                'customer_id' => $customerId,
                'phone_number' => $normalizedNumber
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update/create contact', [
                'customer_id' => $customerId,
                'phone_number' => $normalizedNumber,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Update conversation thread
     */
    protected function updateConversationThread($customerId, $from, $to, $text, $direction, $mediaFiles = [])
    {
        try {
            DB::table('conversation_threads')->insert([
                'customer_id' => $customerId,
                'phone_number' => $from,
                'direction' => $direction, // 'inbound' or 'outbound'
                'message_text' => $text,
                'media_files' => !empty($mediaFiles) ? json_encode($mediaFiles) : null,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update conversation thread', [
                'error' => $e->getMessage(),
                'customer_id' => $customerId,
                'from' => $from
            ]);
        }
    }

    /**
     * Download and store media files from MMS
     */
    protected function downloadAndStoreMedia($mediaItem, $messageId)
    {
        try {
            $mediaUrl = $mediaItem['url'] ?? null;
            $mediaType = $mediaItem['contentType'] ?? 'application/octet-stream';
            $mediaSize = $mediaItem['contentLength'] ?? 0;

            if (!$mediaUrl) {
                return null;
            }

            // Create unique filename
            $extension = $this->getExtensionFromMimeType($mediaType);
            $filename = 'inbound_' . $messageId . '_' . uniqid() . '.' . $extension;
            $storagePath = storage_path('app/public/inbound_media/' . $filename);

            // Create directory if it doesn't exist
            $directory = dirname($storagePath);
            if (!file_exists($directory)) {
                mkdir($directory, 0755, true);
            }

            // Download the media file
            $client = new \GuzzleHttp\Client(['verify' => false]);
            $response = $client->get($mediaUrl);

            if ($response->getStatusCode() === 200) {
                file_put_contents($storagePath, $response->getBody());

                Log::info('Downloaded inbound media file', [
                    'filename' => $filename,
                    'size' => filesize($storagePath),
                    'type' => $mediaType
                ]);

                return [
                    'filename' => $filename,
                    'original_url' => $mediaUrl,
                    'local_path' => $storagePath,
                    'public_url' => asset('storage/inbound_media/' . $filename),
                    'content_type' => $mediaType,
                    'size' => filesize($storagePath)
                ];
            }

        } catch (\Exception $e) {
            Log::error('Failed to download inbound media', [
                'media_item' => $mediaItem,
                'error' => $e->getMessage()
            ]);
        }

        return null;
    }

    /**
     * Get statistics for inbound messages
     */
    public function getInboundStats($customerId = null, $period = '24_hours')
    {
        $cacheKey = $customerId ? "inbound_stats_{$customerId}_{$period}" : "inbound_stats_all_{$period}";
        
        return Cache::remember($cacheKey, 1800, function () use ($customerId, $period) {
            $dateRange = $this->getDateRange($period);
            
            $query = DB::table('inbound_messages')
                ->whereBetween('received_at', [$dateRange['start'], $dateRange['end']]);

            if ($customerId) {
                $query->where('customer_id', $customerId);
            }

            $stats = $query->selectRaw('
                COUNT(*) as total_messages,
                COUNT(CASE WHEN message_type = "SMS" THEN 1 END) as sms_count,
                COUNT(CASE WHEN message_type = "MMS" THEN 1 END) as mms_count,
                COUNT(DISTINCT from_number) as unique_senders,
                COUNT(CASE WHEN keyword IS NOT NULL THEN 1 END) as keyword_messages,
                AVG(CHAR_LENGTH(message_text)) as avg_message_length
            ')->first();

            return $stats;
        });
    }

    /**
     * Helper methods
     */
    protected function normalizePhoneNumber($number)
    {
        // Remove all non-digits and ensure consistent format
        return preg_replace('/[^0-9]/', '', $number);
    }

    protected function extractDialCode($phoneNumber)
    {
        // Simple dial code extraction - can be enhanced with proper country code logic
        $normalized = $this->normalizePhoneNumber($phoneNumber);
        
        if (strlen($normalized) > 10) {
            return '+' . substr($normalized, 0, -10);
        }
        
        return '+1'; // Default to US
    }

    protected function getExtensionFromMimeType($mimeType)
    {
        $mimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'audio/mpeg' => 'mp3',
            'audio/wav' => 'wav',
            'application/pdf' => 'pdf',
        ];

        return $mimeToExt[$mimeType] ?? 'bin';
    }

    protected function getMimeTypeFromType($type)
    {
        $typeToMime = [
            'IMAGE' => 'image/jpeg',
            'VIDEO' => 'video/mp4',
            'AUDIO' => 'audio/mpeg',
            'PDF' => 'application/pdf',
        ];

        return $typeToMime[$type] ?? 'application/octet-stream';
    }

    protected function getDateRange($period)
    {
        switch ($period) {
            case '1_hour':
                return ['start' => Carbon::now()->subHour(), 'end' => Carbon::now()];
            case '24_hours':
                return ['start' => Carbon::now()->subDay(), 'end' => Carbon::now()];
            case '7_days':
                return ['start' => Carbon::now()->subDays(7), 'end' => Carbon::now()];
            case '30_days':
                return ['start' => Carbon::now()->subDays(30), 'end' => Carbon::now()];
            default:
                return ['start' => Carbon::now()->subDay(), 'end' => Carbon::now()];
        }
    }
}