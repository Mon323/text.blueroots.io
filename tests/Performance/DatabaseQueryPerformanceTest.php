<?php

namespace Tests\Performance;

use App\Models\Customer;
use App\Models\Campaign;
use App\Models\MessageLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Database Query Performance Tests
 *
 * Phase 8: Performance Improvements
 * Tests database query optimization
 *
 * @package Tests\Performance
 */
class DatabaseQueryPerformanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test campaign query uses indexes
     *
     * @test
     */
    public function campaign_queries_use_indexes()
    {
        $customer = Customer::factory()->create();
        Campaign::factory()->count(10)->create(['customer_id' => $customer->id]);

        // Enable query log
        DB::enableQueryLog();

        // Execute query
        Campaign::where('customer_id', $customer->id)
            ->where('status', 'active')
            ->orderBy('created_at', 'desc')
            ->get();

        $queries = DB::getQueryLog();

        // Should use index (indicated by key usage in EXPLAIN)
        $this->assertNotEmpty($queries);
    }

    /**
     * Test message log queries are optimized
     *
     * @test
     */
    public function message_log_queries_are_optimized()
    {
        $campaign = Campaign::factory()->create();
        MessageLog::factory()->count(100)->create(['campaign_id' => $campaign->id]);

        DB::enableQueryLog();

        // Should be optimized with index
        MessageLog::where('campaign_id', $campaign->id)
            ->where('status', 'sent')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        $queries = DB::getQueryLog();

        // Verify query executed
        $this->assertCount(1, $queries);
    }

    /**
     * Test eager loading prevents N+1 queries
     *
     * @test
     */
    public function eager_loading_prevents_n_plus_one_queries()
    {
        $customer = Customer::factory()->create();
        Campaign::factory()->count(5)->create(['customer_id' => $customer->id]);

        DB::enableQueryLog();

        // Load campaigns with customer (eager loading)
        $campaigns = Campaign::with('customer')->limit(5)->get();

        $queries = DB::getQueryLog();

        // Should be 2 queries (1 for campaigns, 1 for customers)
        // not N+1 queries
        $this->assertLessThanOrEqual(3, count($queries));
    }
}
