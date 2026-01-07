<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\Contact;
use App\Models\Group;
use Carbon\Carbon;

class KeywordProcessor
{
    /**
     * Process keyword from inbound message
     */
    public function processKeyword($keyword, $fromNumber, $toNumber, $messageText, $customerId)
    {
        Log::info('Processing keyword', [
            'keyword' => $keyword,
            'from' => $fromNumber,
            'to' => $toNumber,
            'customer_id' => $customerId
        ]);

        try {
            // Find keyword configuration
            $keywordConfig = $this->findKeywordConfig($keyword, $customerId);
            
            if (!$keywordConfig) {
                Log::info('No keyword configuration found', [
                    'keyword' => $keyword,
                    'customer_id' => $customerId
                ]);
                return;
            }

            // Process based on keyword type
            switch ($keywordConfig->type) {
                case 'opt_in':
                    $this->processOptIn($keywordConfig, $fromNumber, $customerId, $messageText);
                    break;
                    
                case 'opt_out':
                    $this->processOptOut($keywordConfig, $fromNumber, $customerId);
                    break;
                    
                case 'subscribe':
                    $this->processSubscribe($keywordConfig, $fromNumber, $customerId, $messageText);
                    break;
                    
                case 'unsubscribe':
                    $this->processUnsubscribe($keywordConfig, $fromNumber, $customerId);
                    break;
                    
                case 'info':
                    $this->processInfoRequest($keywordConfig, $fromNumber, $customerId);
                    break;
                    
                case 'survey':
                    $this->processSurveyResponse($keywordConfig, $fromNumber, $customerId, $messageText);
                    break;
                    
                case 'group_join':
                    $this->processGroupJoin($keywordConfig, $fromNumber, $customerId);
                    break;
                    
                case 'custom':
                    $this->processCustomKeyword($keywordConfig, $fromNumber, $customerId, $messageText);
                    break;
                    
                default:
                    Log::warning('Unknown keyword type', [
                        'type' => $keywordConfig->type,
                        'keyword' => $keyword
                    ]);
            }

            // Track keyword usage
            $this->trackKeywordUsage($keywordConfig->id, $fromNumber, $messageText);

        } catch (\Exception $e) {
            Log::error('Keyword processing failed', [
                'keyword' => $keyword,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Find keyword configuration
     */
    protected function findKeywordConfig($keyword, $customerId)
    {
        return DB::table('keywords')
            ->where('customer_id', $customerId)
            ->where('keyword', strtoupper($keyword))
            ->where('status', 'active')
            ->first();
    }

    /**
     * Process opt-in keyword
     */
    protected function processOptIn($keywordConfig, $fromNumber, $customerId, $messageText)
    {
        Log::info('Processing opt-in keyword', [
            'keyword_id' => $keywordConfig->id,
            'from' => $fromNumber,
            'customer_id' => $customerId
        ]);

        try {
            // Update or create contact with opt-in status
            $contact = $this->updateOrCreateContact($customerId, $fromNumber, [
                'opted_in' => true,
                'opted_in_at' => now(),
                'opt_in_keyword' => $keywordConfig->keyword,
                'opt_in_message' => substr($messageText, 0, 500)
            ]);

            // Remove from opt-out list if present
            $this->removeFromOptOutList($fromNumber, $customerId);

            // Add to keyword-specific groups if configured
            if ($keywordConfig->group_id) {
                $this->addContactToGroup($contact->id, $keywordConfig->group_id);
            }

            Log::info('Contact opted in successfully', [
                'contact_id' => $contact->id,
                'keyword' => $keywordConfig->keyword
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process opt-in', [
                'keyword_id' => $keywordConfig->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Process opt-out keyword
     */
    protected function processOptOut($keywordConfig, $fromNumber, $customerId)
    {
        Log::info('Processing opt-out keyword', [
            'keyword_id' => $keywordConfig->id,
            'from' => $fromNumber,
            'customer_id' => $customerId
        ]);

        try {
            // Update contact with opt-out status
            $contact = $this->updateOrCreateContact($customerId, $fromNumber, [
                'opted_in' => false,
                'opted_out_at' => now(),
                'opt_out_keyword' => $keywordConfig->keyword
            ]);

            // Add to global opt-out list
            $this->addToOptOutList($fromNumber, $customerId);

            // Remove from all groups associated with this customer
            $this->removeContactFromAllGroups($contact->id, $customerId);

            Log::info('Contact opted out successfully', [
                'contact_id' => $contact->id,
                'keyword' => $keywordConfig->keyword
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process opt-out', [
                'keyword_id' => $keywordConfig->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Process subscribe keyword
     */
    protected function processSubscribe($keywordConfig, $fromNumber, $customerId, $messageText)
    {
        Log::info('Processing subscribe keyword', [
            'keyword_id' => $keywordConfig->id,
            'from' => $fromNumber
        ]);

        // Similar to opt-in but may have different business logic
        $this->processOptIn($keywordConfig, $fromNumber, $customerId, $messageText);
        
        // Additional subscription-specific logic can be added here
        $this->trackSubscription($keywordConfig->id, $fromNumber, 'subscribed');
    }

    /**
     * Process unsubscribe keyword
     */
    protected function processUnsubscribe($keywordConfig, $fromNumber, $customerId)
    {
        Log::info('Processing unsubscribe keyword', [
            'keyword_id' => $keywordConfig->id,
            'from' => $fromNumber
        ]);

        // Similar to opt-out but may have different business logic
        $this->processOptOut($keywordConfig, $fromNumber, $customerId);
        
        // Additional unsubscription-specific logic
        $this->trackSubscription($keywordConfig->id, $fromNumber, 'unsubscribed');
    }

    /**
     * Process info request keyword
     */
    protected function processInfoRequest($keywordConfig, $fromNumber, $customerId)
    {
        Log::info('Processing info request keyword', [
            'keyword_id' => $keywordConfig->id,
            'from' => $fromNumber
        ]);

        // Track info request
        $this->trackInfoRequest($keywordConfig->id, $fromNumber);
        
        // Info requests are typically handled by auto-reply rules
        // Additional info-specific processing can be added here
    }

    /**
     * Process survey response keyword
     */
    protected function processSurveyResponse($keywordConfig, $fromNumber, $customerId, $messageText)
    {
        Log::info('Processing survey response', [
            'keyword_id' => $keywordConfig->id,
            'from' => $fromNumber
        ]);

        try {
            // Extract survey response from message text
            $responseText = trim(str_replace($keywordConfig->keyword, '', $messageText));
            
            // Store survey response
            DB::table('survey_responses')->insert([
                'keyword_id' => $keywordConfig->id,
                'customer_id' => $customerId,
                'phone_number' => $fromNumber,
                'response_text' => $responseText,
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            Log::info('Survey response recorded', [
                'keyword_id' => $keywordConfig->id,
                'response_length' => strlen($responseText)
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process survey response', [
                'keyword_id' => $keywordConfig->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Process group join keyword
     */
    protected function processGroupJoin($keywordConfig, $fromNumber, $customerId)
    {
        Log::info('Processing group join keyword', [
            'keyword_id' => $keywordConfig->id,
            'from' => $fromNumber
        ]);

        try {
            // Create or update contact
            $contact = $this->updateOrCreateContact($customerId, $fromNumber);

            // Add to specified group
            if ($keywordConfig->group_id) {
                $this->addContactToGroup($contact->id, $keywordConfig->group_id);
                
                Log::info('Contact added to group', [
                    'contact_id' => $contact->id,
                    'group_id' => $keywordConfig->group_id
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to process group join', [
                'keyword_id' => $keywordConfig->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Process custom keyword
     */
    protected function processCustomKeyword($keywordConfig, $fromNumber, $customerId, $messageText)
    {
        Log::info('Processing custom keyword', [
            'keyword_id' => $keywordConfig->id,
            'from' => $fromNumber
        ]);

        try {
            // Store custom keyword data
            DB::table('keyword_responses')->insert([
                'keyword_id' => $keywordConfig->id,
                'customer_id' => $customerId,
                'phone_number' => $fromNumber,
                'message_text' => $messageText,
                'processed_at' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Execute custom actions if configured
            if ($keywordConfig->custom_actions) {
                $this->executeCustomActions(json_decode($keywordConfig->custom_actions, true), $fromNumber, $customerId);
            }

        } catch (\Exception $e) {
            Log::error('Failed to process custom keyword', [
                'keyword_id' => $keywordConfig->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Update or create contact
     */
    protected function updateOrCreateContact($customerId, $phoneNumber, $additionalData = [])
    {
        $normalizedNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        $contact = Contact::where('customer_id', $customerId)
            ->where('number', $normalizedNumber)
            ->first();

        $contactData = array_merge([
            'last_keyword_at' => now(),
            'updated_at' => now()
        ], $additionalData);

        if ($contact) {
            $contact->update($contactData);
        } else {
            $contactData = array_merge([
                'customer_id' => $customerId,
                'number' => $normalizedNumber,
                'contact_dial_code' => $this->extractDialCode($phoneNumber),
                'created_at' => now()
            ], $contactData);
            
            $contact = Contact::create($contactData);
        }

        return $contact;
    }

    /**
     * Add contact to group
     */
    protected function addContactToGroup($contactId, $groupId)
    {
        try {
            // Check if already in group
            $exists = DB::table('contact_groups')
                ->where('contact_id', $contactId)
                ->where('group_id', $groupId)
                ->exists();

            if (!$exists) {
                DB::table('contact_groups')->insert([
                    'contact_id' => $contactId,
                    'group_id' => $groupId,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to add contact to group', [
                'contact_id' => $contactId,
                'group_id' => $groupId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Remove contact from all groups
     */
    protected function removeContactFromAllGroups($contactId, $customerId)
    {
        try {
            DB::table('contact_groups')
                ->whereIn('group_id', function ($query) use ($customerId) {
                    $query->select('id')
                          ->from('groups')
                          ->where('customer_id', $customerId);
                })
                ->where('contact_id', $contactId)
                ->delete();
        } catch (\Exception $e) {
            Log::error('Failed to remove contact from groups', [
                'contact_id' => $contactId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Add to opt-out list
     */
    protected function addToOptOutList($phoneNumber, $customerId)
    {
        try {
            $normalizedNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
            
            DB::table('opt_out_numbers')->insertOrIgnore([
                'customer_id' => $customerId,
                'number' => $normalizedNumber,
                'opted_out_at' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to add to opt-out list', [
                'phone_number' => $phoneNumber,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Remove from opt-out list
     */
    protected function removeFromOptOutList($phoneNumber, $customerId)
    {
        try {
            $normalizedNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
            
            DB::table('opt_out_numbers')
                ->where('customer_id', $customerId)
                ->where('number', $normalizedNumber)
                ->delete();
        } catch (\Exception $e) {
            Log::error('Failed to remove from opt-out list', [
                'phone_number' => $phoneNumber,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Track keyword usage
     */
    protected function trackKeywordUsage($keywordId, $fromNumber, $messageText)
    {
        try {
            DB::table('keyword_usage_logs')->insert([
                'keyword_id' => $keywordId,
                'phone_number' => $fromNumber,
                'message_text' => substr($messageText, 0, 500),
                'used_at' => now(),
                'created_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to track keyword usage', [
                'keyword_id' => $keywordId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Track subscription changes
     */
    protected function trackSubscription($keywordId, $fromNumber, $action)
    {
        try {
            DB::table('subscription_logs')->insert([
                'keyword_id' => $keywordId,
                'phone_number' => $fromNumber,
                'action' => $action, // 'subscribed' or 'unsubscribed'
                'occurred_at' => now(),
                'created_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to track subscription', [
                'keyword_id' => $keywordId,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Track info requests
     */
    protected function trackInfoRequest($keywordId, $fromNumber)
    {
        try {
            DB::table('info_request_logs')->insert([
                'keyword_id' => $keywordId,
                'phone_number' => $fromNumber,
                'requested_at' => now(),
                'created_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to track info request', [
                'keyword_id' => $keywordId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Execute custom actions
     */
    protected function executeCustomActions($actions, $fromNumber, $customerId)
    {
        foreach ($actions as $action) {
            try {
                switch ($action['type'] ?? '') {
                    case 'add_to_group':
                        if (isset($action['group_id'])) {
                            $contact = $this->updateOrCreateContact($customerId, $fromNumber);
                            $this->addContactToGroup($contact->id, $action['group_id']);
                        }
                        break;
                        
                    case 'send_email':
                        // Implement email sending logic
                        break;
                        
                    case 'webhook_call':
                        // Implement webhook calling logic
                        break;
                        
                    default:
                        Log::warning('Unknown custom action type', ['action' => $action]);
                }
            } catch (\Exception $e) {
                Log::error('Failed to execute custom action', [
                    'action' => $action,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Get keyword statistics
     */
    public function getKeywordStats($customerId, $period = '24_hours')
    {
        $dateRange = $this->getDateRange($period);
        
        return DB::table('keyword_usage_logs')
            ->join('keywords', 'keyword_usage_logs.keyword_id', '=', 'keywords.id')
            ->where('keywords.customer_id', $customerId)
            ->whereBetween('keyword_usage_logs.used_at', [$dateRange['start'], $dateRange['end']])
            ->selectRaw('
                keywords.keyword,
                keywords.type,
                COUNT(*) as usage_count,
                COUNT(DISTINCT keyword_usage_logs.phone_number) as unique_users
            ')
            ->groupBy('keywords.id', 'keywords.keyword', 'keywords.type')
            ->orderBy('usage_count', 'desc')
            ->get();
    }

    protected function extractDialCode($phoneNumber)
    {
        $normalized = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        if (strlen($normalized) > 10) {
            return '+' . substr($normalized, 0, -10);
        }
        
        return '+1'; // Default to US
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