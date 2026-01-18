<?php

namespace Tests\Feature\Console;

use App\Console\Commands\CleanupE2EData;
use App\Services\E2E\CleanupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * TDD RED PHASE: Tests for CleanupE2EData Artisan Command
 *
 * CleanupE2EData is the CLI entry point for cleaning up expired E2E test data
 * and old artifact directories.
 *
 * It provides:
 * - Command signature: test:e2e:cleanup with options (--dry-run, --artifacts-only)
 * - Dry-run mode: Shows stats without deleting
 * - Artifacts-only mode: Skips test data cleanup
 * - Normal mode: Calls both cleanupTestData() and cleanupArtifacts()
 * - Displays summary table/messages
 * - Returns exit code 0 on success, 1 on failure
 * - Exception handling with error messages
 *
 * Expected: All tests FAIL with "Unable to resolve command" until implementation is created.
 *
 * @see thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan-part2.md (Task 5.2)
 */
class CleanupE2EDataTest extends TestCase
{
    use RefreshDatabase;

    // ========================================
    // Command Registration Tests
    // ========================================

    /** @test */
    public function command_is_registered_in_artisan()
    {
        $commands = Artisan::all();

        $this->assertArrayHasKey('test:e2e:cleanup', $commands);
    }

    /** @test */
    public function command_class_exists()
    {
        $this->assertTrue(class_exists(CleanupE2EData::class));
    }

    /** @test */
    public function command_has_correct_signature()
    {
        $command = $this->app->make(CleanupE2EData::class);

        $this->assertEquals('test:e2e:cleanup', $command->getName());
    }

    /** @test */
    public function command_has_description()
    {
        $command = $this->app->make(CleanupE2EData::class);

        $this->assertNotEmpty($command->getDescription());
        $this->assertStringContainsString('E2E', $command->getDescription());
    }

    // ========================================
    // Command Options Tests
    // ========================================

    /** @test */
    public function command_accepts_dry_run_option()
    {
        $command = $this->app->make(CleanupE2EData::class);
        $definition = $command->getDefinition();

        $this->assertTrue($definition->hasOption('dry-run'));
    }

    /** @test */
    public function dry_run_option_is_flag()
    {
        $command = $this->app->make(CleanupE2EData::class);
        $definition = $command->getDefinition();
        $option = $definition->getOption('dry-run');

        $this->assertFalse($option->acceptValue());
    }

    /** @test */
    public function command_accepts_artifacts_only_option()
    {
        $command = $this->app->make(CleanupE2EData::class);
        $definition = $command->getDefinition();

        $this->assertTrue($definition->hasOption('artifacts-only'));
    }

    /** @test */
    public function artifacts_only_option_is_flag()
    {
        $command = $this->app->make(CleanupE2EData::class);
        $definition = $command->getDefinition();
        $option = $definition->getOption('artifacts-only');

        $this->assertFalse($option->acceptValue());
    }

    // ========================================
    // Dry Run Mode Tests
    // ========================================

    /** @test */
    public function dry_run_mode_displays_warning_message()
    {
        $mockCleanup = $this->createMockCleanupServiceForDryRun();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup', ['--dry-run' => true])
            ->expectsOutputToContain('DRY RUN');
    }

    /** @test */
    public function dry_run_mode_shows_stats_without_deleting()
    {
        $mockCleanup = $this->createMockCleanupServiceForDryRun([
            'expired_campaigns' => 5,
            'expired_contacts' => 10,
            'old_artifacts' => 3,
        ]);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup', ['--dry-run' => true])
            ->assertExitCode(0);

        // Verify getCleanupStats was called but cleanup methods were not
        $mockCleanup->shouldHaveReceived('getCleanupStats')->once();
        $mockCleanup->shouldNotHaveReceived('cleanupTestData');
        $mockCleanup->shouldNotHaveReceived('cleanupArtifacts');
    }

    /** @test */
    public function dry_run_mode_displays_stats_table()
    {
        $mockCleanup = $this->createMockCleanupServiceForDryRun([
            'expired_campaigns' => 5,
            'expired_contacts' => 10,
            'old_artifacts' => 3,
        ]);
        $this->instance(CleanupService::class, $mockCleanup);

        $expectedRows = [
            ['Expired Campaigns', '5'],
            ['Expired Contacts', '10'],
            ['Old Artifacts (7+ days)', '3'],
        ];

        $this->artisan('test:e2e:cleanup', ['--dry-run' => true])
            ->expectsTable(
                ['Type', 'Count'],
                $expectedRows
            );
    }

