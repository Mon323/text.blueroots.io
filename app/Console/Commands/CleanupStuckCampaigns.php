<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CleanupStuckCampaigns extends Command
{
    protected $signature = 'campaigns:cleanup-stuck {--dry-run : Show what would be cleaned up without making changes}';
    protected $description = 'Clean up stuck campaigns and queue items';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        $this->info('🔍 Checking for stuck campaigns and queue items...');

        // Find stuck queue items (running for more than 2 hours)
        $stuckQueues = DB::table('sms_queues')
            ->where('status', 'running')
            ->where('created_at', '<', Carbon::now()->subHours(2))
            ->get();

        // Find campaigns with no pending messages but still marked as running
        $stuckCampaigns = DB::table('campaigns as c')
            ->leftJoin('sms_queues as sq', 'c.id', '=', 'sq.campaign_id')
            ->where('c.status', 'running')
            ->groupBy('c.id')
            ->havingRaw('COUNT(sq.id) = 0 OR SUM(CASE WHEN sq.status = "pending" THEN 1 ELSE 0 END) = 0')
            ->select('c.id', 'c.created_at', 'c.updated_at')
            ->get();

        // Find message logs with empty status
        $emptyMessageLogs = DB::table('message_logs')
            ->where(function($query) {
                $query->whereNull('status')->orWhere('status', '');
            })
            ->where('created_at', '<', Carbon::now()->subHours(2))
            ->count();

        $this->info("Found:");
        $this->info("  📤 {$stuckQueues->count()} stuck queue items");
        $this->info("  📋 {$stuckCampaigns->count()} stuck campaigns");
        $this->info("  📝 {$emptyMessageLogs} message logs with empty status");

        if ($stuckQueues->count() === 0 && $stuckCampaigns->count() === 0 && $emptyMessageLogs === 0) {
            $this->info("✅ No cleanup needed!");
            return 0;
        }

        if ($dryRun) {
            $this->warn("🔍 DRY RUN - No changes made");
            $this->info("Would clean up:");
            foreach ($stuckQueues as $queue) {
                $this->info("  - Queue ID {$queue->id} (stuck since {$queue->created_at})");
            }
            foreach ($stuckCampaigns as $campaign) {
                $this->info("  - Campaign ID {$campaign->id} (stuck since {$campaign->created_at})");
            }
            return 0;
        }

        $cleanedQueues = 0;
        $cleanedCampaigns = 0;
        $cleanedMessageLogs = 0;

        // Clean up stuck queue items
        if ($stuckQueues->count() > 0) {
            $cleanedQueues = DB::table('sms_queues')
                ->where('status', 'running')
                ->where('created_at', '<', Carbon::now()->subHours(2))
                ->update([
                    'status' => 'failed',
                    'updated_at' => Carbon::now()
                ]);
        }

        // Clean up stuck campaigns
        if ($stuckCampaigns->count() > 0) {
            $campaignIds = $stuckCampaigns->pluck('id');
            $cleanedCampaigns = DB::table('campaigns')
                ->whereIn('id', $campaignIds)
                ->update([
                    'status' => 'completed',
                    'updated_at' => Carbon::now()
                ]);
        }

        // Clean up message logs
        if ($emptyMessageLogs > 0) {
            $cleanedMessageLogs = DB::table('message_logs')
                ->where(function($query) {
                    $query->whereNull('status')->orWhere('status', '');
                })
                ->where('created_at', '<', Carbon::now()->subHours(2))
                ->update([
                    'status' => 'failed',
                    'updated_at' => Carbon::now()
                ]);
        }

        $this->info("🧹 Cleanup completed:");
        $this->info("  ✅ {$cleanedQueues} queue items marked as failed");
        $this->info("  ✅ {$cleanedCampaigns} campaigns marked as completed");
        $this->info("  ✅ {$cleanedMessageLogs} message logs updated");

        // Log the cleanup
        Log::info('Stuck campaigns cleanup completed', [
            'cleaned_queues' => $cleanedQueues,
            'cleaned_campaigns' => $cleanedCampaigns,
            'cleaned_message_logs' => $cleanedMessageLogs,
            'executed_at' => Carbon::now()->toISOString()
        ]);

        return 0;
    }
}