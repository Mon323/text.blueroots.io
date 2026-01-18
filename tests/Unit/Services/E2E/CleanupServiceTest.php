<?php

namespace Tests\Unit\Services\E2E;

use App\Models\Campaign;
use App\Models\Contact;
use App\Services\E2E\CleanupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * TDD RED PHASE: Tests for CleanupService
 *
 * CleanupService is responsible for:
 * - Cleaning up expired test data (campaigns, contacts, SMS records)
 * - Deleting old test artifacts (screenshots, logs)
 * - Providing cleanup statistics
 * - Using database transactions for safe cleanup
 *
 * Expected: All tests FAIL with "Class does not exist" until implementation is created.
 *
 * @see thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan-part2.md (Task 5.1)
 */
class CleanupServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Clear any mocked facades
        File::clearResolvedInstances();
    }

    // ========================================
    // Construction Tests
    // ========================================

    /** @test */
    public function cleanup_service_can_be_instantiated()
    {
        $service = new CleanupService();

        $this->assertInstanceOf(CleanupService::class, $service);
    }

    // ========================================
    // cleanupTestData() Method Tests - Campaigns
    // ========================================

    /** @test */
    public function cleanup_test_data_deletes_expired_campaigns()
    {
        // Create expired test campaign
        $expiredCampaign = Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        // Create non-expired test campaign
        $validCampaign = Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->addDay(),
        ]);

        // Create production campaign (should not be affected)
        $productionCampaign = Campaign::factory()->create([
            'is_test_data' => false,
        ]);

        $service = new CleanupService();
        $result = $service->cleanupTestData();

        // Expired campaign should be deleted
        $this->assertDatabaseMissing('campaigns', ['id' => $expiredCampaign->id]);

        // Valid test campaign should remain
        $this->assertDatabaseHas('campaigns', ['id' => $validCampaign->id]);

        // Production campaign should remain
        $this->assertDatabaseHas('campaigns', ['id' => $productionCampaign->id]);

        // Result should include count
        $this->assertArrayHasKey('campaigns_deleted', $result);
        $this->assertEquals(1, $result['campaigns_deleted']);
    }

    /** @test */
    public function cleanup_test_data_deletes_associated_sms_records()
    {
        // Create expired test campaign with messages
        $campaign = Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        // Create associated messages for the campaign
        // Note: This assumes a messages() relationship and Message model
        DB::table('messages')->insert([
            ['campaign_id' => $campaign->id, 'status' => 'sent', 'created_at' => now(), 'updated_at' => now()],
            ['campaign_id' => $campaign->id, 'status' => 'delivered', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Verify messages exist
        $this->assertEquals(2, DB::table('messages')->where('campaign_id', $campaign->id)->count());

        $service = new CleanupService();
        $service->cleanupTestData();

        // Campaign should be deleted
        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);

        // Associated messages should also be deleted
        $this->assertEquals(0, DB::table('messages')->where('campaign_id', $campaign->id)->count());
    }

    /** @test */
    public function cleanup_test_data_deletes_multiple_expired_campaigns()
    {
        // Create multiple expired test campaigns
        $expiredCampaigns = [];
        for ($i = 0; $i < 5; $i++) {
            $expiredCampaigns[] = Campaign::factory()->create([
                'is_test_data' => true,
                'test_expires_at' => now()->subHours($i + 1),
            ]);
        }

        $service = new CleanupService();
        $result = $service->cleanupTestData();

        // All expired campaigns should be deleted
        foreach ($expiredCampaigns as $campaign) {
            $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
        }

        $this->assertEquals(5, $result['campaigns_deleted']);
    }

    /** @test */
    public function cleanup_test_data_skips_campaigns_with_null_test_expires_at()
    {
        // Campaign with null expiration (should not be deleted)
        $campaignWithNullExpiry = Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => null,
        ]);

        $service = new CleanupService();
        $result = $service->cleanupTestData();

        // Campaign should NOT be deleted (null expiration means indefinite)
        $this->assertDatabaseHas('campaigns', ['id' => $campaignWithNullExpiry->id]);
        $this->assertEquals(0, $result['campaigns_deleted']);
    }

    // ========================================
    // cleanupTestData() Method Tests - Contacts
    // ========================================

    /** @test */
    public function cleanup_test_data_deletes_expired_contacts()
    {
        // Create expired test contact
        $expiredContact = Contact::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        // Create non-expired test contact
        $validContact = Contact::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->addDay(),
        ]);

        // Create production contact (should not be affected)
        $productionContact = Contact::factory()->create([
            'is_test_data' => false,
        ]);

        $service = new CleanupService();
        $result = $service->cleanupTestData();

        // Expired contact should be deleted
        $this->assertDatabaseMissing('contacts', ['id' => $expiredContact->id]);

        // Valid test contact should remain
        $this->assertDatabaseHas('contacts', ['id' => $validContact->id]);

        // Production contact should remain
        $this->assertDatabaseHas('contacts', ['id' => $productionContact->id]);

        // Result should include count
        $this->assertArrayHasKey('contacts_deleted', $result);
        $this->assertEquals(1, $result['contacts_deleted']);
    }

    /** @test */
    public function cleanup_test_data_deletes_multiple_expired_contacts()
    {
        // Create multiple expired test contacts
        $expiredContacts = [];
        for ($i = 0; $i < 10; $i++) {
            $expiredContacts[] = Contact::factory()->create([
                'is_test_data' => true,
                'test_expires_at' => now()->subMinutes($i + 1),
            ]);
        }

        $service = new CleanupService();
        $result = $service->cleanupTestData();

        // All expired contacts should be deleted
        foreach ($expiredContacts as $contact) {
            $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
        }

        $this->assertEquals(10, $result['contacts_deleted']);
    }

    // ========================================
    // cleanupTestData() Method Tests - Transactions
    // ========================================

    /** @test */
    public function cleanup_test_data_uses_database_transaction()
    {
        // Create expired test data
        Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        Contact::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        // Spy on DB facade to verify transaction is used
        DB::shouldReceive('beginTransaction')->once();
        DB::shouldReceive('commit')->once();

        // Allow other DB operations to pass through
        DB::shouldReceive('table')->passthru();

        $service = new CleanupService();
        $service->cleanupTestData();

        // Mockery verifies the expectations in tearDown
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function cleanup_test_data_rollback_on_error()
    {
        // Create test campaign
        $campaign = Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        // Mock Campaign to throw an exception during deletion
        $this->partialMock(Campaign::class, function ($mock) {
            $mock->shouldReceive('delete')
                ->andThrow(new \Exception('Database error'));
        });

        $service = new CleanupService();

        $this->expectException(\Exception::class);
        $service->cleanupTestData();

        // Campaign should still exist because transaction was rolled back
        $this->assertDatabaseHas('campaigns', ['id' => $campaign->id]);
    }

    /** @test */
    public function cleanup_test_data_rollback_preserves_all_data_on_partial_failure()
    {
        // Create multiple campaigns and contacts
        $campaigns = [];
        $contacts = [];

        for ($i = 0; $i < 3; $i++) {
            $campaigns[] = Campaign::factory()->create([
                'is_test_data' => true,
                'test_expires_at' => now()->subHour(),
            ]);
        }

        for ($i = 0; $i < 3; $i++) {
            $contacts[] = Contact::factory()->create([
                'is_test_data' => true,
                'test_expires_at' => now()->subHour(),
            ]);
        }

        // Simulate failure during contact deletion (after campaigns might be deleted)
        DB::shouldReceive('beginTransaction')->once();
        DB::shouldReceive('rollBack')->once();

        // Force an exception after some deletions
        Contact::deleting(function ($contact) {
            static $count = 0;
            $count++;
            if ($count === 2) {
                throw new \Exception('Simulated database error');
            }
        });

        $service = new CleanupService();

        try {
            $service->cleanupTestData();
        } catch (\Exception $e) {
            // Expected
        }

        // All data should be preserved due to rollback
        foreach ($campaigns as $campaign) {
            $this->assertDatabaseHas('campaigns', ['id' => $campaign->id]);
        }

        foreach ($contacts as $contact) {
            $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
        }
    }

    // ========================================
    // cleanupTestData() Method Tests - Return Statistics
    // ========================================

    /** @test */
    public function cleanup_test_data_returns_count_statistics()
    {
        // Create mixed test data
        Campaign::factory()->count(3)->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        Contact::factory()->count(7)->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        $service = new CleanupService();
        $result = $service->cleanupTestData();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('campaigns_deleted', $result);
        $this->assertArrayHasKey('contacts_deleted', $result);
        $this->assertArrayHasKey('artifacts_deleted', $result);

        $this->assertEquals(3, $result['campaigns_deleted']);
        $this->assertEquals(7, $result['contacts_deleted']);
    }

    /** @test */
    public function cleanup_test_data_returns_zero_counts_when_nothing_to_delete()
    {
        // No expired test data exists
        $service = new CleanupService();
        $result = $service->cleanupTestData();

        $this->assertEquals(0, $result['campaigns_deleted']);
        $this->assertEquals(0, $result['contacts_deleted']);
        $this->assertEquals(0, $result['artifacts_deleted']);
    }

    // ========================================
    // cleanupArtifacts() Method Tests
    // ========================================

    /** @test */
    public function cleanup_artifacts_deletes_directories_older_than_retention_days()
    {
        $testsPath = storage_path('app/tests');

        // Create old UUID directory (should be deleted)
        $oldDirName = '550e8400-e29b-41d4-a716-446655440000';
        $oldDirPath = "{$testsPath}/{$oldDirName}";

        // Create recent UUID directory (should NOT be deleted)
        $newDirName = '550e8400-e29b-41d4-a716-446655440001';
        $newDirPath = "{$testsPath}/{$newDirName}";

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn([$oldDirPath, $newDirPath]);

        File::shouldReceive('lastModified')
            ->with($oldDirPath)
            ->andReturn(now()->subDays(10)->timestamp); // 10 days old

        File::shouldReceive('lastModified')
            ->with($newDirPath)
            ->andReturn(now()->subDays(2)->timestamp); // 2 days old

        File::shouldReceive('deleteDirectory')
            ->with($oldDirPath)
            ->once()
            ->andReturn(true);

        // Should NOT delete the new directory
        File::shouldReceive('deleteDirectory')
            ->with($newDirPath)
            ->never();

        $service = new CleanupService();
        $count = $service->cleanupArtifacts(7); // 7 days retention

        $this->assertEquals(1, $count);
    }

    /** @test */
    public function cleanup_artifacts_skips_non_uuid_directories()
    {
        $testsPath = storage_path('app/tests');

        // Create non-UUID directories (should be skipped)
        $tempDir = "{$testsPath}/temp";
        $cacheDir = "{$testsPath}/cache";
        $randomDir = "{$testsPath}/some-random-folder";

        // Create old UUID directory (should be deleted)
        $oldUuidDir = "{$testsPath}/550e8400-e29b-41d4-a716-446655440000";

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn([$tempDir, $cacheDir, $randomDir, $oldUuidDir]);

        // Only the UUID directory should have lastModified checked
        File::shouldReceive('lastModified')
            ->with($oldUuidDir)
            ->andReturn(now()->subDays(10)->timestamp);

        // Only the old UUID directory should be deleted
        File::shouldReceive('deleteDirectory')
            ->with($oldUuidDir)
            ->once()
            ->andReturn(true);

        // Non-UUID directories should NOT be deleted
        File::shouldReceive('deleteDirectory')
            ->with($tempDir)
            ->never();
        File::shouldReceive('deleteDirectory')
            ->with($cacheDir)
            ->never();
        File::shouldReceive('deleteDirectory')
            ->with($randomDir)
            ->never();

        $service = new CleanupService();
        $count = $service->cleanupArtifacts(7);

        $this->assertEquals(1, $count);
    }

    /** @test */
    public function cleanup_artifacts_returns_deleted_count()
    {
        $testsPath = storage_path('app/tests');

        // Create multiple old UUID directories
        $oldDirs = [
            "{$testsPath}/550e8400-e29b-41d4-a716-446655440000",
            "{$testsPath}/550e8400-e29b-41d4-a716-446655440001",
            "{$testsPath}/550e8400-e29b-41d4-a716-446655440002",
        ];

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn($oldDirs);

        foreach ($oldDirs as $dir) {
            File::shouldReceive('lastModified')
                ->with($dir)
                ->andReturn(now()->subDays(15)->timestamp);

            File::shouldReceive('deleteDirectory')
                ->with($dir)
                ->once()
                ->andReturn(true);
        }

        $service = new CleanupService();
        $count = $service->cleanupArtifacts(7);

        $this->assertEquals(3, $count);
    }

    /** @test */
    public function cleanup_artifacts_returns_zero_when_tests_directory_does_not_exist()
    {
        $testsPath = storage_path('app/tests');

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(false);

        $service = new CleanupService();
        $count = $service->cleanupArtifacts(7);

        $this->assertEquals(0, $count);
    }

    /** @test */
    public function cleanup_artifacts_accepts_custom_retention_days()
    {
        $testsPath = storage_path('app/tests');

        // Directory is 5 days old
        $dir = "{$testsPath}/550e8400-e29b-41d4-a716-446655440000";

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn([$dir]);

        File::shouldReceive('lastModified')
            ->with($dir)
            ->andReturn(now()->subDays(5)->timestamp);

        // With 7 days retention, 5-day old dir should NOT be deleted
        File::shouldReceive('deleteDirectory')->never();

        $service = new CleanupService();
        $count = $service->cleanupArtifacts(7);

        $this->assertEquals(0, $count);

        // Reset mocks for second test
        File::clearResolvedInstances();

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn([$dir]);

        File::shouldReceive('lastModified')
            ->with($dir)
            ->andReturn(now()->subDays(5)->timestamp);

        // With 3 days retention, 5-day old dir SHOULD be deleted
        File::shouldReceive('deleteDirectory')
            ->with($dir)
            ->once()
            ->andReturn(true);

        $service2 = new CleanupService();
        $count2 = $service2->cleanupArtifacts(3);

        $this->assertEquals(1, $count2);
    }

    /** @test */
    public function cleanup_artifacts_defaults_to_seven_days_retention()
    {
        $testsPath = storage_path('app/tests');

        // Directory is 8 days old (should be deleted with default 7 day retention)
        $dir = "{$testsPath}/550e8400-e29b-41d4-a716-446655440000";

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn([$dir]);

        File::shouldReceive('lastModified')
            ->with($dir)
            ->andReturn(now()->subDays(8)->timestamp);

        File::shouldReceive('deleteDirectory')
            ->with($dir)
            ->once()
            ->andReturn(true);

        $service = new CleanupService();
        $count = $service->cleanupArtifacts(); // Uses default 7 days

        $this->assertEquals(1, $count);
    }

    /** @test */
    public function cleanup_artifacts_handles_delete_failure_gracefully()
    {
        $testsPath = storage_path('app/tests');

        $dir1 = "{$testsPath}/550e8400-e29b-41d4-a716-446655440000";
        $dir2 = "{$testsPath}/550e8400-e29b-41d4-a716-446655440001";

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn([$dir1, $dir2]);

        File::shouldReceive('lastModified')
            ->andReturn(now()->subDays(10)->timestamp);

        // First delete fails
        File::shouldReceive('deleteDirectory')
            ->with($dir1)
            ->once()
            ->andThrow(new \Exception('Permission denied'));

        // Second delete succeeds
        File::shouldReceive('deleteDirectory')
            ->with($dir2)
            ->once()
            ->andReturn(true);

        $service = new CleanupService();
        $count = $service->cleanupArtifacts(7);

        // Should return 1 (only successful deletes counted)
        $this->assertEquals(1, $count);
    }

    // ========================================
    // getCleanupStats() Method Tests
    // ========================================

    /** @test */
    public function get_cleanup_stats_returns_pending_cleanup_counts()
    {
        // Create expired test campaigns
        Campaign::factory()->count(3)->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        // Create non-expired test campaigns (should NOT be counted)
        Campaign::factory()->count(2)->create([
            'is_test_data' => true,
            'test_expires_at' => now()->addHour(),
        ]);

        // Create expired test contacts
        Contact::factory()->count(5)->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        $service = new CleanupService();
        $stats = $service->getCleanupStats();

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('expired_campaigns', $stats);
        $this->assertArrayHasKey('expired_contacts', $stats);
        $this->assertArrayHasKey('old_artifacts', $stats);

        $this->assertEquals(3, $stats['expired_campaigns']);
        $this->assertEquals(5, $stats['expired_contacts']);
    }

    /** @test */
    public function get_cleanup_stats_returns_old_artifacts_count()
    {
        $testsPath = storage_path('app/tests');

        // Create old UUID directories (older than 7 days)
        $oldDirs = [
            "{$testsPath}/550e8400-e29b-41d4-a716-446655440000",
            "{$testsPath}/550e8400-e29b-41d4-a716-446655440001",
        ];

        // Create recent UUID directory
        $newDir = "{$testsPath}/550e8400-e29b-41d4-a716-446655440002";

        // Non-UUID directory (should not be counted)
        $tempDir = "{$testsPath}/temp";

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn(array_merge($oldDirs, [$newDir, $tempDir]));

        foreach ($oldDirs as $dir) {
            File::shouldReceive('lastModified')
                ->with($dir)
                ->andReturn(now()->subDays(10)->timestamp);
        }

        File::shouldReceive('lastModified')
            ->with($newDir)
            ->andReturn(now()->subDays(2)->timestamp);

        // temp dir is not UUID format, so lastModified should not be called for it

        $service = new CleanupService();
        $stats = $service->getCleanupStats();

        $this->assertEquals(2, $stats['old_artifacts']);
    }

    /** @test */
    public function get_cleanup_stats_returns_zero_counts_when_nothing_pending()
    {
        // No test data exists
        $testsPath = storage_path('app/tests');

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(false);

        $service = new CleanupService();
        $stats = $service->getCleanupStats();

        $this->assertEquals(0, $stats['expired_campaigns']);
        $this->assertEquals(0, $stats['expired_contacts']);
        $this->assertEquals(0, $stats['old_artifacts']);
    }

    /** @test */
    public function get_cleanup_stats_excludes_production_data()
    {
        // Create production data (should NOT be counted)
        Campaign::factory()->create([
            'is_test_data' => false,
            'test_expires_at' => now()->subHour(),
        ]);

        Contact::factory()->create([
            'is_test_data' => false,
            'test_expires_at' => now()->subHour(),
        ]);

        File::shouldReceive('isDirectory')
            ->andReturn(false);

        $service = new CleanupService();
        $stats = $service->getCleanupStats();

        // Production data should not be counted
        $this->assertEquals(0, $stats['expired_campaigns']);
        $this->assertEquals(0, $stats['expired_contacts']);
    }

    /** @test */
    public function get_cleanup_stats_uses_default_7_day_retention_for_artifacts()
    {
        $testsPath = storage_path('app/tests');

        // 6 days old (should NOT be counted as old with 7-day retention)
        $recentDir = "{$testsPath}/550e8400-e29b-41d4-a716-446655440000";

        // 8 days old (should be counted)
        $oldDir = "{$testsPath}/550e8400-e29b-41d4-a716-446655440001";

        File::shouldReceive('isDirectory')
            ->with($testsPath)
            ->andReturn(true);

        File::shouldReceive('directories')
            ->with($testsPath)
            ->andReturn([$recentDir, $oldDir]);

        File::shouldReceive('lastModified')
            ->with($recentDir)
            ->andReturn(now()->subDays(6)->timestamp);

        File::shouldReceive('lastModified')
            ->with($oldDir)
            ->andReturn(now()->subDays(8)->timestamp);

        $service = new CleanupService();
        $stats = $service->getCleanupStats();

        // Only the 8-day-old directory should be counted
        $this->assertEquals(1, $stats['old_artifacts']);
    }

    // ========================================
    // Integration Tests
    // ========================================

    /** @test */
    public function cleanup_integration_deletes_campaigns_and_contacts_together()
    {
        // Create expired test data
        $campaign = Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        $contact = Contact::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        $service = new CleanupService();
        $result = $service->cleanupTestData();

        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);

        $this->assertEquals(1, $result['campaigns_deleted']);
        $this->assertEquals(1, $result['contacts_deleted']);
    }

    /** @test */
    public function cleanup_service_can_be_called_multiple_times()
    {
        // First run - create and cleanup data
        $campaign1 = Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        $service = new CleanupService();
        $result1 = $service->cleanupTestData();

        $this->assertEquals(1, $result1['campaigns_deleted']);

        // Second run - create more data and cleanup again
        $campaign2 = Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subMinutes(30),
        ]);

        $result2 = $service->cleanupTestData();

        $this->assertEquals(1, $result2['campaigns_deleted']);

        // Both campaigns should be gone
        $this->assertDatabaseMissing('campaigns', ['id' => $campaign1->id]);
        $this->assertDatabaseMissing('campaigns', ['id' => $campaign2->id]);
    }

    /** @test */
    public function cleanup_service_logs_operations()
    {
        \Illuminate\Support\Facades\Log::shouldReceive('info')
            ->atLeast()
            ->once()
            ->with(\Mockery::pattern('/E2E Cleanup/'), \Mockery::any());

        Campaign::factory()->create([
            'is_test_data' => true,
            'test_expires_at' => now()->subHour(),
        ]);

        $service = new CleanupService();
        $service->cleanupTestData();

        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
