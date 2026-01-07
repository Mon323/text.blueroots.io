<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CacheOptimizer
{
    const CACHE_PREFIX = 'nexus_sms:';
    const DEFAULT_TTL = 3600; // 1 hour
    const LONG_TTL = 86400; // 24 hours
    
    /**
     * Cache campaign data for faster access
     */
    public function cacheCampaignData($campaignId, $data = null)
    {
        $cacheKey = self::CACHE_PREFIX . "campaign:{$campaignId}";
        
        if ($data === null) {
            // Retrieve from cache
            return Cache::get($cacheKey, function () use ($campaignId, $cacheKey) {
                $campaign = DB::table('campaigns')
                    ->where('id', $campaignId)
                    ->first();
                
                if ($campaign) {
                    Cache::put($cacheKey, $campaign, self::DEFAULT_TTL);
                }
                
                return $campaign;
            });
        } else {
            // Store in cache
            Cache::put($cacheKey, $data, self::DEFAULT_TTL);
            return $data;
        }
    }

    /**
     * Cache gateway configuration for faster lookups
     */
    public function cacheGatewayConfig($gatewayId, $config = null)
    {
        $cacheKey = self::CACHE_PREFIX . "gateway:{$gatewayId}";
        
        if ($config === null) {
            return Cache::get($cacheKey, function () use ($gatewayId, $cacheKey) {
                $gateway = DB::table('dynamic_gateways')
                    ->where('id', $gatewayId)
                    ->select('id', 'gateway_name', 'gateway_username', 'gateway_password', 'gateway_url', 'gateway_extra')
                    ->first();
                
                if ($gateway) {
                    Cache::put($cacheKey, $gateway, self::LONG_TTL);
                }
                
                return $gateway;
            });
        } else {
            Cache::put($cacheKey, $config, self::LONG_TTL);
            return $config;
        }
    }

    /**
     * Cache contact data for personalization
     */
    public function cacheContactBatch($customerIds, $phoneNumbers)
    {
        $cacheKeys = [];
        $uncachedNumbers = [];
        
        // Check which contacts are already cached
        foreach ($phoneNumbers as $number) {
            $normalizedNumber = $this->normalizePhoneNumber($number);
            $cacheKey = self::CACHE_PREFIX . "contact:{$normalizedNumber}";
            $cacheKeys[$normalizedNumber] = $cacheKey;
            
            if (!Cache::has($cacheKey)) {
                $uncachedNumbers[] = $normalizedNumber;
            }
        }
        
        // Batch fetch uncached contacts
        if (!empty($uncachedNumbers)) {
            $contacts = DB::table('contacts')
                ->whereIn('customer_id', $customerIds)
                ->whereIn('number', $uncachedNumbers)
                ->select('number', 'first_name', 'last_name', 'email', 'address', 'city', 'state', 'zip_code', 'contact_dial_code')
                ->get()
                ->keyBy('number');
            
            // Cache the fetched contacts
            foreach ($contacts as $number => $contact) {
                $cacheKey = $cacheKeys[$number] ?? self::CACHE_PREFIX . "contact:{$number}";
                Cache::put($cacheKey, $contact, self::DEFAULT_TTL);
            }
        }
        
        // Return all contacts (cached + newly fetched)
        $allContacts = [];
        foreach ($cacheKeys as $number => $cacheKey) {
            $contact = Cache::get($cacheKey);
            if ($contact) {
                $allContacts[$number] = $contact;
            }
        }
        
        return $allContacts;
    }

    /**
     * Cache message template processing results
     */
    public function cacheMessageTemplate($templateHash, $processedMessage = null)
    {
        $cacheKey = self::CACHE_PREFIX . "template:{$templateHash}";
        
        if ($processedMessage === null) {
            return Cache::get($cacheKey);
        } else {
            Cache::put($cacheKey, $processedMessage, self::DEFAULT_TTL);
            return $processedMessage;
        }
    }

    /**
     * Cache API rate limit information
     */
    public function cacheRateLimit($gatewayId, $limitInfo = null)
    {
        $cacheKey = self::CACHE_PREFIX . "rate_limit:{$gatewayId}";
        
        if ($limitInfo === null) {
            return Cache::get($cacheKey, [
                'requests_made' => 0,
                'window_start' => now()->timestamp,
                'max_requests' => 1000 // Default limit
            ]);
        } else {
            Cache::put($cacheKey, $limitInfo, 3600); // 1 hour TTL
            return $limitInfo;
        }
    }

    /**
     * Increment rate limit counter
     */
    public function incrementRateLimit($gatewayId)
    {
        $cacheKey = self::CACHE_PREFIX . "rate_limit:{$gatewayId}";
        $currentWindow = now()->timestamp;
        $windowSize = 3600; // 1 hour window
        
        $rateLimit = $this->cacheRateLimit($gatewayId);
        
        // Reset window if needed
        if ($currentWindow - $rateLimit['window_start'] >= $windowSize) {
            $rateLimit = [
                'requests_made' => 1,
                'window_start' => $currentWindow,
                'max_requests' => $rateLimit['max_requests']
            ];
        } else {
            $rateLimit['requests_made']++;
        }
        
        $this->cacheRateLimit($gatewayId, $rateLimit);
        
        return $rateLimit;
    }

    /**
     * Cache message delivery status
     */
    public function cacheDeliveryStatus($messageId, $status = null)
    {
        $cacheKey = self::CACHE_PREFIX . "delivery:{$messageId}";
        
        if ($status === null) {
            return Cache::get($cacheKey);
        } else {
            // Cache delivery status with shorter TTL since it changes frequently
            Cache::put($cacheKey, $status, 1800); // 30 minutes
            return $status;
        }
    }

    /**
     * Cache frequently accessed system settings
     */
    public function cacheSystemSettings($key = null, $value = null)
    {
        if ($key === null) {
            // Get all cached settings
            $pattern = self::CACHE_PREFIX . "setting:*";
            return $this->getCachedByPattern($pattern);
        }
        
        $cacheKey = self::CACHE_PREFIX . "setting:{$key}";
        
        if ($value === null) {
            return Cache::get($cacheKey, function () use ($key, $cacheKey) {
                $setting = DB::table('settings')->where('key', $key)->value('value');
                
                if ($setting !== null) {
                    Cache::put($cacheKey, $setting, self::LONG_TTL);
                }
                
                return $setting;
            });
        } else {
            Cache::put($cacheKey, $value, self::LONG_TTL);
            return $value;
        }
    }

    /**
     * Cache queue statistics for dashboard
     */
    public function cacheQueueStats()
    {
        $cacheKey = self::CACHE_PREFIX . "queue_stats";
        
        return Cache::remember($cacheKey, 300, function () { // 5 minute cache
            return [
                'pending_sms' => DB::table('sms_queues')->where('status', 'pending')->whereNull('message_files')->count(),
                'pending_mms' => DB::table('sms_queues')->where('status', 'pending')->whereNotNull('message_files')->count(),
                'processing' => DB::table('sms_queues')->where('status', 'processing')->count(),
                'completed_today' => DB::table('sms_queues')->where('status', 'completed')->whereDate('delivered_at', today())->count(),
                'failed_today' => DB::table('sms_queues')->where('status', 'failed')->whereDate('created_at', today())->count(),
                'total_queued' => DB::table('sms_queues')->where('status', 'pending')->count(),
                'cache_updated' => now()->toISOString()
            ];
        });
    }

    /**
     * Cache customer message limits and usage
     */
    public function cacheCustomerLimits($customerId, $limits = null)
    {
        $cacheKey = self::CACHE_PREFIX . "customer_limits:{$customerId}";
        
        if ($limits === null) {
            return Cache::get($cacheKey, function () use ($customerId, $cacheKey) {
                $customer = DB::table('customers')
                    ->where('id', $customerId)
                    ->select('sms_limit', 'remaining_sms', 'monthly_limit', 'status')
                    ->first();
                
                if ($customer) {
                    Cache::put($cacheKey, $customer, 1800); // 30 minutes (usage changes frequently)
                }
                
                return $customer;
            });
        } else {
            Cache::put($cacheKey, $limits, 1800);
            return $limits;
        }
    }

    /**
     * Invalidate cache by pattern
     */
    public function invalidateByPattern($pattern)
    {
        try {
            $redis = Redis::connection();
            $keys = $redis->keys($pattern);
            
            if (!empty($keys)) {
                $redis->del($keys);
                Log::info("CacheOptimizer: Invalidated " . count($keys) . " cache keys matching pattern: {$pattern}");
            }
            
            return count($keys);
            
        } catch (\Exception $e) {
            Log::error("CacheOptimizer: Failed to invalidate cache pattern {$pattern}: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats()
    {
        try {
            $redis = Redis::connection();
            $info = $redis->info('memory');
            
            return [
                'memory_used' => $info['used_memory_human'] ?? 'Unknown',
                'memory_peak' => $info['used_memory_peak_human'] ?? 'Unknown',
                'total_keys' => $redis->dbsize(),
                'expired_keys' => $info['expired_keys'] ?? 0,
                'evicted_keys' => $info['evicted_keys'] ?? 0,
                'keyspace_hits' => $info['keyspace_hits'] ?? 0,
                'keyspace_misses' => $info['keyspace_misses'] ?? 0,
                'hit_ratio' => $this->calculateHitRatio($info)
            ];
            
        } catch (\Exception $e) {
            Log::error("CacheOptimizer: Failed to get cache stats: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Warm up frequently accessed cache entries
     */
    public function warmUpCache()
    {
        Log::info('CacheOptimizer: Starting cache warm-up');
        
        try {
            // Warm up active gateways
            $activeGateways = DB::table('dynamic_gateways')
                ->where('status', 'active')
                ->select('id')
                ->get();
            
            foreach ($activeGateways as $gateway) {
                $this->cacheGatewayConfig($gateway->id);
            }
            
            // Warm up system settings
            $settings = DB::table('settings')->select('key', 'value')->get();
            foreach ($settings as $setting) {
                $this->cacheSystemSettings($setting->key, $setting->value);
            }
            
            // Warm up queue stats
            $this->cacheQueueStats();
            
            Log::info('CacheOptimizer: Cache warm-up completed');
            
        } catch (\Exception $e) {
            Log::error('CacheOptimizer: Cache warm-up failed: ' . $e->getMessage());
        }
    }

    /**
     * Helper methods
     */
    protected function normalizePhoneNumber($number)
    {
        return preg_replace('/[^0-9]/', '', $number);
    }

    protected function getCachedByPattern($pattern)
    {
        try {
            $redis = Redis::connection();
            $keys = $redis->keys($pattern);
            $results = [];
            
            foreach ($keys as $key) {
                $results[$key] = Cache::get($key);
            }
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error("CacheOptimizer: Failed to get cached data by pattern: " . $e->getMessage());
            return [];
        }
    }

    protected function calculateHitRatio($info)
    {
        $hits = $info['keyspace_hits'] ?? 0;
        $misses = $info['keyspace_misses'] ?? 0;
        $total = $hits + $misses;
        
        return $total > 0 ? round(($hits / $total) * 100, 2) . '%' : '0%';
    }
}