<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SafeguardHelper extends Command
{
    protected $signature = 'safeguard:validate-customer-change {customer_id} {operation} {--confirm}';
    protected $description = 'Validate customer data changes to prevent accidental modifications';

    public function handle()
    {
        $customerId = $this->argument('customer_id');
        $operation = $this->argument('operation');
        $confirm = $this->option('confirm');

        // Get customer details
        $customer = DB::table('customers')->where('id', $customerId)->first();

        if (!$customer) {
            $this->error("Customer ID {$customerId} not found!");
            return 1;
        }

        $this->info("=== CUSTOMER DATA CHANGE VALIDATION ===");
        $this->info("Customer ID: {$customerId}");
        $this->info("Customer Name: {$customer->first_name} {$customer->last_name}");
        $this->info("Customer Email: {$customer->email}");
        $this->info("Operation: {$operation}");
        $this->info("==========================================");

        // Show current data that would be affected
        if (str_contains($operation, 'sender_id')) {
            $senderIds = DB::table('sender_ids')->where('customer_id', $customerId)->get();
            $this->info("Current Sender IDs:");
            foreach ($senderIds as $senderId) {
                $this->info("  - {$senderId->sender_id}");
            }
        }

        if (str_contains($operation, 'phone_number')) {
            $numbers = DB::table('customer_numbers')->where('customer_id', $customerId)->get();
            $this->info("Current Phone Numbers:");
            foreach ($numbers as $number) {
                $this->info("  - {$number->number}");
            }
        }

        if (!$confirm) {
            $this->error("OPERATION BLOCKED: Use --confirm flag only if you are absolutely certain");
            $this->error("This affects real customer data and billing!");
            return 1;
        }

        // Log the operation
        Log::warning("CUSTOMER DATA MODIFICATION AUTHORIZED", [
            'customer_id' => $customerId,
            'customer_email' => $customer->email,
            'operation' => $operation,
            'authorized_by' => 'claude_ai_assistant',
            'timestamp' => now()->toISOString()
        ]);

        $this->info("✅ Operation validated and logged.");
        return 0;
    }
}