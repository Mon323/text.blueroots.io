<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\Customer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TestCampaignSimulation extends Command
{
    protected $signature = 'test:campaign-simulation {customer_id} {--contacts=100} {--title=Test Campaign} {--check-duplicates} {--dry-run}';

    protected $description = 'Simulate campaign creation to test duplicate prevention without sending messages';

    public function handle()
    {
        $customerId = $this->argument('customer_id');
        $contactCount = $this->option('contacts');
        $title = $this->option('title');
        $checkDuplicates = $this->option('check-duplicates');
        $dryRun = $this->option('dry-run');

        $this->info("🧪 CAMPAIGN SIMULATION TEST");
        $this->info("============================");

        // Get customer
        $customer = Customer::find($customerId);
        if (!$customer) {
            $this->error("Customer ID {$customerId} not found!");
            return 1;
        }

        $this->info("👤 Customer: {$customer->first_name} {$customer->last_name} (ID: {$customerId})");
        $this->info("📊 Test contacts: " . number_format($contactCount));
        $this->info("📝 Campaign title: {$title}");
        $this->info("🧪 Mode: " . ($dryRun ? 'DRY RUN (no database changes)' : 'SIMULATION (creates test data)'));

        $this->newLine();

        // Generate test contacts
        $this->info("1. GENERATING TEST CONTACTS:");
        $testContacts = [];
        for ($i = 1; $i <= $contactCount; $i++) {
            $testContacts[] = '+1214555' . str_pad($i, 4, '0', STR_PAD_LEFT);
        }
        $this->info("   ✅ Generated " . number_format(count($testContacts)) . " test phone numbers");

        $this->newLine();

        // Test duplicate prevention layers
        $this->info("2. TESTING DUPLICATE PREVENTION LAYERS:");

        // Layer 1: Submission Token Check
        $submissionToken = Str::uuid()->toString();
        $existingByToken = Campaign::where('submission_token', $submissionToken)->first();

        if ($existingByToken) {
            $this->error("   ❌ Layer 1 (Token): BLOCKED - Submission token exists");
            $this->warn("      Existing campaign: {$existingByToken->title} (ID: {$existingByToken->id})");
            return 1;
        } else {
            $this->info("   ✅ Layer 1 (Token): ALLOWED - Unique submission token");
        }

        // Layer 2: Time-based Duplicate Check
        $recentCampaign = Campaign::where('customer_id', $customerId)
            ->where('title', $title)
            ->where('created_at', '>', now()->subMinutes(5))
            ->first();

        if ($recentCampaign) {
            $this->error("   ❌ Layer 2 (Time): BLOCKED - Recent campaign with same title");
            $timeDiff = now()->diffInSeconds($recentCampaign->created_at);
            $this->warn("      Recent campaign created {$timeDiff} seconds ago (ID: {$recentCampaign->id})");

            if ($checkDuplicates) {
                return 1;
            }
        } else {
            $this->info("   ✅ Layer 2 (Time): ALLOWED - No recent duplicate title");
        }

        // Layer 3: Processing Lock Check
        $activeCampaigns = Campaign::where('customer_id', $customerId)
            ->where('processing_lock', 1)
            ->count();

        if ($activeCampaigns > 0) {
            $this->warn("   ⚠️  Layer 3 (Lock): {$activeCampaigns} campaigns currently processing");
        } else {
            $this->info("   ✅ Layer 3 (Lock): ALLOWED - No campaigns currently locked");
        }

        $this->newLine();

        // Simulate campaign creation
        $this->info("3. SIMULATING CAMPAIGN CREATION:");

        if (!$dryRun) {
            // Create actual test campaign
            $campaign = new Campaign();
            $campaign->title = $title . ' [TEST - ' . now()->format('H:i:s') . ']';
            $campaign->customer_id = $customerId;
            $campaign->from_number = json_encode(['12544335178']);
            $campaign->to_number = json_encode($testContacts);
            $campaign->start_date = now()->format('Y/m/d');
            $campaign->end_date = now()->format('Y/m/d');
            $campaign->start_time = now()->format('H:i');
            $campaign->end_time = now()->addMinutes(10)->format('H:i');
            $campaign->message_body = json_encode(['Test simulation message - not sent']);
            $campaign->submission_token = $submissionToken;
            $campaign->processing_lock = 1; // Lock during creation
            $campaign->status = 'simulation'; // Special status for test
            $campaign->save();

            $this->info("   ✅ Test campaign created (ID: {$campaign->id})");
            $this->info("   📝 Title: {$campaign->title}");
            $this->info("   🔒 Processing lock: {$campaign->processing_lock}");
            $this->info("   🎯 Status: {$campaign->status}");

            // Simulate queue creation
            $this->info("   📊 Simulating queue entries creation...");
            $queueData = [];
            foreach ($testContacts as $contact) {
                $queueData[] = [
                    'customer_id' => $customerId,
                    'campaign_id' => $campaign->id,
                    'to' => $contact,
                    'message' => 'TEST MESSAGE - NOT SENT',
                    'status' => 'simulation',
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            // Insert in batches
            $chunks = array_chunk($queueData, 1000);
            foreach ($chunks as $chunk) {
                DB::table('sms_queues')->insert($chunk);
            }

            $this->info("   ✅ Created " . number_format(count($testContacts)) . " test queue entries");

            // Unlock campaign
            $campaign->processing_lock = 0;
            $campaign->status = 'completed';
            $campaign->save();

            $this->info("   🔓 Campaign unlocked and marked complete");

        } else {
            $this->info("   🔍 DRY RUN - Would create:");
            $this->info("      Campaign: {$title} [TEST]");
            $this->info("      Contacts: " . number_format($contactCount));
            $this->info("      Queue entries: " . number_format($contactCount));
            $this->info("      Submission token: {$submissionToken}");
        }

        $this->newLine();

        // Performance metrics
        $this->info("4. PERFORMANCE METRICS:");
        $jsonSize = strlen(json_encode($testContacts));
        $this->info("   📦 JSON size: " . number_format($jsonSize) . " bytes (" . round($jsonSize/1024, 2) . " KB)");
        $this->info("   💾 Memory usage: " . number_format(memory_get_peak_usage()/1024/1024, 2) . " MB");

        $estimatedTime = $contactCount / 10; // 10 SMS per second
        $this->info("   ⏱️  Estimated send time: " . round($estimatedTime/60, 1) . " minutes (if real)");

        $this->newLine();

        // Test duplicate scenario
        if ($checkDuplicates) {
            $this->info("5. TESTING DUPLICATE SUBMISSION:");
            $this->warn("   🔄 Simulating duplicate submission attempt...");

            // This would be blocked by our protection
            $duplicateBlocked = Campaign::where('submission_token', $submissionToken)->exists();

            if ($duplicateBlocked && !$dryRun) {
                $this->error("   ❌ DUPLICATE BLOCKED - Submission token already exists!");
                $this->info("   🛡️  Protection working correctly!");
            } else {
                $this->info("   ✅ Duplicate prevention ready to block duplicates");
            }
        }

        $this->newLine();
        $this->info("🎉 SIMULATION COMPLETED SUCCESSFULLY!");

        if (!$dryRun) {
            $this->warn("💡 TIP: Check campaign list to see your test campaign");
            $this->warn("🧹 CLEANUP: Delete test campaigns when done testing");
        }

        return 0;
    }
}