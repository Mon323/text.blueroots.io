<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Customer;
use App\Models\Wallet;
use App\Models\CustomerSettings;
use App\Models\Label;
use App\Models\Plan;
use Carbon\Carbon;

class CreateCustomerComplete extends Command
{
    protected $signature = 'nexus:create-customer 
                            {first_name : First name of the customer}
                            {last_name : Last name of the customer}  
                            {email : Email address of the customer}
                            {sender_number : Phone number to assign as sender ID}
                            {--password=password123 : Customer password (default: password123)}
                            {--credits=100 : Initial wallet credits (default: 100)}';
                            
    protected $description = 'Create a complete customer setup with wallet, plan, and sender ID (like Sam)';

    public function handle()
    {
        $firstName = $this->argument('first_name');
        $lastName = $this->argument('last_name');
        $email = $this->argument('email');
        $senderNumber = $this->argument('sender_number');
        $password = $this->option('password');
        $credits = $this->option('credits');

        $this->info("Creating complete customer setup...");
        
        try {
            DB::beginTransaction();
            
            // Check if email already exists
            if (DB::table('customers')->where('email', $email)->exists()) {
                $this->error("Customer with email {$email} already exists!");
                return Command::FAILURE;
            }
            
            // 1. Create customer (like Sam)
            $customerId = DB::table('customers')->insertGetId([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'password' => Hash::make($password),
                'status' => 'active',
                'type' => 'normal',
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->info("✅ Customer created: {$firstName} {$lastName} (ID: {$customerId})");
            
            // 2. Create wallet with credits (like Sam)
            DB::table('wallets')->insert([
                'customer_id' => $customerId,
                'credit' => $credits,
                'status' => 'approved',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->info("✅ Wallet created with {$credits} credits");
            
            // 3. Create customer settings (like Sam)
            DB::table('customer_settings')->insert([
                [
                    'customer_id' => $customerId,
                    'name' => 'email_notification',
                    'value' => 'true',
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'customer_id' => $customerId,
                    'name' => 'payment_gateway',
                    'value' => '["paypal"]',
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            ]);
            
            // 4. Create default label (like Sam)
            DB::table('labels')->insert([
                'title' => 'new',
                'customer_id' => $customerId,
                'color' => 'red',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->info("✅ Customer settings and labels created");
            
            // 5. Assign plan (like Sam)
            $plan = DB::table('plans')->first();
            if ($plan) {
                $expireDate = now()->addMonth();
                
                DB::table('customer_plans')->insert([
                    'customer_id' => $customerId,
                    'plan_id' => $plan->id,
                    'is_current' => 'yes',
                    'price' => $plan->price,
                    'expire_date' => $expireDate,
                    'sms_sending_limit' => $plan->sms_sending_limit,
                    'max_contact' => $plan->max_contact,
                    'contact_group_limit' => $plan->contact_group_limit,
                    'sms_unit_price' => $plan->sms_unit_price,
                    'free_sms_credit' => $plan->free_sms_credit,
                    'coverage_ids' => $plan->coverage_ids,
                    'api_availability' => $plan->api_availability,
                    'sender_id_verification' => $plan->sender_id_verification,
                    'unlimited_sms_send' => $plan->unlimited_sms_send,
                    'unlimited_contact' => $plan->unlimited_contact,
                    'unlimited_contact_group' => $plan->unlimited_contact_group,
                    'dlt' => $plan->dlt,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                
                $this->info("✅ Plan assigned (Plan ID: {$plan->id})");
            }
            
            // 6. Create sender ID (like Sam's working setup)
            DB::table('sender_ids')->insert([
                'customer_id' => $customerId,
                'sender_id' => $senderNumber,
                'dynamic_gateway_id' => 1, // Use same InfoBip gateway as Sam
                'status' => 'approved',
                'expire_date' => now()->addYear(),
                'is_paid' => 'yes',
                'is_dlt' => 'no',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->info("✅ Sender ID assigned: {$senderNumber}");
            
            DB::commit();
            
            $this->info("");
            $this->info("🎉 Customer setup completed successfully!");
            $this->info("📧 Email: {$email}");
            $this->info("🔑 Password: {$password}");
            $this->info("📱 Sender Number: {$senderNumber}");
            $this->info("💰 Credits: {$credits}");
            $this->info("");
            $this->info("Customer can now log in and create SMS campaigns just like Sam!");
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Failed to create customer: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}