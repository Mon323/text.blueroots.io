<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackfillMessageLogs extends Command
{
    protected $signature = 'messages:backfill-logs {--campaign_id=} {--customer_id=} {--all}';
    protected $description = 'Backfill message_logs table from delivered sms_queues entries for chat compatibility';

    public function handle()
    {
        $this->info('Starting message_logs backfill...');

        // Build query for sms_queues
        $query = DB::table('sms_queues')
            ->whereIn('status', ['delivered', 'sent'])
            ->whereNotNull('campaign_id');

        // Apply filters
        if ($this->option('campaign_id')) {
            $query->where('campaign_id', $this->option('campaign_id'));
            $this->info('Filtering by campaign_id: ' . $this->option('campaign_id'));
        }

        if ($this->option('customer_id')) {
            $query->where('customer_id', $this->option('customer_id'));
            $this->info('Filtering by customer_id: ' . $this->option('customer_id'));
        }

        // Get all matching queue messages
        $queueMessages = $query->get();

        if ($queueMessages->isEmpty()) {
            $this->warn('No matching messages found in sms_queues');
            return 0;
        }

        $this->info('Found ' . $queueMessages->count() . ' messages to backfill');

        $created = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($queueMessages as $queue) {
            try {
                // Check if message_log already exists
                $exists = DB::table('message_logs')
                    ->where('queue_id', $queue->id)
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                // Create message_log entry
                DB::table('message_logs')->insert([
                    'customer_id' => $queue->customer_id,
                    'queue_id' => $queue->id,
                    'campaign_id' => $queue->campaign_id,
                    'message_id' => $queue->id,
                    'infobip_message_id' => $queue->infobip_message_id,
                    'body' => $queue->body,
                    'from' => $queue->from,
                    'to' => $queue->to,
                    'type' => 'sent',
                    'status' => $queue->status,
                    'message_files' => $queue->message_files,
                    'created_at' => $queue->created_at,
                    'updated_at' => $queue->updated_at
                ]);

                $created++;

            } catch (\Exception $e) {
                $errors++;
                Log::error('BackfillMessageLogs - Failed to create entry', [
                    'queue_id' => $queue->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("\n=== Backfill Complete ===");
        $this->info("Created: $created");
        $this->info("Skipped (already exists): $skipped");
        if ($errors > 0) {
            $this->error("Errors: $errors");
        }

        return 0;
    }
}
