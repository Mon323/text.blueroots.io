<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FixPhoneFormats extends Command
{
    protected $signature = 'messages:fix-phone-formats {--customer_id=} {--dry-run} {--all}';
    protected $description = 'Fix malformed phone numbers in message_logs and conversation_threads';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('=== DRY RUN MODE - No changes will be made ===');
        }

        $this->info('Scanning for malformed phone numbers...');

        // Fix message_logs table
        $this->fixMessageLogs($dryRun);

        // Fix conversation_threads table
        $this->fixConversationThreads($dryRun);

        // Fix sms_queues table
        $this->fixSmsQueues($dryRun);

        $this->info("\n✅ Phone format fix complete!");

        if ($dryRun) {
            $this->warn('This was a dry run. Run without --dry-run to apply changes.');
        }

        return 0;
    }

    protected function fixMessageLogs($dryRun)
    {
        $this->info("\n📋 Checking message_logs table...");

        $query = DB::table('message_logs');

        if ($this->option('customer_id')) {
            $query->where('customer_id', $this->option('customer_id'));
        }

        // Find malformed numbers
        $malformed = $query->where(function($q) {
            $q->where('to', 'LIKE', '+11%')
              ->orWhere('to', 'LIKE', '11%')
              ->orWhere('from', 'LIKE', '+11%')
              ->orWhere('from', 'LIKE', '11%');
        })->get();

        if ($malformed->isEmpty()) {
            $this->info('  No malformed numbers found');
            return;
        }

        $this->info('  Found ' . $malformed->count() . ' malformed entries');

        $fixed = 0;
        foreach ($malformed as $record) {
            $newTo = $this->normalizePhoneNumber($record->to);
            $newFrom = $this->normalizePhoneNumber($record->from);

            if ($newTo !== $record->to || $newFrom !== $record->from) {
                $this->line("  Fixing ID {$record->id}: {$record->to} → {$newTo}, {$record->from} → {$newFrom}");

                if (!$dryRun) {
                    DB::table('message_logs')
                        ->where('id', $record->id)
                        ->update([
                            'to' => $newTo,
                            'from' => $newFrom,
                            'updated_at' => now()
                        ]);
                }
                $fixed++;
            }
        }

        $this->info("  Fixed: $fixed entries");
    }

    protected function fixConversationThreads($dryRun)
    {
        $this->info("\n💬 Checking conversation_threads table...");

        $query = DB::table('conversation_threads');

        if ($this->option('customer_id')) {
            $query->where('customer_id', $this->option('customer_id'));
        }

        // Find malformed numbers
        $malformed = $query->where('phone_number', 'LIKE', '+11%')
                          ->orWhere('phone_number', 'LIKE', '11%')
                          ->get();

        if ($malformed->isEmpty()) {
            $this->info('  No malformed numbers found');
            return;
        }

        $this->info('  Found ' . $malformed->count() . ' malformed entries');

        $fixed = 0;
        foreach ($malformed as $record) {
            $newNumber = $this->normalizePhoneNumber($record->phone_number);

            if ($newNumber !== $record->phone_number) {
                $this->line("  Fixing ID {$record->id}: {$record->phone_number} → {$newNumber}");

                if (!$dryRun) {
                    DB::table('conversation_threads')
                        ->where('id', $record->id)
                        ->update([
                            'phone_number' => $newNumber,
                            'updated_at' => now()
                        ]);
                }
                $fixed++;
            }
        }

        $this->info("  Fixed: $fixed entries");
    }

    protected function fixSmsQueues($dryRun)
    {
        $this->info("\n📤 Checking sms_queues table...");

        $query = DB::table('sms_queues');

        if ($this->option('customer_id')) {
            $query->where('customer_id', $this->option('customer_id'));
        }

        // Find malformed numbers
        $malformed = $query->where(function($q) {
            $q->where('to', 'LIKE', '+11%')
              ->orWhere('to', 'LIKE', '11%')
              ->orWhere('from', 'LIKE', '+11%')
              ->orWhere('from', 'LIKE', '11%');
        })->get();

        if ($malformed->isEmpty()) {
            $this->info('  No malformed numbers found');
            return;
        }

        $this->info('  Found ' . $malformed->count() . ' malformed entries');

        $fixed = 0;
        foreach ($malformed as $record) {
            $newTo = $this->normalizePhoneNumber($record->to);
            $newFrom = $this->normalizePhoneNumber($record->from);

            if ($newTo !== $record->to || $newFrom !== $record->from) {
                $this->line("  Fixing ID {$record->id}: {$record->to} → {$newTo}");

                if (!$dryRun) {
                    DB::table('sms_queues')
                        ->where('id', $record->id)
                        ->update([
                            'to' => $newTo,
                            'from' => $newFrom,
                            'updated_at' => now()
                        ]);
                }
                $fixed++;
            }
        }

        $this->info("  Fixed: $fixed entries");
    }

    /**
     * Normalize phone number to correct format
     */
    protected function normalizePhoneNumber($number)
    {
        if (empty($number)) {
            return $number;
        }

        // Remove all non-numeric characters except leading +
        $hasPlus = str_starts_with($number, '+');
        $cleaned = preg_replace('/[^0-9]/', '', $number);

        // Fix double country code: +118176662444 or 118176662444 → 18176662444
        if (str_starts_with($cleaned, '11') && strlen($cleaned) >= 12) {
            $cleaned = substr($cleaned, 1); // Remove first '1'
        }

        // Ensure it starts with country code (1 for US)
        if (strlen($cleaned) == 10) {
            $cleaned = '1' . $cleaned;
        }

        // Return with or without + based on original format
        return $hasPlus ? '+' . $cleaned : $cleaned;
    }
}
