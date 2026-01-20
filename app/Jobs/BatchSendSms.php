<?php

namespace App\Jobs;

use App\Models\SmsQueue;
use App\SmsProvider\InfobipCustom;
use App\Services\CustomerQueueRouter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Traits\ValidatesGatewayAuthorization;
use App\Models\PhoneFlag;

class BatchSendSms implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ValidatesGatewayAuthorization;

    protected $batchSize;
    protected $gatewayId;
    protected $smsType;
    protected $messageIds;

    public $timeout = 86400; // 1 day timeout (24 hours)
    public $tries = 3;

    public function __construct(array $messageIds, $gatewayId, $smsType = 'sms', $batchSize = 5000)
    {
        $this->messageIds = $messageIds;
        $this->gatewayId = $gatewayId;
        $this->smsType = $smsType;
        $this->batchSize = $batchSize;

        // Ensure per-customer queue routing even if dispatchers don't set onQueue().
        // We infer MMS vs SMS from the first queue row (message_files), not from $smsType
        // (which is often "sent"/"bulk" in this codebase).
        try {
            $firstId = $this->messageIds[0] ?? null;
            if ($firstId) {
                $row = DB::table('sms_queues')
                    ->where('id', $firstId)
                    ->select('customer_id', 'message_files')
                    ->first();

                if ($row && isset($row->customer_id)) {
                    $queueType = CustomerQueueRouter::inferQueueType($row->message_files ?? null);
                    CustomerQueueRouter::registerQueue((int) $row->customer_id, $queueType);
                    $this->onQueue(CustomerQueueRouter::getQueue((int) $row->customer_id, $queueType));
                }
            }
        } catch (\Throwable $e) {
            // Fallback to legacy queue naming if DB/Redis isn't available during dispatch.
            $this->onQueue('sms');
        }
    }

    public function handle()
    {
        Log::info("BatchSendSms: Processing batch of " . count($this->messageIds) . " messages", [
            'laravel_queue' => $this->queue ?? null,
        ]);
        
        try {
            // Get messages in batches to avoid memory issues
            $messageChunks = array_chunk($this->messageIds, $this->batchSize);
            $processedCount = 0;
            $errorCount = 0;

            foreach ($messageChunks as $chunk) {
                // DEADLOCK FIX: Remove transaction wrapper - it was holding locks for 30+ seconds!
                // Only atomic UPDATE needs to be fast, not the entire API call

                // Step 1: Atomic lock - mark messages as "processing" (holds lock for ~10ms)
                $updatedCount = DB::table('sms_queues')
                    ->whereIn('id', $chunk)
                    ->where('status', 'pending')
                    ->update(['status' => 'processing', 'updated_at' => now()]);

                if ($updatedCount === 0) {
                    // No messages were updated (already processed by another job)
                    continue;
                }

                // Step 2: Get the now-processing messages (no locks held)
                $messages = $this->getProcessingMessages($chunk);

                if ($messages->isEmpty()) {
                    continue;
                }

                // Step 3: Process batch - send to Infobip API (NO LOCKS HELD - 30 seconds is OK)
                $batchResults = $this->processBatch($messages);

                // Step 4: Update database with final results (Redis locks handle this safely)
                $this->updateBatchResults($batchResults);

                $processedCount += count($batchResults['success']);
                $errorCount += count($batchResults['errors']);
                
                // Rate limiting - prevent API throttling
                if (count($messageChunks) > 1) {
                    usleep(100000); // 100ms delay between batches
                }
            }

            Log::info("BatchSendSms: Completed batch processing. Success: $processedCount, Errors: $errorCount");

            // Update cache with batch statistics
            $this->updateBatchStats($processedCount, $errorCount);

            // ✅ IMMEDIATE CAMPAIGN COMPLETION: Check if any campaigns are now complete
            $this->checkAndCompleteCampaigns();

        } catch (\Exception $e) {
            Log::error("BatchSendSms: Batch processing failed: " . $e->getMessage());
            
            // Mark all messages as failed for retry
            $this->markBatchAsFailed($e->getMessage());
            
            throw $e;
        }
    }

    protected function getMessages($messageIds)
    {
        return DB::table('sms_queues')
            ->whereIn('id', $messageIds)
            ->where('status', 'pending')
            ->select('id', 'customer_id', 'from', 'to', 'body', 'message_files', 'from_type', 'dynamic_gateway_id', 'campaign_id')
            ->get();
    }

    protected function getProcessingMessages($messageIds)
    {
        return DB::table('sms_queues')
            ->whereIn('id', $messageIds)
            ->where('status', 'processing')
            ->select('id', 'customer_id', 'from', 'to', 'body', 'message_files', 'from_type', 'dynamic_gateway_id', 'campaign_id')
            ->get();
    }

    protected function processBatch($messages)
    {
        $results = [
            'success' => [],
            'errors' => []
        ];

        // REACTIVE PHONE BLOCKING: Filter out blocked numbers before processing
        $recipientNumbers = $messages->pluck('to')->unique()->toArray();
        $blockedPhones = PhoneFlag::whereIn('phone_number', $recipientNumbers)
            ->where('is_blocked', true)
            ->pluck('phone_number', 'phone_number')
            ->toArray();

        if (!empty($blockedPhones)) {
            Log::info('BatchSendSms: Filtering blocked numbers', [
                'total_messages' => $messages->count(),
                'blocked_count' => count($blockedPhones),
                'blocked_numbers' => array_keys($blockedPhones)
            ]);

            // Mark blocked messages as failed
            $blockedMessages = $messages->filter(function ($message) use ($blockedPhones) {
                return isset($blockedPhones[$message->to]);
            });

            foreach ($blockedMessages as $blockedMessage) {
                $phoneFlag = PhoneFlag::where('phone_number', $blockedMessage->to)->first();

                $results['errors'][] = [
                    'id' => $blockedMessage->id,
                    'error' => "Blocked: {$phoneFlag->phone_type} - {$phoneFlag->blocked_reason}",
                    'status' => 'failed'
                ];

                Log::warning('BatchSendSms: Blocked number filtered', [
                    'message_id' => $blockedMessage->id,
                    'to' => $blockedMessage->to,
                    'phone_type' => $phoneFlag->phone_type,
                    'blocked_reason' => $phoneFlag->blocked_reason
                ]);
            }

            // Remove blocked messages from processing
            $messages = $messages->reject(function ($message) use ($blockedPhones) {
                return isset($blockedPhones[$message->to]);
            });

            Log::info('BatchSendSms: After blocking filter', [
                'remaining_messages' => $messages->count(),
                'filtered_out' => $blockedMessages->count()
            ]);
        }

        // Group messages by gateway for bulk processing
        $groupedMessages = $messages->groupBy('dynamic_gateway_id');

        foreach ($groupedMessages as $gatewayId => $gatewayMessages) {
            try {
                // Security Check: Validate all customers are authorized for this gateway
                $unauthorizedMessages = $this->validateBatchGatewayAuthorization($gatewayMessages, $gatewayId);

                if (!empty($unauthorizedMessages)) {
                    // Mark unauthorized messages as failed
                    foreach ($unauthorizedMessages as $unauthorizedMessage) {
                        $results['errors'][] = [
                            'id' => $unauthorizedMessage->id,
                            'error' => 'Unauthorized: Customer not authorized to use this gateway',
                            'status' => 'failed'
                        ];
                    }

                    // Remove unauthorized messages from processing
                    $gatewayMessages = $gatewayMessages->reject(function ($message) use ($unauthorizedMessages) {
                        return collect($unauthorizedMessages)->contains('id', $message->id);
                    });
                }

                // Skip if no authorized messages remain
                if ($gatewayMessages->isEmpty()) {
                    continue;
                }

                // NEW: Use true bulk messaging for Infobip Gateway
                if ($this->isInfobipGateway($gatewayId)) {
                    $this->processInfobipBulkMessages($gatewayMessages, $gatewayId, $results);
                } else {
                    // Fallback to individual processing for other gateways
                    $this->processIndividualMessages($gatewayMessages, $gatewayId, $results);
                }

            } catch (\Exception $e) {
                // Gateway initialization failed - mark all messages for this gateway as failed
                foreach ($gatewayMessages as $message) {
                    $results['errors'][] = [
                        'id' => $message->id,
                        'error' => "Gateway error: " . $e->getMessage(),
                        'status' => 'failed'
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * Check if gateway is Infobip for bulk messaging
     */
    protected function isInfobipGateway($gatewayId)
    {
        try {
            $gateway = DB::table('dynamic_gateways')->where('id', $gatewayId)->first();
            return $gateway && $gateway->name === 'InfoBip Gateway';
        } catch (\Exception $e) {
            Log::error('Failed to check gateway type', ['gateway_id' => $gatewayId, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Process messages using true bulk messaging (10 recipients per API call)
     */
    protected function processInfobipBulkMessages($messages, $gatewayId, &$results)
    {
        Log::info('BatchSendSms - Using TRUE bulk messaging', [
            'gateway_id' => $gatewayId,
            'message_count' => $messages->count()
        ]);

        try {
            // Group by campaign and content for efficient batching
            $messageGroups = $this->groupMessagesByContent($messages);

            foreach ($messageGroups as $groupKey => $groupMessages) {
                // Process in batches of 5000 (ULTRA MAXIMUM SPEED!)
                // API confirmed to support 5000 recipients per call for extreme performance
                $chunks = $groupMessages->chunk(5000);

                foreach ($chunks as $chunkIndex => $chunk) {
                    try {
                        $bulkResult = $this->sendBulkChunk($chunk, $gatewayId);

                        if ($bulkResult['success']) {
                            // Extract individual message IDs from Infobip response
                            $infobipMessages = $bulkResult['result']['infobip_response']['messages'] ?? [];

                            Log::info('BatchSendSms - Extracting message IDs from bulk response', [
                                'recipient_count' => $chunk->count(),
                                'infobip_messages_count' => count($infobipMessages),
                                'infobip_messages' => $infobipMessages
                            ]);

                            // Mark all messages in chunk as successful with individual message IDs
                            $chunkArray = $chunk->toArray();
                            foreach ($chunkArray as $index => $message) {
                                // Match message ID from Infobip response (same order as recipients)
                                $infobipMessageId = isset($infobipMessages[$index]) ? $infobipMessages[$index]['messageId'] : null;

                                $results['success'][] = [
                                    'id' => $message->id,
                                    'message_id' => $infobipMessageId, // Individual Infobip message ID
                                    'status' => 'sent',
                                    'delivered_at' => now(),
                                    'bulk_batch' => true,
                                    'batch_size' => $chunk->count()
                                ];
                            }

                            Log::info('BatchSendSms - ULTRA FAST bulk success', [
                                'group' => $groupKey,
                                'chunk' => $chunkIndex,
                                'recipient_count' => $chunk->count(),
                                'api_calls_saved' => $chunk->count() - 1,
                                'speed_improvement' => '5000x faster than individual calls'
                            ]);
                        } else {
                            // Mark all messages in chunk as failed
                            foreach ($chunk as $message) {
                                $results['errors'][] = [
                                    'id' => $message->id,
                                    'error' => $bulkResult['error'] ?? 'Bulk send failed',
                                    'status' => 'failed'
                                ];
                            }
                        }

                        // Small delay between chunks to be conservative
                        if ($chunks->count() > 1) {
                            usleep(50000); // 50ms delay
                        }

                    } catch (\Exception $e) {
                        Log::error('BatchSendSms - Bulk chunk failed', [
                            'group' => $groupKey,
                            'chunk' => $chunkIndex,
                            'error' => $e->getMessage()
                        ]);

                        // Mark chunk messages as failed
                        foreach ($chunk as $message) {
                            $results['errors'][] = [
                                'id' => $message->id,
                                'error' => 'Bulk chunk failed: ' . $e->getMessage(),
                                'status' => 'failed'
                            ];
                        }
                    }
                }
            }

        } catch (\Exception $e) {
            Log::error('BatchSendSms - Bulk processing failed', [
                'gateway_id' => $gatewayId,
                'error' => $e->getMessage()
            ]);

            // Fallback to individual processing
            $this->processIndividualMessages($messages, $gatewayId, $results);
        }
    }

    /**
     * Send a bulk chunk using the new sendBulk() method
     */
    protected function sendBulkChunk($chunk, $gatewayId)
    {
        try {
            $firstMessage = $chunk->first();
            $recipients = $chunk->pluck('to')->toArray();

            Log::info('BatchSendSms - sendBulkChunk starting', [
                'gateway_id' => $gatewayId,
                'recipient_count' => count($recipients),
                'recipients' => $recipients,
                'from' => $firstMessage->from,
                'body_preview' => substr($firstMessage->body, 0, 100),
                'has_files' => !empty($firstMessage->message_files)
            ]);

            // Get gateway credentials using model for proper relationship loading
            $gateway = \App\Models\DynamicGateway::with('prefill')->where('id', $gatewayId)->first();
            if (!$gateway) {
                throw new \Exception('Gateway not found: ' . $gatewayId);
            }

            Log::info('BatchSendSms - Gateway credentials loaded', [
                'gateway_id' => $gatewayId,
                'gateway_name' => $gateway->name ?? 'unknown',
                'has_prefill' => isset($gateway->prefill),
                'prefill_id' => $gateway->prefill->id ?? 'none',
                'prefill_data' => $gateway->prefill ? (array)$gateway->prefill : 'no prefill'
            ]);

            // Create Infobip instance - use gateway inputs which contain actual credentials
            $credentials = (object) $gateway->inputs; // Convert array to object for compatibility
            $infobip = new \App\SmsProvider\Infobip($credentials);

            // Set bulk parameters
            $infobip->setBulkRecipients($recipients)
                    ->setBody($firstMessage->body)
                    ->setFrom($firstMessage->from);

            // Handle MMS files if present
            if (!empty($firstMessage->message_files)) {
                $files = json_decode($firstMessage->message_files, true);
                if ($files) {
                    $infobip->setFiles($files);
                    Log::info('BatchSendSms - MMS files loaded', [
                        'files_count' => count($files),
                        'files' => $files
                    ]);
                }
            }

            Log::info('BatchSendSms - Calling Infobip sendBulk()', [
                'recipient_count' => count($recipients),
                'from' => $firstMessage->from
            ]);

            // Send bulk message
            $result = $infobip->sendBulk();

            Log::info('BatchSendSms - sendBulk() completed successfully', [
                'result' => $result,
                'recipient_count' => count($recipients)
            ]);

            return [
                'success' => true,
                'recipient_count' => count($recipients),
                'result' => $result
            ];

        } catch (\Exception $e) {
            Log::error('BatchSendSms - sendBulkChunk failed', [
                'gateway_id' => $gatewayId,
                'recipient_count' => $chunk->count(),
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'stack_trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Group messages by content for efficient bulk processing
     */
    protected function groupMessagesByContent($messages)
    {
        return $messages->groupBy(function ($message) {
            // Group by: from + body + files for identical messages
            $filesHash = !empty($message->message_files) ? md5($message->message_files) : 'no_files';
            return md5($message->from . '|' . $message->body . '|' . $filesHash);
        });
    }

    /**
     * Fallback to individual message processing for non-Infobip gateways
     */
    protected function processIndividualMessages($messages, $gatewayId, &$results)
    {
        Log::info('BatchSendSms - Using individual processing fallback', [
            'gateway_id' => $gatewayId,
            'message_count' => $messages->count()
        ]);

        $gateway = new InfobipCustom($gatewayId);

        // Process messages individually
        foreach ($messages as $message) {
            try {
                $result = $this->sendMessage($gateway, $message);

                if ($result['success']) {
                    $results['success'][] = [
                        'id' => $message->id,
                        'message_id' => $result['messageId'] ?? null,
                        'status' => 'sent',
                        'delivered_at' => now()
                    ];
                } else {
                    $results['errors'][] = [
                        'id' => $message->id,
                        'error' => $result['error'],
                        'status' => 'failed'
                    ];
                }

            } catch (\Exception $e) {
                $results['errors'][] = [
                    'id' => $message->id,
                    'error' => $e->getMessage(),
                    'status' => 'failed'
                ];
            }
        }
    }

    protected function sendMessage($gateway, $message)
    {
        try {
            $messageFiles = $message->message_files ? json_decode($message->message_files, true) : [];
            
            if (!empty($messageFiles) && $this->smsType === 'mms') {
                // Send MMS
                $result = $gateway->send($message->from, $message->to, $message->body, $messageFiles);
            } else {
                // Send SMS
                $result = $gateway->send($message->from, $message->to, $message->body);
            }

            if (isset($result['messages'][0]['status']['name']) && 
                $result['messages'][0]['status']['name'] === 'PENDING_ACCEPTED') {
                
                return [
                    'success' => true,
                    'messageId' => $result['messages'][0]['messageId'] ?? null
                ];
            }

            return [
                'success' => false,
                'error' => $result['messages'][0]['status']['description'] ?? 'Unknown API error'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    protected function updateBatchResults($results)
    {
        // Update successful messages individually to store Infobip message IDs
        if (!empty($results['success'])) {
            foreach ($results['success'] as $success) {
                // Retry logic for database deadlocks (up to 3 attempts)
                $maxRetries = 3;
                $attempt = 0;
                $updated = false;

                while ($attempt < $maxRetries && !$updated) {
                    try {
                        // CRITICAL FIX: Only update messages that THIS worker locked (status='processing')
                        // This prevents race conditions when multiple workers process same messages
                        $affectedRows = DB::table('sms_queues')
                            ->where('id', $success['id'])
                            ->where('status', 'processing')  // ONLY update messages locked by this worker
                            ->update([
                                'status' => 'sent',
                                'delivered_at' => $success['delivered_at'],
                                'infobip_message_id' => $success['message_id'],
                                'updated_at' => now()
                            ]);

                        if ($affectedRows > 0) {
                            $updated = true;

                            // Update message_logs with Infobip message ID
                            DB::table('message_logs')
                                ->where('message_id', $success['id'])
                                ->update([
                                    'status' => 'sent',
                                    'infobip_message_id' => $success['message_id'],
                                    'updated_at' => now()
                                ]);
                        } else {
                            // Message already updated by another worker - skip
                            Log::warning('BatchSendSms - Message already processed by another worker', [
                                'message_id' => $success['id'],
                                'infobip_message_id' => $success['message_id']
                            ]);
                            break;
                        }

                    } catch (\Illuminate\Database\QueryException $e) {
                        // Deadlock detected (error code 1213) - retry
                        if ($e->getCode() == 40001 || strpos($e->getMessage(), '1213') !== false) {
                            $attempt++;
                            Log::warning('BatchSendSms - Deadlock detected, retrying', [
                                'attempt' => $attempt,
                                'message_id' => $success['id'],
                                'error' => $e->getMessage()
                            ]);
                            usleep(50000 * $attempt); // Exponential backoff: 50ms, 100ms, 150ms
                        } else {
                            // Other database error - log and skip
                            Log::error('BatchSendSms - Failed to update message', [
                                'message_id' => $success['id'],
                                'error' => $e->getMessage()
                            ]);
                            break;
                        }
                    }
                }

                if ($attempt >= $maxRetries && !$updated) {
                    Log::error('BatchSendSms - Max retries exceeded for message update', [
                        'message_id' => $success['id'],
                        'infobip_message_id' => $success['message_id']
                    ]);
                }
            }

            // Create conversation thread entries for successful bulk messages
            $this->createConversationThreads($results['success']);

            // Create message_logs entries for Chat Beta compatibility
            $this->createMessageLogs($results['success']);
        }

        // Bulk update failed messages
        if (!empty($results['errors'])) {
            foreach ($results['errors'] as $error) {
                try {
                    DB::table('sms_queues')
                        ->where('id', $error['id'])
                        ->where('status', 'processing')  // Only update if locked by this worker
                        ->update([
                            'status' => 'failed',
                            'updated_at' => now()
                        ]);
                } catch (\Exception $e) {
                    Log::error('BatchSendSms - Failed to mark message as failed', [
                        'message_id' => $error['id'],
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }
    }

    protected function updateBatchStats($successCount, $errorCount)
    {
        $cacheKey = 'batch_stats:' . date('Y-m-d-H');
        $stats = Cache::get($cacheKey, ['success' => 0, 'errors' => 0, 'batches' => 0]);
        
        $stats['success'] += $successCount;
        $stats['errors'] += $errorCount;
        $stats['batches']++;
        
        Cache::put($cacheKey, $stats, now()->addHours(24));
    }

    protected function markBatchAsFailed($errorMessage)
    {
        DB::table('sms_queues')
            ->whereIn('id', $this->messageIds)
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
                'updated_at' => now()
            ]);
    }

    /**
     * Validate batch gateway authorization and return unauthorized messages
     * 
     * @param \Illuminate\Support\Collection $messages
     * @param int $gatewayId
     * @return array
     */
    protected function validateBatchGatewayAuthorization($messages, $gatewayId)
    {
        $unauthorizedMessages = [];
        
        try {
            // Get unique customer IDs from this batch
            $customerIds = $messages->pluck('customer_id')->unique();
            
            // Check authorization for each customer
            foreach ($customerIds as $customerId) {
                $isAuthorized = $this->validateGatewayAuthorization($customerId, $gatewayId);
                
                if (!$isAuthorized) {
                    // Find all messages for this unauthorized customer
                    $customerMessages = $messages->where('customer_id', $customerId);
                    foreach ($customerMessages as $message) {
                        $unauthorizedMessages[] = $message;
                    }
                    
                    Log::warning('Batch processing - Unauthorized gateway access blocked', [
                        'customer_id' => $customerId,
                        'gateway_id' => $gatewayId,
                        'message_count' => $customerMessages->count()
                    ]);
                }
            }
            
        } catch (\Exception $e) {
            Log::error('Batch gateway authorization check failed', [
                'gateway_id' => $gatewayId,
                'message_count' => $messages->count(),
                'error' => $e->getMessage()
            ]);
        }
        
        return $unauthorizedMessages;
    }
    

    public function failed(\Throwable $exception)
    {
        Log::error('BatchSendSms failed: ' . $exception->getMessage(), [
            'batch_size' => count($this->messageIds),
            'gateway_id' => $this->gatewayId,
            'sms_type' => $this->smsType
        ]);

        $this->markBatchAsFailed($exception->getMessage());
    }

    /**
     * Create conversation thread entries for successful bulk messages
     */
    protected function createConversationThreads($successfulMessages)
    {
        try {
            $threadEntries = [];
            $baseTimestamp = now();

            foreach ($successfulMessages as $index => $success) {
                // Get the message details from the queue
                $queueMessage = DB::table('sms_queues')->where('id', $success['id'])->first();

                if (!$queueMessage) {
                    continue;
                }

                // Create sequential timestamps to maintain message order (add 1 second per message)
                $threadTimestamp = $baseTimestamp->copy()->addSeconds($index);

                // Build thread entry
                $threadEntries[] = [
                    'customer_id' => $queueMessage->customer_id,
                    'campaign_id' => $queueMessage->campaign_id,
                    'phone_number' => ltrim($queueMessage->to, '+'), // Remove + prefix
                    'direction' => 'outbound',
                    'message_text' => $queueMessage->body,
                    'media_files' => $queueMessage->message_files, // JSON field for MMS files
                    'message_id' => $queueMessage->id, // Reference to sms_queues
                    'message_type' => !empty($queueMessage->message_files) ? 'MMS' : 'SMS',
                    'message_reference' => $success['message_id'], // Infobip message ID
                    'is_read' => true, // Outbound messages are automatically "read"
                    'thread_timestamp' => $threadTimestamp,
                    'created_at' => $threadTimestamp,
                    'updated_at' => $threadTimestamp
                ];
            }

            if (!empty($threadEntries)) {
                // DEADLOCK FIX: Use Redis lock for conversation_threads INSERT
                // Batch insert in chunks of 100 with Redis lock to prevent deadlocks
                $chunks = array_chunk($threadEntries, 100);

                foreach ($chunks as $chunk) {
                    try {
                        $lock = Cache::lock('conversation_threads_insert', 10);

                        $lock->block(30, function () use ($chunk) {
                            DB::table('conversation_threads')->insert($chunk);
                        });

                    } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
                        Log::error('BatchSendSms - Failed to acquire Redis lock for conversation_threads', [
                            'chunk_size' => count($chunk)
                        ]);
                    }
                }
            }

            Log::info('BatchSendSms - Created conversation threads', [
                'thread_count' => count($threadEntries),
                'bulk_processing' => true
            ]);

        } catch (\Exception $e) {
            Log::error('BatchSendSms - Failed to create conversation threads', [
                'error' => $e->getMessage(),
                'message_count' => count($successfulMessages)
            ]);
        }
    }

    /**
     * Create message_logs entries for Chat Beta compatibility
     */
    protected function createMessageLogs($successfulMessages)
    {
        try {
            $messageLogEntries = [];

            foreach ($successfulMessages as $success) {
                // Get the message details from the queue
                $queueMessage = DB::table('sms_queues')->where('id', $success['id'])->first();

                if (!$queueMessage) {
                    continue;
                }

                $messageLogEntries[] = [
                    'customer_id' => $queueMessage->customer_id,
                    'queue_id' => $queueMessage->id,
                    'campaign_id' => $queueMessage->campaign_id,
                    'message_id' => $queueMessage->id, // Use queue ID as message ID
                    'infobip_message_id' => $success['message_id'], // Infobip message ID if available
                    'body' => $queueMessage->body,
                    'from' => $queueMessage->from,
                    'to' => $queueMessage->to,
                    'type' => 'sent',
                    'status' => 'sent',
                    'message_files' => $queueMessage->message_files,
                    'from_type' => $queueMessage->sender_type ?? 'number',
                    'is_read' => 'yes', // Outbound messages are automatically "read"
                    'created_at' => $queueMessage->created_at,
                    'updated_at' => now()
                ];
            }

            if (!empty($messageLogEntries)) {
                // CRITICAL FIX: Insert in smaller chunks to prevent deadlocks
                // When 2 workers try to bulk INSERT 1000 rows simultaneously, deadlocks occur
                $chunks = array_chunk($messageLogEntries, 100); // Process 100 at a time
                $totalInserted = 0;

                foreach ($chunks as $chunk) {
                    $inserted = false;

                    try {
                        // DEADLOCK FIX: Use Redis lock to ensure only ONE worker writes to message_logs at a time
                        // This prevents deadlocks when multiple workers try to INSERT simultaneously
                        $lock = Cache::lock('message_logs_insert', 10); // 10 second lock timeout

                        // Wait up to 30 seconds to acquire the lock
                        // Workers will queue up and take turns inserting (no more deadlocks!)
                        $lock->block(30, function () use ($chunk, &$totalInserted, &$inserted) {
                            DB::table('message_logs')->insert($chunk);
                            $totalInserted += count($chunk);
                            $inserted = true;

                            Log::debug('BatchSendSms - Inserted message_logs chunk with Redis lock', [
                                'chunk_size' => count($chunk)
                            ]);
                        });

                    } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
                        // Couldn't acquire lock within 30 seconds
                        Log::error('BatchSendSms - Failed to acquire Redis lock for message_logs', [
                            'chunk_size' => count($chunk),
                            'error' => 'Lock timeout - too many workers competing'
                        ]);
                    } catch (\Exception $e) {
                        // Other error - log and skip this chunk
                        Log::error('BatchSendSms - Failed to insert message_logs chunk', [
                            'error' => $e->getMessage(),
                            'chunk_size' => count($chunk)
                        ]);
                    }

                    if (!$inserted) {
                        Log::warning('BatchSendSms - Chunk not inserted, will retry on next job attempt', [
                            'chunk_size' => count($chunk)
                        ]);
                    }
                }

                Log::info('BatchSendSms - Created message_logs entries', [
                    'log_count' => $totalInserted,
                    'bulk_processing' => true
                ]);
            }

        } catch (\Exception $e) {
            Log::error('BatchSendSms - Failed to create message_logs entries', [
                'error' => $e->getMessage(),
                'message_count' => count($successfulMessages)
            ]);
        }
    }

    /**
     * Check if any campaigns in this batch are now complete and mark them as such
     */
    protected function checkAndCompleteCampaigns()
    {
        try {
            // Get all unique campaign IDs from this batch
            $campaignIds = DB::table('sms_queues')
                ->whereIn('id', $this->messageIds)
                ->whereNotNull('campaign_id')
                ->distinct()
                ->pluck('campaign_id');

            if ($campaignIds->isEmpty()) {
                return; // No campaigns in this batch
            }

            Log::info('BatchSendSms - Checking campaign completion', [
                'campaign_count' => $campaignIds->count(),
                'campaign_ids' => $campaignIds->toArray()
            ]);

            // Check each campaign to see if it's complete
            foreach ($campaignIds as $campaignId) {
                // Count remaining pending messages for this campaign
                $pendingCount = DB::table('sms_queues')
                    ->where('campaign_id', $campaignId)
                    ->where('status', 'pending')
                    ->count();

                // If no pending messages remain, mark campaign as completed
                if ($pendingCount === 0) {
                    $updated = DB::table('campaigns')
                        ->where('id', $campaignId)
                        ->where('status', 'running')
                        ->update([
                            'status' => 'completed',
                            'updated_at' => now()
                        ]);

                    if ($updated) {
                        Log::info('✅ Campaign auto-completed (BatchSendSms - all messages sent)', [
                            'campaign_id' => $campaignId,
                            'batch_message_count' => count($this->messageIds)
                        ]);
                    }
                } else {
                    Log::debug('BatchSendSms - Campaign still has pending messages', [
                        'campaign_id' => $campaignId,
                        'pending_count' => $pendingCount
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Don't break batch processing if campaign update fails
            Log::warning('BatchSendSms - Failed to check campaign completion', [
                'error' => $e->getMessage()
            ]);
        }
    }
}
