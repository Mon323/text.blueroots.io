<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Jobs\SendSms;
use App\Models\SmsQueue;
use App\Services\CustomerQueueRouter;
use Carbon\Carbon;

class AutoReplyService
{
    /**
     * Process auto-reply rules for inbound message
     */
    public function processAutoReply($customerId, $fromNumber, $toNumber, $messageText, $keyword = null, $messageType = 'SMS')
    {
        Log::info('Processing auto-reply rules', [
            'customer_id' => $customerId,
            'from' => $fromNumber,
            'to' => $toNumber,
            'keyword' => $keyword,
            'message_type' => $messageType,
            'text_preview' => substr($messageText, 0, 50)
        ]);

        try {
            // Get active auto-reply rules for this customer
            $rules = $this->getAutoReplyRules($customerId, $messageType);

            Log::info('Retrieved auto-reply rules', [
                'customer_id' => $customerId,
                'rules_count' => count($rules),
                'rules' => $rules->map(function($rule) {
                    return [
                        'id' => $rule->id,
                        'name' => $rule->name,
                        'keywords' => $rule->keywords
                    ];
                })
            ]);

            if (empty($rules)) {
                Log::info('No auto-reply rules found for customer', [
                    'customer_id' => $customerId
                ]);
                return;
            }

            foreach ($rules as $rule) {
                if ($this->shouldTriggerAutoReply($rule, $messageText, $keyword, $fromNumber)) {
                    $this->sendAutoReply($rule, $customerId, $fromNumber, $toNumber, $messageText);

                    // For simplified responders, only send one auto-reply per message
                    break;
                }
            }

        } catch (\Exception $e) {
            Log::error('Auto-reply processing failed', [
                'customer_id' => $customerId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get active auto-reply rules for customer
     */
    protected function getAutoReplyRules($customerId, $messageType = 'SMS')
    {
        $cacheKey = "responders_{$customerId}_{$messageType}";

        return Cache::remember($cacheKey, 900, function () use ($customerId, $messageType) {
            return DB::table('responders')
                ->where('customer_id', $customerId)
                ->where('status', 'active')
                ->whereNotNull('keywords')
                ->where(function ($query) use ($messageType) {
                    $query->where('message_type', strtolower($messageType))
                          ->orWhere('message_type', 'sms'); // Default to SMS for backwards compatibility
                })
                ->orderBy('created_at', 'asc')
                ->get();
        });
    }

    /**
     * Check if auto-reply rule should be triggered
     */
    protected function shouldTriggerAutoReply($rule, $messageText, $keyword, $fromNumber)
    {
        Log::info('Checking auto-reply rule', [
            'rule_id' => $rule->id,
            'rule_name' => $rule->name,
            'keywords' => $rule->keywords,
            'message_text' => $messageText,
            'from_number' => $fromNumber
        ]);

        // Check rate limiting
        if (!$this->checkRateLimit($rule->id, $fromNumber)) {
            Log::info('Auto-reply rate limited', [
                'rule_id' => $rule->id,
                'from_number' => $fromNumber
            ]);
            return false;
        }

        // For simplified responders, check if any of the keywords match
        if (!empty($rule->keywords)) {
            $keywords = array_map('trim', explode(',', $rule->keywords));
            Log::info('Testing keywords for match', [
                'rule_id' => $rule->id,
                'keywords' => $keywords,
                'message_text' => $messageText
            ]);

            foreach ($keywords as $triggerKeyword) {
                $matchResult = $this->matchesKeyword($triggerKeyword, $keyword, $messageText);
                Log::info('Keyword match test', [
                    'rule_id' => $rule->id,
                    'trigger_keyword' => $triggerKeyword,
                    'message_text' => $messageText,
                    'match_result' => $matchResult
                ]);

                if ($matchResult) {
                    Log::info('Auto-reply keyword matched', [
                        'rule_id' => $rule->id,
                        'matched_keyword' => $triggerKeyword,
                        'message_text' => substr($messageText, 0, 50)
                    ]);
                    return true;
                }
            }
        } else {
            Log::info('No keywords defined for rule', [
                'rule_id' => $rule->id
            ]);
        }

        Log::info('No keyword match found for rule', [
            'rule_id' => $rule->id
        ]);
        return false;
    }

    /**
     * Send auto-reply message
     */
    protected function sendAutoReply($rule, $customerId, $fromNumber, $toNumber, $originalMessage)
    {
        try {
            Log::info('Processing auto-reply rule', [
                'rule_id' => $rule->id,
                'customer_id' => $customerId,
                'from' => $fromNumber,
                'to' => $toNumber,
                'has_message' => !empty($rule->auto_reply)
            ]);

            // Add contact to group if specified (always, even without a reply message)
            if (!empty($rule->contact_list_id)) {
                $this->addContactToGroup($rule->contact_list_id, $fromNumber, $customerId);
                Log::info('Contact added to group via auto-responder', [
                    'rule_id' => $rule->id,
                    'contact_list_id' => $rule->contact_list_id,
                    'from' => $fromNumber
                ]);
            }

            // If no auto_reply message, skip sending (group-only mode)
            if (empty($rule->auto_reply)) {
                Log::info('Auto-responder has no reply message, skipping send (group-only mode)', [
                    'rule_id' => $rule->id,
                    'contact_list_id' => $rule->contact_list_id
                ]);
                $this->trackAutoReplyUsage($rule->id, $fromNumber);
                return;
            }

            // Process template variables in reply message
            $replyText = $this->processReplyTemplate($rule->auto_reply, $fromNumber, $originalMessage);

            // Handle MMS files if present
            $messageFiles = [];
            if (!empty($rule->mms_files) && $rule->message_type === 'mms') {
                $messageFiles = is_string($rule->mms_files) ? json_decode($rule->mms_files, true) : $rule->mms_files;
            }

            // Create message for queue
            $messageData = [
                'customer_id' => $customerId,
                'from' => $toNumber, // Reply from the customer's number
                'to' => $fromNumber, // Reply to the sender
                'body' => $replyText,
                'message_files' => !empty($messageFiles) ? json_encode($messageFiles) : null,
                'created_at' => now(),
                'updated_at' => now(),
                'status' => 'pending',
                'is_auto_reply' => true,
                'responder_id' => $rule->id,
                'dynamic_gateway_id' => 1, // Default gateway
                'message_id' => 0, // Will be updated after insertion
                'from_type' => 'auto_reply' // Required field for SendSms job
            ];

            // Insert into sms_queues table
            $queueId = DB::table('sms_queues')->insertGetId($messageData);

            // Update the message_id field to reference itself
            DB::table('sms_queues')->where('id', $queueId)->update(['message_id' => $queueId]);

            // Create message log entry
            DB::table('message_logs')->insert([
                'message_id' => $queueId,
                'customer_id' => $customerId,
                'from' => $toNumber,
                'to' => $fromNumber,
                'body' => $replyText,
                'type' => 'sent',
                'status' => 'pending',
                'is_auto_reply' => true,
                'responder_id' => $rule->id,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Dispatch job to send the auto-reply
            $queueMessage = \App\Models\SmsQueue::find($queueId);
            if ($queueMessage) {
                $queueType = CustomerQueueRouter::inferQueueType($queueMessage->message_files ?? null);
                CustomerQueueRouter::registerQueue($customerId, $queueType);
                SendSms::dispatch($queueMessage, $rule->message_type ?? 'sms')
                    ->onQueue(CustomerQueueRouter::getQueue($customerId, $queueType));
            } else {
                Log::error('Failed to retrieve queue message for auto-reply', [
                    'queue_id' => $queueId,
                    'rule_id' => $rule->id
                ]);
            }

            // Track auto-reply usage
            $this->trackAutoReplyUsage($rule->id, $fromNumber);

            Log::info('Auto-reply queued successfully', [
                'queue_id' => $queueId,
                'rule_id' => $rule->id,
                'reply_text_length' => strlen($replyText),
                'contact_list_id' => $rule->contact_list_id
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send auto-reply', [
                'rule_id' => $rule->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Process template variables in reply message
     */
    protected function processReplyTemplate($template, $fromNumber, $originalMessage)
    {
        $replacements = [
            '{sender_number}' => $fromNumber,
            '{sender}' => $fromNumber,
            '{original_message}' => $originalMessage,
            '{time}' => now()->format('H:i'),
            '{date}' => now()->format('Y-m-d'),
            '{datetime}' => now()->format('Y-m-d H:i:s'),
            '{day}' => now()->format('l'),
            '{month}' => now()->format('F'),
            '{year}' => now()->format('Y')
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Check rate limiting for auto-replies
     */
    protected function checkRateLimit($ruleId, $fromNumber)
    {
        // INFINITE RATE LIMIT: Always allow auto-replies
        // Rate limiting disabled per Sam's request (September 18, 2025)
        return true;
    }

    /**
     * Check if rule is active during current time
     * For simplified responders, always return true since there are no time restrictions
     */
    protected function isRuleActiveNow($rule)
    {
        return true; // Simplified responders are always active
    }

    /**
     * Trigger matching methods
     */
    protected function matchesKeyword($triggerValue, $keyword, $messageText)
    {
        if ($keyword) {
            return strtolower($keyword) === strtolower($triggerValue);
        }
        
        // Fallback to checking if message starts with keyword
        $words = explode(' ', trim($messageText));
        return !empty($words) && strtolower($words[0]) === strtolower($triggerValue);
    }

    protected function containsText($triggerValue, $messageText)
    {
        return stripos($messageText, $triggerValue) !== false;
    }

    protected function startsWithText($triggerValue, $messageText)
    {
        return stripos(trim($messageText), $triggerValue) === 0;
    }

    protected function endsWithText($triggerValue, $messageText)
    {
        $messageText = trim($messageText);
        $triggerLength = strlen($triggerValue);
        return strcasecmp(substr($messageText, -$triggerLength), $triggerValue) === 0;
    }

    protected function matchesRegex($pattern, $messageText)
    {
        try {
            return preg_match($pattern, $messageText) === 1;
        } catch (\Exception $e) {
            Log::warning('Invalid regex pattern in auto-reply rule', [
                'pattern' => $pattern,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Track auto-reply usage for analytics
     */
    protected function trackAutoReplyUsage($ruleId, $fromNumber)
    {
        try {
            // For now, just log the usage since we don't have a separate tracking table
            Log::info('Auto-reply triggered', [
                'responder_id' => $ruleId,
                'from_number' => $fromNumber,
                'triggered_at' => now()->toISOString()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to track auto-reply usage', [
                'responder_id' => $ruleId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Get auto-reply statistics
     */
    public function getAutoReplyStats($customerId, $period = '24_hours')
    {
        $dateRange = $this->getDateRange($period);

        // For simplified responders, get stats from message logs
        return DB::table('message_logs')
            ->join('responders', 'message_logs.responder_id', '=', 'responders.id')
            ->where('responders.customer_id', $customerId)
            ->where('message_logs.is_auto_reply', true)
            ->whereBetween('message_logs.created_at', [$dateRange['start'], $dateRange['end']])
            ->selectRaw('
                COUNT(*) as total_auto_replies,
                COUNT(DISTINCT message_logs.to) as unique_recipients,
                COUNT(DISTINCT message_logs.responder_id) as responders_triggered,
                responders.name as responder_name,
                COUNT(*) as responder_usage_count
            ')
            ->groupBy('responders.id', 'responders.name')
            ->orderBy('responder_usage_count', 'desc')
            ->get();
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

    /**
     * Add contact to specified group (e.g., opt-out list)
     */
    protected function addContactToGroup($groupId, $phoneNumber, $customerId)
    {
        try {
            Log::info('Adding contact to group via auto-reply', [
                'group_id' => $groupId,
                'phone_number' => $phoneNumber,
                'customer_id' => $customerId
            ]);

            // First, check if contact already exists
            $contact = DB::table('contacts')
                ->where('customer_id', $customerId)
                ->where('number', $phoneNumber)
                ->first();

            if (!$contact) {
                // Create new contact if doesn't exist
                $contactId = DB::table('contacts')->insertGetId([
                    'customer_id' => $customerId,
                    'number' => $phoneNumber,
                    'first_name' => 'Auto',
                    'last_name' => 'Reply Contact',
                    'country_code' => '1', // Default US
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                Log::info('Created new contact for auto-reply group assignment', [
                    'contact_id' => $contactId,
                    'phone_number' => $phoneNumber
                ]);
            } else {
                $contactId = $contact->id;
                Log::info('Using existing contact for auto-reply group assignment', [
                    'contact_id' => $contactId,
                    'phone_number' => $phoneNumber
                ]);
            }

            // Check if contact is already in the group
            $existingGroupContact = DB::table('contact_groups')
                ->where('group_id', $groupId)
                ->where('contact_id', $contactId)
                ->first();

            if (!$existingGroupContact) {
                // Add contact to group
                DB::table('contact_groups')->insert([
                    'group_id' => $groupId,
                    'contact_id' => $contactId,
                    'customer_id' => $customerId,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                Log::info('Contact added to group successfully', [
                    'group_id' => $groupId,
                    'contact_id' => $contactId,
                    'phone_number' => $phoneNumber
                ]);
            } else {
                Log::info('Contact already exists in group', [
                    'group_id' => $groupId,
                    'contact_id' => $contactId,
                    'phone_number' => $phoneNumber
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to add contact to group via auto-reply', [
                'group_id' => $groupId,
                'phone_number' => $phoneNumber,
                'customer_id' => $customerId,
                'error' => $e->getMessage()
            ]);
        }
    }
}
