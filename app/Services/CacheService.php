<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use App\Models\Settings;
use App\Models\Plan;

/**
 * Cache Service
 *
 * Phase 8: Performance Improvements
 * Implements caching for frequently accessed data
 *
 * @version 2.3.0
 * @package App\Services
 */
class CacheService
{
    /**
     * Cache TTL in seconds (1 hour)
     */
    const CACHE_TTL = 3600;

    /**
     * Get cached settings
     *
     * @param string $key
     * @return mixed
     */
    public function getSetting(string $key)
    {
        return Cache::remember("settings:{$key}", self::CACHE_TTL, function () use ($key) {
            $setting = Settings::where('name', $key)->first();
            return $setting ? $setting->value : null;
        });
    }

    /**
     * Get all cached settings
     *
     * @return array
     */
    public function getAllSettings(): array
    {
        return Cache::remember('settings:all', self::CACHE_TTL, function () {
            $settings = Settings::all();
            $result = [];

            foreach ($settings as $setting) {
                $result[$setting->name] = $setting->value;
            }

            return $result;
        });
    }

    /**
     * Get cached plan
     *
     * @param int $planId
     * @return Plan|null
     */
    public function getPlan(int $planId): ?Plan
    {
        return Cache::remember("plan:{$planId}", self::CACHE_TTL, function () use ($planId) {
            return Plan::find($planId);
        });
    }

    /**
     * Get cached active plans
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getActivePlans()
    {
        return Cache::remember('plans:active', self::CACHE_TTL, function () {
            return Plan::where('status', 'active')->get();
        });
    }

    /**
     * Clear settings cache
     *
     * @param string|null $key
     * @return void
     */
    public function clearSettingsCache(?string $key = null): void
    {
        if ($key) {
            Cache::forget("settings:{$key}");
        } else {
            Cache::forget('settings:all');
        }
    }

    /**
     * Clear plan cache
     *
     * @param int|null $planId
     * @return void
     */
    public function clearPlanCache(?int $planId = null): void
    {
        if ($planId) {
            Cache::forget("plan:{$planId}");
        }
        Cache::forget('plans:active');
    }

    /**
     * Clear all application cache
     *
     * @return void
     */
    public function clearAll(): void
    {
        Cache::flush();
    }

    /**
     * Cache customer statistics
     *
     * @param int $customerId
     * @param array $stats
     * @return void
     */
    public function cacheCustomerStats(int $customerId, array $stats): void
    {
        Cache::put("customer:{$customerId}:stats", $stats, self::CACHE_TTL);
    }

    /**
     * Get cached customer statistics
     *
     * @param int $customerId
     * @return array|null
     */
    public function getCustomerStats(int $customerId): ?array
    {
        return Cache::get("customer:{$customerId}:stats");
    }

    /**
     * Cache campaign results
     *
     * @param int $campaignId
     * @param array $results
     * @return void
     */
    public function cacheCampaignResults(int $campaignId, array $results): void
    {
        Cache::put("campaign:{$campaignId}:results", $results, self::CACHE_TTL);
    }

    /**
     * Get cached campaign results
     *
     * @param int $campaignId
     * @return array|null
     */
    public function getCampaignResults(int $campaignId): ?array
    {
        return Cache::get("campaign:{$campaignId}:results");
    }
}
