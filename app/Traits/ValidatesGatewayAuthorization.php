<?php

namespace App\Traits;

use App\Models\SenderId;
use App\Models\SmsQueue;
use App\Models\DynamicGateway;
use Illuminate\Support\Facades\Log;

trait ValidatesGatewayAuthorization
{
    /**
     * Validate that a customer is authorized to use the specified dynamic gateway
     * 
     * @param int $customerId
     * @param int $gatewayId
     * @return bool
     */
    public function validateGatewayAuthorization(int $customerId, int $gatewayId): bool
    {
        try {
            // Check if customer has an approved sender ID that uses this gateway
            $hasAuthorizedSenderId = SenderId::where('customer_id', $customerId)
                ->where('dynamic_gateway_id', $gatewayId)
                ->where('status', 'approved')
                ->exists();

            if ($hasAuthorizedSenderId) {
                Log::debug('Gateway authorization granted via approved sender ID', [
                    'customer_id' => $customerId,
                    'gateway_id' => $gatewayId
                ]);
                return true;
            }

            // Fallback: Check if customer has previously used this gateway successfully
            // (for backwards compatibility with existing campaigns)
            $hasHistoricalUsage = SmsQueue::where('customer_id', $customerId)
                ->where('dynamic_gateway_id', $gatewayId)
                ->where('status', 'sent')
                ->exists();

            if ($hasHistoricalUsage) {
                Log::info('Gateway authorization granted via historical usage', [
                    'customer_id' => $customerId,
                    'gateway_id' => $gatewayId
                ]);
                return true;
            }

            // Check if it's a global gateway (admin assigned to all customers)
            $gateway = DynamicGateway::find($gatewayId);
            if ($gateway && $gateway->global_prefix) {
                Log::info('Gateway authorization granted via global prefix', [
                    'customer_id' => $customerId,
                    'gateway_id' => $gatewayId,
                    'gateway_name' => $gateway->name
                ]);
                return true;
            }

            // Log unauthorized access attempt
            Log::warning('Gateway authorization denied', [
                'customer_id' => $customerId,
                'gateway_id' => $gatewayId,
                'gateway_name' => $gateway->name ?? 'unknown',
                'checks' => [
                    'has_approved_sender_id' => false,
                    'has_historical_usage' => false,
                    'is_global_gateway' => $gateway ? $gateway->global_prefix : false
                ]
            ]);

            return false;

        } catch (\Exception $e) {
            Log::error('Gateway authorization check failed', [
                'customer_id' => $customerId,
                'gateway_id' => $gatewayId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Get all gateway IDs that a customer is authorized to use
     * 
     * @param int $customerId
     * @return array
     */
    public function getAuthorizedGatewayIds(int $customerId): array
    {
        try {
            $authorizedGateways = [];

            // Get gateways from approved sender IDs
            $senderGateways = SenderId::where('customer_id', $customerId)
                ->where('status', 'approved')
                ->whereNotNull('dynamic_gateway_id')
                ->pluck('dynamic_gateway_id')
                ->unique()
                ->toArray();

            $authorizedGateways = array_merge($authorizedGateways, $senderGateways);

            // Get global gateways
            $globalGateways = DynamicGateway::where('global_prefix', true)
                ->where('status', 'active')
                ->pluck('id')
                ->toArray();

            $authorizedGateways = array_merge($authorizedGateways, $globalGateways);

            return array_unique($authorizedGateways);

        } catch (\Exception $e) {
            Log::error('Failed to get authorized gateway IDs', [
                'customer_id' => $customerId,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * Validate gateway authorization and throw exception if unauthorized
     * 
     * @param int $customerId
     * @param int $gatewayId
     * @throws \Exception
     */
    public function validateGatewayAuthorizationOrFail(int $customerId, int $gatewayId): void
    {
        if (!$this->validateGatewayAuthorization($customerId, $gatewayId)) {
            throw new \Exception("Unauthorized: Customer {$customerId} is not authorized to use gateway {$gatewayId}");
        }
    }
}