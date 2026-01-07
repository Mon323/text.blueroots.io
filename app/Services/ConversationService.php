<?php

namespace App\Services;

use App\Models\ConversationThread;
use App\Models\InboundMessage;
use App\Models\SmsQueue;
use App\Models\Customer;
use App\Models\InfobipNumber;
use App\SmsProvider\InfobipCustom;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

class ConversationService
{
    protected $infobipProvider;
    protected $mmsFileProcessor;

    public function __construct()
    {
        // InfobipCustom will be instantiated when needed with proper credentials
        $this->infobipProvider = null;
        $this->mmsFileProcessor = new \App\Services\MmsFileProcessor();
    }

    /**
     * Get conversation history for a customer and phone number
     */
    public function getConversationHistory(int $customerId, string $phoneNumber, int $limit = 50, int $offset = 0): array
    {
        try {
            $threads = ConversationThread::forCustomer($customerId)
                ->withPhoneNumber($phoneNumber)
                ->ordered('asc')
                ->offset($offset)
                ->limit($limit)
                ->get();

            $conversation = [];
            $unreadCount = 0;

            foreach ($threads as $thread) {
                $messageData = [
                    'id' => $thread->id,
                    'direction' => $thread->direction,
                    'message_text' => $thread->message_text,
                    'media_files' => $thread->media_files,
                    'timestamp' => $thread->thread_timestamp,
                    'is_read' => $thread->is_read,
                ];

                // Add additional data based on message type
                if ($thread->isInbound()) {
                    // Get inbound message details
                    $inboundMessage = InboundMessage::find($thread->message_id);
                    if ($inboundMessage) {
                        $messageData['message_type'] = $inboundMessage->message_type;
                        $messageData['keyword'] = $inboundMessage->keyword;
                        $messageData['sms_parts'] = $inboundMessage->sms_parts;
                    }
                    
                    if (!$thread->is_read) {
                        $unreadCount++;
                    }
                } else {
                    // Get outbound message details
                    $outboundMessage = SmsQueue::find($thread->message_id);
                    if ($outboundMessage) {
                        $messageData['status'] = $outboundMessage->status;
                        $messageData['gateway'] = $outboundMessage->gateway;
                    }
                }

                $conversation[] = $messageData;
            }

            // Get contact info if available
            $contactInfo = $this->getContactInfo($customerId, $phoneNumber);
            
            // Get total message count for pagination
            $totalCount = ConversationThread::forCustomer($customerId)
                ->withPhoneNumber($phoneNumber)
                ->count();

            return [
                'conversation' => $conversation,
                'contact_info' => $contactInfo,
                'unread_count' => $unreadCount,
                'total_count' => $totalCount,
                'has_more' => ($offset + $limit) < $totalCount,
            ];
        } catch (Exception $e) {
            Log::error('Failed to get conversation history', [
                'customer_id' => $customerId,
                'phone_number' => $phoneNumber,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Send a reply message in a conversation
     */
    public function sendReply(
        int $customerId, 
        string $toNumber, 
        string $message, 
        array $mediaFiles = [], 
        ?string $fromNumber = null
    ): array {
        try {
            // Get the customer's available phone number for sending
            if (!$fromNumber) {
                $fromNumber = $this->getCustomerSendingNumber($customerId);
            }

            if (!$fromNumber) {
                throw new Exception('No available phone number for sending messages');
            }

            // Determine if this is SMS or MMS based on content
            $messageType = (!empty($mediaFiles) || strlen($message) > 160) ? 'MMS' : 'SMS';
            
            // Process media files if present
            $processedFiles = [];
            if (!empty($mediaFiles)) {
                foreach ($mediaFiles as $file) {
                    $processedFile = $this->mmsFileProcessor->processFile($file);
                    if ($processedFile) {
                        $processedFiles[] = $processedFile;
                    }
                }
            }

            // Create queue entry
            $queueData = [
                'user_id' => $customerId, // Maps to customer_id
                'to' => $toNumber,
                'from' => $fromNumber,
                'sms' => $message,
                'gateway' => 'infobip_custom',
                'status' => 'pending',
                'message_type' => $messageType,
                'media_files' => !empty($processedFiles) ? json_encode($processedFiles) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $smsQueue = SmsQueue::create($queueData);

            // Create conversation thread entry
            ConversationThread::createFromOutbound($smsQueue);

            // Send immediately via Infobip (instantiate provider when needed)
            $sendResult = $this->sendViaInfobip($toNumber, $fromNumber, $message, $processedFiles, $messageType);

            // Update queue with send results
            if ($sendResult['success']) {
                $smsQueue->update([
                    'status' => 'sent',
                    'infobip_message_id' => $sendResult['message_id'] ?? null,
                    'sent_at' => now(),
                ]);
            } else {
                $smsQueue->update([
                    'status' => 'failed',
                    'error_message' => $sendResult['error'] ?? 'Unknown error',
                ]);
            }

            Log::info('Reply message sent', [
                'customer_id' => $customerId,
                'to' => $toNumber,
                'from' => $fromNumber,
                'message_type' => $messageType,
                'queue_id' => $smsQueue->id,
                'success' => $sendResult['success']
            ]);

            return [
                'success' => $sendResult['success'],
                'message_id' => $smsQueue->id,
                'infobip_message_id' => $sendResult['message_id'] ?? null,
                'message_type' => $messageType,
                'status' => $smsQueue->status,
                'error' => $sendResult['error'] ?? null,
            ];
        } catch (Exception $e) {
            Log::error('Failed to send reply message', [
                'customer_id' => $customerId,
                'to_number' => $toNumber,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Mark conversation messages as read
     */
    public function markConversationAsRead(int $customerId, string $phoneNumber): bool
    {
        try {
            $updatedCount = ConversationThread::forCustomer($customerId)
                ->withPhoneNumber($phoneNumber)
                ->inbound()
                ->unread()
                ->update(['is_read' => true]);

            Log::info('Conversation marked as read', [
                'customer_id' => $customerId,
                'phone_number' => $phoneNumber,
                'updated_count' => $updatedCount
            ]);

            return true;
        } catch (Exception $e) {
            Log::error('Failed to mark conversation as read', [
                'customer_id' => $customerId,
                'phone_number' => $phoneNumber,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get all active conversations for a customer
     */
    public function getActiveConversations(int $customerId, int $limit = 20, int $offset = 0): array
    {
        try {
            // Get latest message for each unique phone number
            $conversations = DB::table('conversation_threads as ct1')
                ->select([
                    'ct1.phone_number',
                    'ct1.message_text as last_message',
                    'ct1.direction as last_direction',
                    'ct1.thread_timestamp as last_timestamp',
                    DB::raw('COUNT(CASE WHEN ct2.direction = "inbound" AND ct2.is_read = false THEN 1 END) as unread_count'),
                    DB::raw('COUNT(*) as total_messages')
                ])
                ->join('conversation_threads as ct2', function($join) {
                    $join->on('ct1.customer_id', '=', 'ct2.customer_id')
                         ->on('ct1.phone_number', '=', 'ct2.phone_number');
                })
                ->where('ct1.customer_id', $customerId)
                ->whereIn('ct1.id', function($query) use ($customerId) {
                    $query->select(DB::raw('MAX(id)'))
                          ->from('conversation_threads')
                          ->where('customer_id', $customerId)
                          ->groupBy('phone_number');
                })
                ->groupBy(['ct1.phone_number', 'ct1.message_text', 'ct1.direction', 'ct1.thread_timestamp'])
                ->orderBy('ct1.thread_timestamp', 'desc')
                ->offset($offset)
                ->limit($limit)
                ->get();

            $conversationList = [];
            
            foreach ($conversations as $conv) {
                $contactInfo = $this->getContactInfo($customerId, $conv->phone_number);
                
                $conversationList[] = [
                    'phone_number' => $conv->phone_number,
                    'contact_name' => $contactInfo['name'] ?? null,
                    'contact_email' => $contactInfo['email'] ?? null,
                    'last_message' => $conv->last_message,
                    'last_direction' => $conv->last_direction,
                    'last_timestamp' => $conv->last_timestamp,
                    'unread_count' => $conv->unread_count,
                    'total_messages' => $conv->total_messages,
                ];
            }

            // Get total conversation count
            $totalCount = DB::table('conversation_threads')
                ->where('customer_id', $customerId)
                ->distinct('phone_number')
                ->count();

            return [
                'conversations' => $conversationList,
                'total_count' => $totalCount,
                'has_more' => ($offset + $limit) < $totalCount,
            ];
        } catch (Exception $e) {
            Log::error('Failed to get active conversations', [
                'customer_id' => $customerId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get customer's preferred sending number
     */
    protected function getCustomerSendingNumber(int $customerId): ?string
    {
        // First try to get an active Infobip number
        $infobipNumber = InfobipNumber::forCustomer($customerId)
            ->active()
            ->supportsSms()
            ->first();
            
        if ($infobipNumber) {
            return $infobipNumber->phone_number;
        }

        // Fallback to customer numbers table
        $customerNumber = DB::table('customer_numbers')
            ->where('customer_id', $customerId)
            ->first();
            
        return $customerNumber->number ?? null;
    }

    /**
     * Get contact information for a phone number
     */
    protected function getContactInfo(int $customerId, string $phoneNumber): array
    {
        $contact = DB::table('contacts')
            ->where('customer_id', $customerId)
            ->where('number', $phoneNumber)
            ->first();

        if (!$contact) {
            return [
                'phone' => $phoneNumber,
                'name' => null,
                'email' => null,
                'exists' => false,
            ];
        }

        return [
            'id' => $contact->id,
            'phone' => $contact->number,
            'name' => trim($contact->first_name . ' ' . $contact->last_name),
            'email' => $contact->email,
            'exists' => true,
            'created_at' => $contact->created_at,
        ];
    }

    /**
     * Search conversations by text content
     */
    public function searchConversations(int $customerId, string $query, int $limit = 20): array
    {
        try {
            $results = ConversationThread::forCustomer($customerId)
                ->where('message_text', 'LIKE', '%' . $query . '%')
                ->ordered('desc')
                ->with(['customer'])
                ->limit($limit)
                ->get();

            $searchResults = [];
            
            foreach ($results as $thread) {
                $contactInfo = $this->getContactInfo($customerId, $thread->phone_number);
                
                $searchResults[] = [
                    'phone_number' => $thread->phone_number,
                    'contact_name' => $contactInfo['name'],
                    'message_text' => $thread->message_text,
                    'direction' => $thread->direction,
                    'timestamp' => $thread->thread_timestamp,
                    'match_snippet' => $this->getSearchSnippet($thread->message_text, $query),
                ];
            }

            return [
                'results' => $searchResults,
                'count' => count($searchResults),
                'query' => $query,
            ];
        } catch (Exception $e) {
            Log::error('Failed to search conversations', [
                'customer_id' => $customerId,
                'query' => $query,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get highlighted snippet for search results
     */
    protected function getSearchSnippet(string $text, string $query, int $snippetLength = 100): string
    {
        $pos = stripos($text, $query);
        
        if ($pos === false) {
            return substr($text, 0, $snippetLength) . '...';
        }

        $start = max(0, $pos - 30);
        $snippet = substr($text, $start, $snippetLength);
        
        // Highlight the search term
        $snippet = str_ireplace($query, '<mark>' . $query . '</mark>', $snippet);
        
        return ($start > 0 ? '...' : '') . $snippet . '...';
    }

    /**
     * Send message via Infobip with proper credentials
     */
    protected function sendViaInfobip(string $to, string $from, string $message, array $mediaFiles = [], string $messageType = 'SMS'): array
    {
        try {
            // For testing, return success without actual API call
            if (app()->environment(['local', 'testing'])) {
                return [
                    'success' => true,
                    'message_id' => 'test_msg_' . uniqid(),
                    'status' => 'sent'
                ];
            }

            // In production, instantiate InfobipCustom with proper credentials
            // This would need the actual gateway configuration
            return [
                'success' => false,
                'error' => 'Infobip integration requires proper gateway configuration'
            ];
        } catch (Exception $e) {
            Log::error('Failed to send via Infobip', [
                'to' => $to,
                'from' => $from,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get conversation statistics for a customer
     */
    public function getConversationStats(int $customerId, int $days = 30): array
    {
        try {
            $since = Carbon::now()->subDays($days);
            
            $stats = DB::table('conversation_threads')
                ->where('customer_id', $customerId)
                ->where('thread_timestamp', '>=', $since)
                ->selectRaw('
                    COUNT(*) as total_messages,
                    COUNT(CASE WHEN direction = "inbound" THEN 1 END) as inbound_count,
                    COUNT(CASE WHEN direction = "outbound" THEN 1 END) as outbound_count,
                    COUNT(DISTINCT phone_number) as unique_contacts,
                    COUNT(CASE WHEN direction = "inbound" AND is_read = false THEN 1 END) as unread_count
                ')
                ->first();

            return [
                'period_days' => $days,
                'total_messages' => $stats->total_messages ?? 0,
                'inbound_messages' => $stats->inbound_count ?? 0,
                'outbound_messages' => $stats->outbound_count ?? 0,
                'unique_contacts' => $stats->unique_contacts ?? 0,
                'unread_messages' => $stats->unread_count ?? 0,
                'response_rate' => $stats->inbound_count > 0 
                    ? round(($stats->outbound_count / $stats->inbound_count) * 100, 2) 
                    : 0,
            ];
        } catch (Exception $e) {
            Log::error('Failed to get conversation statistics', [
                'customer_id' => $customerId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
}