    /** @test */
    public function dry_run_mode_returns_exit_code_0()
    {
        $mockCleanup = $this->createMockCleanupServiceForDryRun();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup', ['--dry-run' => true])
            ->assertExitCode(0);
    }

    // ========================================
    // Artifacts-Only Mode Tests
    // ========================================

    /** @test */
    public function artifacts_only_mode_skips_test_data_cleanup()
    {
        $mockCleanup = $this->createMockCleanupServiceForArtifactsOnly();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup', ['--artifacts-only' => true])
            ->assertExitCode(0);

        $mockCleanup->shouldNotHaveReceived('cleanupTestData');
        $mockCleanup->shouldHaveReceived('cleanupArtifacts')->once();
    }

    /** @test */
    public function artifacts_only_mode_calls_cleanup_artifacts()
    {
        $mockCleanup = $this->createMockCleanupServiceForArtifactsOnly(7);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup', ['--artifacts-only' => true])
            ->assertExitCode(0);

        $mockCleanup->shouldHaveReceived('cleanupArtifacts')->with(7)->once();
    }

    /** @test */
    public function artifacts_only_mode_displays_artifacts_deleted_message()
    {
        $mockCleanup = $this->createMockCleanupServiceForArtifactsOnly(7, 5);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup', ['--artifacts-only' => true])
            ->expectsOutputToContain('5 artifact directories');
    }

    // ========================================
    // Normal Mode Tests
    // ========================================

    /** @test */
    public function normal_mode_calls_cleanup_test_data()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->assertExitCode(0);

