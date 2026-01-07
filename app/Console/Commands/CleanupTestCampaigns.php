<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupTestCampaigns extends Command
{
    protected $signature = 'test:cleanup-campaigns {customer_id?} {--all} {--confirm}';

    protected $description = 'Clean up test campaigns and queue entries created during testing';

    public function handle()
    {
        $customerId = $this->argument('customer_id');
        $all = $this->option('all');
        $confirm = $this->option('confirm');

        $this->info("🧹 TEST CAMPAIGN CLEANUP");
        $this->info("========================");

        // Build query
        $query = Campaign::query();

        if ($customerId && !$all) {
            $query->where('customer_id', $customerId);
            $this->info("👤 Customer ID: {$customerId}");
        } elseif ($all) {
            $this->warn("🌍 Cleaning ALL customers' test campaigns");
        } else {
            $this->error("Please specify customer_id or use --all flag");
            return 1;
        }

        // Find test campaigns
        $testCampaigns = $query->where(function($q) {
            $q->where('status', 'test')
              ->orWhere('status', 'simulation')
              ->orWhere('title', 'like', '%[TEST%')
              ->orWhere('title', 'like', '%Test%')
              ->orWhere('title', 'like', '%Duplicate Test%')
              ->orWhere('title', 'like', '%Lineberger%TEST%');
        })->get();

        if ($testCampaigns->isEmpty()) {
            $this->info("✅ No test campaigns found to clean up");
            return 0;
        }

        $this->info("📊 Found " . $testCampaigns->count() . " test campaigns:");
        foreach ($testCampaigns as $campaign) {
            $this->info("   • ID: {$campaign->id} - {$campaign->title} ({$campaign->status})");
        }

        // Count related queue entries
        $campaignIds = $testCampaigns->pluck('id');
        $queueCount = DB::table('sms_queues')
            ->whereIn('campaign_id', $campaignIds)
            ->orWhere('status', 'simulation')
            ->count();

        if ($queueCount > 0) {
            $this->info("📊 Found " . number_format($queueCount) . " related queue entries");
        }

        $this->newLine();

        // Confirmation
        if (!$confirm) {
            $this->warn("⚠️  This will permanently delete:");
            $this->warn("   • {$testCampaigns->count()} test campaigns");
            if ($queueCount > 0) {
                $this->warn("   • " . number_format($queueCount) . " queue entries");
            }
            $this->newLine();
            $this->warn("Add --confirm flag to proceed with deletion");
            return 0;
        }

        // Perform cleanup
        $this->info("🗑️  Starting cleanup...");

        // Delete queue entries first
        if ($queueCount > 0) {
            $deletedQueues = DB::table('sms_queues')
                ->whereIn('campaign_id', $campaignIds)
                ->orWhere('status', 'simulation')
                ->delete();
            $this->info("✅ Deleted " . number_format($deletedQueues) . " queue entries");
        }

        // Delete campaigns
        $deletedCampaigns = 0;
        foreach ($testCampaigns as $campaign) {
            $campaign->delete();
            $deletedCampaigns++;
        }

        $this->info("✅ Deleted {$deletedCampaigns} test campaigns");

        $this->newLine();
        $this->info("🎉 CLEANUP COMPLETED SUCCESSFULLY!");
        $this->info("✨ Test environment is now clean");

        return 0;
    }
}