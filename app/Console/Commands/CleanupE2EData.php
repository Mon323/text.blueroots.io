<?php

namespace App\Console\Commands;

use App\Services\E2E\CleanupService;
use Illuminate\Console\Command;

/**
 * CleanupE2EData - Artisan command to clean up expired E2E test data.
 *
 * Provides CLI interface for:
 * - Cleaning up expired test campaigns and contacts
 * - Cleaning up old artifact directories
 * - Dry-run mode to preview what would be deleted
 * - Artifacts-only mode to skip test data cleanup
 */
class CleanupE2EData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:e2e:cleanup
                            {--dry-run : Show what would be deleted without actually deleting}
                            {--artifacts-only : Only cleanup artifacts, not test data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired E2E test data and old artifacts';

    /**
     * Execute the console command.
     *
     * @return int Exit code (0 = success, 1 = failure)
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $artifactsOnly = $this->option('artifacts-only');

        $this->info('E2E Test Data Cleanup');
        $this->newLine();

        // Get CleanupService from container for testability
        $cleanup = app(CleanupService::class);

        // Dry-run mode - show stats without deleting
        if ($dryRun) {
            $this->warn('DRY RUN MODE - No data will be deleted');
            $this->newLine();

            try {
                $stats = $cleanup->getCleanupStats();

                $this->table(
                    ['Type', 'Count'],
                    [
                        ['Expired Campaigns', (string) $stats['expired_campaigns']],
                        ['Expired Contacts', (string) $stats['expired_contacts']],
                        ['Old Artifacts (7+ days)', (string) $stats['old_artifacts']],
                    ]
                );

                return 0;

            } catch (\Exception $e) {
                $this->error('Cleanup failed');
                $this->error($e->getMessage());
                return 1;
            }
        }

        try {
            // Normal or artifacts-only mode
            if (!$artifactsOnly) {
                $this->info('Cleaning up test data...');
                $result = $cleanup->cleanupTestData();

                $this->line("  Deleted {$result['campaigns_deleted']} campaigns");
                $this->line("  Deleted {$result['contacts_deleted']} contacts");
            }

            $this->info('Cleaning up artifacts...');
            $artifactsDeleted = $cleanup->cleanupArtifacts(7);
            $this->line("  Deleted {$artifactsDeleted} artifact directories");

            $this->newLine();
            $this->info('Cleanup complete!');

            return 0;

        } catch (\Exception $e) {
            $this->error('Cleanup failed');
            $this->error($e->getMessage());
            return 1;
        }
    }
}
