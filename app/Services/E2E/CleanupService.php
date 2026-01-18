<?php

namespace App\Services\E2E;

use App\Models\Campaign;
use App\Models\Contact;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * CleanupService - Handles cleanup of expired E2E test data and artifacts.
 *
 * Provides methods for:
 * - Cleaning up expired test campaigns and contacts
 * - Cleaning up old artifact directories
 * - Getting statistics about items eligible for cleanup
 */
class CleanupService
{
    /**
     * Clean up expired test data from the database.
     *
     * Deletes campaigns and contacts that have is_test_data=true
     * and test_expires_at < now.
     *
     * @return array{campaigns_deleted: int, contacts_deleted: int, artifacts_deleted: int}
     * @throws \Exception If cleanup fails
     */
    public function cleanupTestData(): array
    {
        Log::info('[E2E Cleanup] Starting test data cleanup');

        DB::beginTransaction();

        try {
            // Delete expired campaigns
            $campaignsDeleted = $this->deleteExpiredCampaigns();

            // Delete expired contacts
            $contactsDeleted = $this->deleteExpiredContacts();

            DB::commit();

            Log::info('[E2E Cleanup] Test data cleanup complete', [
                'campaigns' => $campaignsDeleted,
                'contacts' => $contactsDeleted,
            ]);

            return [
                'campaigns_deleted' => $campaignsDeleted,
                'contacts_deleted' => $contactsDeleted,
                'artifacts_deleted' => 0,
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('[E2E Cleanup] Cleanup failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete expired test campaigns.
     *
     * @return int Number of campaigns deleted
     */
    private function deleteExpiredCampaigns(): int
    {
        $campaigns = Campaign::where('is_test_data', true)
            ->where('test_expires_at', '<', now())
            ->get();

        $count = 0;

        foreach ($campaigns as $campaign) {
            // Delete associated SMS records (messages table)
            DB::table('messages')
                ->where('campaign_id', $campaign->id)
                ->delete();

            // Delete the campaign
            $campaign->delete();

            $count++;
            Log::debug("[E2E Cleanup] Deleted campaign: {$campaign->id}");
        }

        return $count;
    }

    /**
     * Delete expired test contacts.
     *
     * @return int Number of contacts deleted
     */
    private function deleteExpiredContacts(): int
    {
        return Contact::where('is_test_data', true)
            ->where('test_expires_at', '<', now())
            ->delete();
    }

    /**
     * Clean up old artifact directories.
     *
     * Removes directories in storage/app/tests that are older than the
     * specified number of days and match the UUID format.
     *
     * @param int $daysToKeep Number of days to keep artifacts (default: 7)
     * @return int Number of artifact directories deleted
     */
    public function cleanupArtifacts(int $daysToKeep = 7): int
    {
        Log::info("[E2E Cleanup] Starting artifact cleanup (keeping last {$daysToKeep} days)");

        $testsPath = storage_path('app/tests');

        if (!File::isDirectory($testsPath)) {
            return 0;
        }

        $cutoffTime = now()->subDays($daysToKeep)->timestamp;
        $count = 0;

        $directories = File::directories($testsPath);

        foreach ($directories as $dir) {
            // Skip if directory name is not a UUID (e.g., temp files)
            $dirName = basename($dir);
            if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $dirName)) {
                continue;
            }

            // Check directory age
            $dirTime = File::lastModified($dir);

            if ($dirTime < $cutoffTime) {
                try {
                    File::deleteDirectory($dir);
                    $count++;
                    Log::debug("[E2E Cleanup] Deleted artifact directory: {$dirName}");
                } catch (\Exception $e) {
                    Log::warning("[E2E Cleanup] Failed to delete artifact directory {$dirName}: " . $e->getMessage());
                }
            }
        }

        Log::info('[E2E Cleanup] Artifact cleanup complete', ['deleted' => $count]);

        return $count;
    }

    /**
     * Get statistics about items eligible for cleanup.
     *
     * Returns counts of expired campaigns, contacts, and old artifacts
     * that would be cleaned up if cleanup was run.
     *
     * @return array{expired_campaigns: int, expired_contacts: int, old_artifacts: int}
     */
    public function getCleanupStats(): array
    {
        return [
            'expired_campaigns' => Campaign::where('is_test_data', true)
                ->where('test_expires_at', '<', now())
                ->count(),
            'expired_contacts' => Contact::where('is_test_data', true)
                ->where('test_expires_at', '<', now())
                ->count(),
            'old_artifacts' => $this->countOldArtifacts(7),
        ];
    }

    /**
     * Count old artifact directories.
     *
     * @param int $daysToKeep Number of days to consider as threshold
     * @return int Number of old artifact directories
     */
    private function countOldArtifacts(int $daysToKeep): int
    {
        $testsPath = storage_path('app/tests');

        if (!File::isDirectory($testsPath)) {
            return 0;
        }

        $cutoffTime = now()->subDays($daysToKeep)->timestamp;
        $count = 0;

        $directories = File::directories($testsPath);

        foreach ($directories as $dir) {
            $dirName = basename($dir);
            if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $dirName)) {
                if (File::lastModified($dir) < $cutoffTime) {
                    $count++;
                }
            }
        }

        return $count;
    }
}
