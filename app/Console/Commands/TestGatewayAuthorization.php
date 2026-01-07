<?php

namespace App\Console\Commands;

use App\Traits\ValidatesGatewayAuthorization;
use Illuminate\Console\Command;

class TestGatewayAuthorization extends Command
{
    use ValidatesGatewayAuthorization;

    /**
     * The name and signature of the console command.
     */
    protected $signature = 'test:gateway-auth {customer_id=1} {gateway_id=999}';

    /**
     * The console command description.
     */
    protected $description = 'Test gateway authorization logic for security validation';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $customerId = (int) $this->argument('customer_id');
        $gatewayId = (int) $this->argument('gateway_id');

        $this->info("Testing Gateway Authorization");
        $this->info("============================");
        $this->newLine();

        // Test authorization
        $this->info("Testing customer {$customerId} with gateway {$gatewayId}");
        $isAuthorized = $this->validateGatewayAuthorization($customerId, $gatewayId);
        
        if ($isAuthorized) {
            $this->info("✅ AUTHORIZED: Customer {$customerId} can use gateway {$gatewayId}");
        } else {
            $this->error("❌ DENIED: Customer {$customerId} cannot use gateway {$gatewayId}");
        }

        $this->newLine();

        // Show authorized gateways
        $authorizedGateways = $this->getAuthorizedGatewayIds($customerId);
        $this->info("Authorized gateway IDs for customer {$customerId}: " . implode(', ', $authorizedGateways));

        $this->newLine();
        $this->info("Test completed successfully!");

        return 0;
    }
}