        $mockCleanup->shouldHaveReceived('cleanupTestData')->once();
    }

    /** @test */
    public function normal_mode_calls_cleanup_artifacts()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->assertExitCode(0);

        $mockCleanup->shouldHaveReceived('cleanupArtifacts')->once();
    }

    /** @test */
    public function normal_mode_calls_both_cleanup_methods()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->assertExitCode(0);

        $mockCleanup->shouldHaveReceived('cleanupTestData')->once();
        $mockCleanup->shouldHaveReceived('cleanupArtifacts')->once();
    }

    /** @test */
    public function normal_mode_displays_test_data_cleanup_progress()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('Cleaning up test data');
    }

    /** @test */
    public function normal_mode_displays_artifacts_cleanup_progress()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('Cleaning up artifacts');
    }

    // ========================================
    // Output Display Tests
    // ========================================

    /** @test */
    public function command_displays_header_message()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('E2E Test Data Cleanup');
    }

    /** @test */
    public function command_displays_campaigns_deleted_count()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode([
            'campaigns_deleted' => 3,
            'contacts_deleted' => 10,
            'artifacts_deleted' => 0,
        ]);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('3 campaigns');
    }

    /** @test */
    public function command_displays_contacts_deleted_count()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode([
            'campaigns_deleted' => 0,
            'contacts_deleted' => 15,
            'artifacts_deleted' => 0,
        ]);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('15 contacts');
    }

    /** @test */
    public function command_displays_artifacts_deleted_count()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode([
            'campaigns_deleted' => 0,
            'contacts_deleted' => 0,
            'artifacts_deleted' => 0,
        ], 7);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('7 artifact directories');
    }

    /** @test */
    public function command_displays_cleanup_complete_message()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('Cleanup complete');
    }

    // ========================================
    // Exit Code Tests
    // ========================================

    /** @test */
    public function command_returns_exit_code_0_on_success()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode();
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->assertExitCode(0);
    }

    /** @test */
    public function command_returns_exit_code_1_on_failure()
    {
        $mockCleanup = Mockery::mock(CleanupService::class);
        $mockCleanup->shouldReceive('cleanupTestData')
            ->andThrow(new \Exception('Database error'));

        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->assertExitCode(1);
    }

    // ========================================
    // Exception Handling Tests
    // ========================================

    /** @test */
    public function command_displays_error_message_when_exception_occurs()
    {
        $mockCleanup = Mockery::mock(CleanupService::class);
        $mockCleanup->shouldReceive('cleanupTestData')
            ->andThrow(new \Exception('Database connection failed'));

        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('Cleanup failed');
    }

    /** @test */
    public function command_displays_exception_message()
    {
        $mockCleanup = Mockery::mock(CleanupService::class);
        $mockCleanup->shouldReceive('cleanupTestData')
            ->andThrow(new \Exception('Custom error message'));

        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('Custom error message');
    }

    /** @test */
    public function command_handles_exception_in_artifacts_cleanup()
    {
        $mockCleanup = Mockery::mock(CleanupService::class);
        $mockCleanup->shouldReceive('cleanupTestData')
            ->andReturn([
                'campaigns_deleted' => 0,
                'contacts_deleted' => 0,
                'artifacts_deleted' => 0,
            ]);
        $mockCleanup->shouldReceive('cleanupArtifacts')
            ->andThrow(new \Exception('File system error'));

        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('Cleanup failed')
            ->assertExitCode(1);
    }

    // ========================================
    // Help Output Tests
    // ========================================

    /** @test */
    public function help_displays_command_description()
    {
        $this->artisan('help', ['command_name' => 'test:e2e:cleanup'])
            ->expectsOutputToContain('E2E');
    }

    /** @test */
    public function help_displays_dry_run_option()
    {
        $this->artisan('help', ['command_name' => 'test:e2e:cleanup'])
            ->expectsOutputToContain('--dry-run');
    }

    /** @test */
    public function help_displays_artifacts_only_option()
    {
        $this->artisan('help', ['command_name' => 'test:e2e:cleanup'])
            ->expectsOutputToContain('--artifacts-only');
    }

    // ========================================
    // Integration Tests
    // ========================================

    /** @test */
    public function full_command_flow_for_successful_cleanup()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode([
            'campaigns_deleted' => 5,
            'contacts_deleted' => 20,
            'artifacts_deleted' => 0,
        ], 10);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('E2E Test Data Cleanup')
            ->expectsOutputToContain('Cleaning up test data')
            ->expectsOutputToContain('5 campaigns')
            ->expectsOutputToContain('20 contacts')
            ->expectsOutputToContain('Cleaning up artifacts')
            ->expectsOutputToContain('10 artifact directories')
            ->expectsOutputToContain('Cleanup complete')
            ->assertExitCode(0);
    }

    /** @test */
    public function full_command_flow_for_dry_run()
    {
        $mockCleanup = $this->createMockCleanupServiceForDryRun([
            'expired_campaigns' => 5,
            'expired_contacts' => 20,
            'old_artifacts' => 10,
        ]);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup', ['--dry-run' => true])
            ->expectsOutputToContain('E2E Test Data Cleanup')
            ->expectsOutputToContain('DRY RUN')
            ->assertExitCode(0);

        $mockCleanup->shouldHaveReceived('getCleanupStats')->once();
        $mockCleanup->shouldNotHaveReceived('cleanupTestData');
        $mockCleanup->shouldNotHaveReceived('cleanupArtifacts');
    }

    /** @test */
    public function full_command_flow_for_artifacts_only()
    {
        $mockCleanup = $this->createMockCleanupServiceForArtifactsOnly(7, 15);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup', ['--artifacts-only' => true])
            ->expectsOutputToContain('E2E Test Data Cleanup')
            ->expectsOutputToContain('Cleaning up artifacts')
            ->expectsOutputToContain('15 artifact directories')
            ->expectsOutputToContain('Cleanup complete')
            ->assertExitCode(0);

        $mockCleanup->shouldNotHaveReceived('cleanupTestData');
        $mockCleanup->shouldHaveReceived('cleanupArtifacts')->once();
    }

    /** @test */
    public function full_command_flow_for_failed_cleanup()
    {
        $mockCleanup = Mockery::mock(CleanupService::class);
        $mockCleanup->shouldReceive('cleanupTestData')
            ->andThrow(new \Exception('Database connection lost'));

        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('E2E Test Data Cleanup')
            ->expectsOutputToContain('Cleanup failed')
            ->expectsOutputToContain('Database connection lost')
            ->assertExitCode(1);
    }

    // ========================================
    // Edge Case Tests
    // ========================================

    /** @test */
    public function command_handles_zero_items_to_cleanup()
    {
        $mockCleanup = $this->createMockCleanupServiceForNormalMode([
            'campaigns_deleted' => 0,
            'contacts_deleted' => 0,
            'artifacts_deleted' => 0,
        ], 0);
        $this->instance(CleanupService::class, $mockCleanup);

        $this->artisan('test:e2e:cleanup')
            ->expectsOutputToContain('0 campaigns')
            ->expectsOutputToContain('0 contacts')
            ->expectsOutputToContain('0 artifact directories')
            ->expectsOutputToContain('Cleanup complete')
            ->assertExitCode(0);
    }

    /** @test */
    public function dry_run_with_zero_items_shows_zero_counts()
    {
        $mockCleanup = $this->createMockCleanupServiceForDryRun([
            'expired_campaigns' => 0,
            'expired_contacts' => 0,
            'old_artifacts' => 0,
        ]);
        $this->instance(CleanupService::class, $mockCleanup);

        $expectedRows = [
            ['Expired Campaigns', '0'],
            ['Expired Contacts', '0'],
            ['Old Artifacts (7+ days)', '0'],
        ];

        $this->artisan('test:e2e:cleanup', ['--dry-run' => true])
            ->expectsTable(
                ['Type', 'Count'],
                $expectedRows
            )
            ->assertExitCode(0);
    }

    // ========================================
    // CleanupService Dependency Tests
    // ========================================

    /** @test */
    public function cleanup_service_class_exists()
    {
        $this->assertTrue(class_exists(CleanupService::class));
    }

    /** @test */
    public function cleanup_service_has_cleanup_test_data_method()
    {
        $this->assertTrue(method_exists(CleanupService::class, 'cleanupTestData'));
    }

    /** @test */
    public function cleanup_service_has_cleanup_artifacts_method()
    {
        $this->assertTrue(method_exists(CleanupService::class, 'cleanupArtifacts'));
    }

    /** @test */
    public function cleanup_service_has_get_cleanup_stats_method()
    {
        $this->assertTrue(method_exists(CleanupService::class, 'getCleanupStats'));
    }

    // ========================================
    // Helper Methods
    // ========================================

    /**
     * Create a mock CleanupService for dry-run mode.
     *
     * @param array|null $stats The stats to return from getCleanupStats()
     * @return MockInterface
     */
    private function createMockCleanupServiceForDryRun(?array $stats = null): MockInterface
    {
        $defaultStats = [
            'expired_campaigns' => 0,
            'expired_contacts' => 0,
            'old_artifacts' => 0,
        ];

        $mockCleanup = Mockery::mock(CleanupService::class);
        $mockCleanup->shouldReceive('getCleanupStats')
            ->andReturn($stats ?? $defaultStats);

        // These should not be called in dry-run mode
        $mockCleanup->shouldReceive('cleanupTestData')->never();
        $mockCleanup->shouldReceive('cleanupArtifacts')->never();

        return $mockCleanup;
    }

    /**
     * Create a mock CleanupService for artifacts-only mode.
     *
     * @param int $daysToKeep The days to keep parameter expected
     * @param int $artifactsDeleted The number of artifacts deleted
     * @return MockInterface
     */
    private function createMockCleanupServiceForArtifactsOnly(int $daysToKeep = 7, int $artifactsDeleted = 0): MockInterface
    {
        $mockCleanup = Mockery::mock(CleanupService::class);

        // cleanupTestData should not be called in artifacts-only mode
        $mockCleanup->shouldReceive('cleanupTestData')->never();

        // cleanupArtifacts should be called with the days to keep
        $mockCleanup->shouldReceive('cleanupArtifacts')
            ->with($daysToKeep)
            ->andReturn($artifactsDeleted);

        return $mockCleanup;
    }

    /**
     * Create a mock CleanupService for normal mode.
     *
     * @param array|null $testDataResult The result from cleanupTestData()
     * @param int $artifactsDeleted The number of artifacts deleted
     * @return MockInterface
     */
    private function createMockCleanupServiceForNormalMode(?array $testDataResult = null, int $artifactsDeleted = 0): MockInterface
    {
        $defaultResult = [
            'campaigns_deleted' => 0,
            'contacts_deleted' => 0,
            'artifacts_deleted' => 0,
        ];

        $mockCleanup = Mockery::mock(CleanupService::class);

        $mockCleanup->shouldReceive('cleanupTestData')
            ->andReturn($testDataResult ?? $defaultResult);

        $mockCleanup->shouldReceive('cleanupArtifacts')
            ->with(7)
            ->andReturn($artifactsDeleted);

        return $mockCleanup;
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
