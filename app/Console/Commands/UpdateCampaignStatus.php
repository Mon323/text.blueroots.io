<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Campaign;

class UpdateCampaignStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'campaigns:update-status {--fix-queues : Fix queue statuses based on message logs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update campaign statuses based on queue completion and fix queue statuses';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting campaign status update...');
        
        if ($this->option('fix-queues')) {
            $this->fixQueueStatuses();
        }
        
        $this->updateCampaignStatuses();
        
        return Command::SUCCESS;
    }
    
    /**
     * Fix queue statuses based on message logs
     */
    private function fixQueueStatuses()
    {
        $this->info('Fixing queue statuses based on message logs...');
        
        // Update queue items that have successful message logs but empty/null status
        $updated = DB::table('sms_queues as sq')
            ->join('message_logs as ml', 'sq.id', '=', 'ml.queue_id')
            ->whereNull('sq.status')
            ->orWhere('sq.status', '')
            ->where('ml.status', 'succeed')
            ->update(['sq.status' => 'running']); // Use 'running' since 'completed' is not in ENUM
        
        $this->info("Fixed {$updated} queue items with successful message logs");
        
        // Update queue items that have failed message logs
        $failedUpdated = DB::table('sms_queues as sq')
            ->join('message_logs as ml', 'sq.id', '=', 'ml.queue_id')
            ->whereNull('sq.status')
            ->orWhere('sq.status', '')
            ->where('ml.status', 'failed')
            ->update(['sq.status' => 'failed']);
            
        $this->info("Fixed {$failedUpdated} queue items with failed message logs");
    }
    
    /**
     * Update campaign statuses based on queue completion
     */
    private function updateCampaignStatuses()
    {
        $this->info('Updating campaign statuses...');

        // Check both running and failed campaigns (to fix incorrectly marked failed ones)
        $campaignsToCheck = Campaign::whereIn('status', ['running', 'failed'])->get();
        $updatedCount = 0;

        foreach ($campaignsToCheck as $campaign) {
            // Count messages by status - including delivered, sent as successful
            $messageStats = DB::table('sms_queues')
                ->where('campaign_id', $campaign->id)
                ->selectRaw('
                    COUNT(*) as total,
                    SUM(CASE WHEN status IN ("delivered", "sent") THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed,
                    SUM(CASE WHEN status IN ("pending", "running") OR status IS NULL OR status = "" THEN 1 ELSE 0 END) as pending
                ')
                ->first();

            $successRate = $messageStats->total > 0 ? ($messageStats->successful / $messageStats->total) * 100 : 0;

            $this->line("Campaign {$campaign->id}: {$messageStats->total} total, {$messageStats->successful} successful, {$messageStats->failed} failed, {$messageStats->pending} pending (Success: " . round($successRate, 1) . "%)");

            $newStatus = null;

            // Determine proper status
            if ($messageStats->total == 0) {
                $this->line("  → No messages found, keeping current status");
                continue;
            } elseif ($messageStats->pending > 0) {
                // Still has pending messages
                $newStatus = 'running';
                $reason = "has pending messages";
            } elseif ($messageStats->successful == 0) {
                // No successful messages at all
                $newStatus = 'failed';
                $reason = "no successful messages";
            } else {
                // Has some successful messages - mark as completed regardless of failure count
                $newStatus = 'completed';
                $reason = $successRate >= 50 ? "majority successful" : "partial success";
            }

            // Update if status needs to change
            if ($campaign->status !== $newStatus) {
                $campaign->update(['status' => $newStatus]);
                $this->info("  → Updated from {$campaign->status} to " . strtoupper($newStatus) . " ({$reason})");
                $updatedCount++;
            } else {
                $this->line("  → Status already correct: " . strtoupper($campaign->status));
            }
        }

        $this->info("Updated {$updatedCount} campaigns");
    }
}