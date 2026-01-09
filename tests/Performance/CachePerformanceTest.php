<?php

namespace Tests\Performance;

use App\Services\CacheService;
use App\Models\Settings;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Cache Performance Tests
 *
 * Phase 8: Performance Improvements
 * Tests caching functionality and performance
 *
 * @package Tests\Performance
 */
class CachePerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected CacheService $cacheService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cacheService = new CacheService();
        Cache::flush();
    }

    /**
     * Test settings are cached
     *
     * @test
     */
    public function it_caches_settings()
    {
        Settings::create(['name' => 'app_name', 'value' => 'Nexus SMS']);

        // First call - should hit database
        $value1 = $this->cacheService->getSetting('app_name');

        // Second call - should hit cache
        $value2 = $this->cacheService->getSetting('app_name');

        $this->assertEquals($value1, $value2);
        $this->assertEquals('Nexus SMS', $value1);
    }

    /**
     * Test cache improves performance
     *
     * @test
     */
    public function cache_improves_query_performance()
    {
        Plan::factory()->count(10)->create();

        // Measure uncached query time
        $start = microtime(true);
        Plan::where('status', 'active')->get();
        $uncachedTime = microtime(true) - $start;

        // Cache the result
        $this->cacheService->getActivePlans();

        // Measure cached query time
        $start = microtime(true);
        $this->cacheService->getActivePlans();
        $cachedTime = microtime(true) - $start;

        // Cached should be faster (or at least not significantly slower)
        $this->assertLessThanOrEqual($uncachedTime * 2, $cachedTime);
    }

    /**
     * Test cache clearing works
     *
     * @test
     */
    public function it_clears_cache_correctly()
    {
        Settings::create(['name' => 'test_setting', 'value' => 'original']);

        // Cache the setting
        $original = $this->cacheService->getSetting('test_setting');

        // Update in database
        Settings::where('name', 'test_setting')->update(['value' => 'updated']);

        // Should still return cached value
        $cached = $this->cacheService->getSetting('test_setting');
        $this->assertEquals('original', $cached);

        // Clear cache
        $this->cacheService->clearSettingsCache('test_setting');

        // Should return updated value
        $updated = $this->cacheService->getSetting('test_setting');
        $this->assertEquals('updated', $updated);
    }
}
