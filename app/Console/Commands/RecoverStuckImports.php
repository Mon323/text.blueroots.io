<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\SendSms;
use App\Services\CustomerQueueRouter;

class RecoverStuckImports extends Command
{
    protected $signature = 'nexus:recover-imports {--timeout=300 : Import timeout in seconds}';
    protected $description = 'Recover stuck Excel imports and process pending SMS';

    public function handle()
    {
        $timeout = $this->option('timeout');
        $cutoffTime = now()->subSeconds($timeout);
        
        $this->info("Recovering imports stuck longer than {$timeout} seconds...");
        
        // Find groups stuck in 'running' status
        $stuckGroups = DB::table('groups')
            ->where('import_status', 'running')
            ->where('updated_at', '<', $cutoffTime)
            ->get();
            
        // Also find campaigns stuck in 'importing' status
        $stuckCampaigns = DB::table('campaigns')
            ->where('status', 'importing')
            ->where('updated_at', '<', $cutoffTime)
            ->get();
            
        $recovered = 0;
        
        foreach ($stuckGroups as $group) {
            $this->info("Recovering stuck group ID: {$group->id}");
            
            try {
                // Mark as completed
                DB::table('groups')->where('id', $group->id)->update([
                    'import_status' => 'completed',
                    'updated_at' => now()
                ]);
                
                // Find related campaign and process pending SMS
                $campaign = DB::table('campaigns')->where('id', $group->id)->first();
                if ($campaign) {
                    $this->processPendingSmsForCampaign($campaign->id);
                }
                
                $recovered++;
                
            } catch (\Exception $e) {
                $this->error("Failed to recover group {$group->id}: " . $e->getMessage());
                Log::error('Import recovery failed', ['group_id' => $group->id, 'error' => $e->getMessage()]);
            }
        }
        
        // Process stuck campaigns
        foreach ($stuckCampaigns as $campaign) {
            $this->info("Recovering stuck campaign ID: {$campaign->id}");
            
            try {
                // Mark campaign as running and process
                DB::table('campaigns')->where('id', $campaign->id)->update([
                    'status' => 'running',
                    'updated_at' => now()
                ]);
                
                $this->processPendingSmsForCampaign($campaign->id);
                $recovered++;
                
            } catch (\Exception $e) {
                $this->error("Failed to recover campaign {$campaign->id}: " . $e->getMessage());
            }
        }
        
        $this->info("Recovered {$recovered} stuck imports");
        
        // Also process any orphaned pending SMS
        $this->processOrphanedPendingSms();
        
        return Command::SUCCESS;
    }
    
    private function processPendingSmsForCampaign($campaignId)
    {
        $pendingSms = DB::table('sms_queues')
            ->where('campaign_id', $campaignId)
            ->where('status', 'pending')
            ->get();

        foreach ($pendingSms as $sms) {
            DB::table('sms_queues')->where('id', $sms->id)->update(['status' => 'processing']);
            $queueType = CustomerQueueRouter::inferQueueType($sms->message_files ?? null);
            CustomerQueueRouter::registerQueue($sms->customer_id, $queueType);
            SendSms::dispatch((object)$sms, 'sent')
                ->onQueue(CustomerQueueRouter::getQueue($sms->customer_id, $queueType));
        }

        $this->info("Processed {$pendingSms->count()} pending SMS for campaign {$campaignId}");
    }

    private function processOrphanedPendingSms()
    {
        // FIXED: Exclude campaign messages - campaigns are processed by BatchSendSms/CampaignCreateChunk
        // FIXED: Changed 'queued' to 'processing' (queued is not a valid ENUM value)
        $orphanedSms = DB::table('sms_queues')
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subMinutes(5))
            ->whereNull('campaign_id')  // Don't process campaign messages!
            ->get();

        foreach ($orphanedSms as $sms) {
            DB::table('sms_queues')->where('id', $sms->id)->update(['status' => 'processing']);
            $queueType = CustomerQueueRouter::inferQueueType($sms->message_files ?? null);
            CustomerQueueRouter::registerQueue($sms->customer_id, $queueType);
            SendSms::dispatch((object)$sms, 'sent')
                ->onQueue(CustomerQueueRouter::getQueue($sms->customer_id, $queueType));
        }

        if ($orphanedSms->count() > 0) {
            $this->info("Processed {$orphanedSms->count()} orphaned pending SMS");
        }
    }
}
