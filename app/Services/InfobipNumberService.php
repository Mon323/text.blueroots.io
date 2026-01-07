<?php

namespace App\Services;

use App\Models\InfobipNumber;
use App\Models\Customer;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class InfobipNumberService
{
    private $apiKey;
    private $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.infobip.api_key');
        $this->baseUrl = config('services.infobip.base_url', 'https://yp1yep.api.infobip.com');
    }

    /**
     * Get available phone numbers for purchase from Infobip
     */
    public function getAvailableNumbers(
        string $country,
        string $type = 'mobile',
        array $capabilities = ['SMS', 'MMS'],
        int $limit = 50
    ): array {
        try {
            $cacheKey = "infobip_numbers_{$country}_{$type}_" . md5(implode(',', $capabilities));
            
            return Cache::remember($cacheKey, 900, function () use ($country, $type, $capabilities, $limit) {
                $response = Http::withHeaders([
                    'Authorization' => 'App ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->get($this->baseUrl . '/numbers/1/numbers/available', [
                    'country' => strtoupper($country),
                    'type' => strtoupper($type),
                    'capabilities' => implode(',', array_map('strtoupper', $capabilities)),
                    'limit' => $limit,
                ]);

                if (!$response->successful()) {
                    Log::error('Infobip available numbers API error', [
                        'status' => $response->status(),
                        'response' => $response->body(),
                        'country' => $country,
                        'type' => $type,
                    ]);
                    throw new Exception('Failed to fetch available numbers: ' . $response->body());
                }

                $data = $response->json();
                
                return [
                    'numbers' => $data['results'] ?? [],
                    'total' => count($data['results'] ?? []),
                    'country' => strtoupper($country),
                    'type' => $type,
                    'capabilities' => $capabilities,
                ];
            });
        } catch (Exception $e) {
            Log::error('InfobipNumberService::getAvailableNumbers failed', [
                'error' => $e->getMessage(),
                'country' => $country,
                'type' => $type,
            ]);
            throw $e;
        }
    }

    /**
     * Purchase a phone number from Infobip
     */
    public function purchaseNumber(string $numberId, int $customerId, array $configuration = []): InfobipNumber
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'App ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post($this->baseUrl . '/numbers/1/numbers', [
                'numberId' => $numberId,
                'configuration' => $configuration,
            ]);

            if (!$response->successful()) {
                Log::error('Infobip purchase number API error', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'numberId' => $numberId,
                    'customerId' => $customerId,
                ]);
                throw new Exception('Failed to purchase number: ' . $response->body());
            }

            $data = $response->json();

            // Create local record
            $infobipNumber = InfobipNumber::create([
                'customer_id' => $customerId,
                'infobip_number_id' => $data['numberId'] ?? $numberId,
                'phone_number' => $data['phoneNumber'] ?? '',
                'country_code' => $data['countryCode'] ?? '',
                'number_type' => strtolower($data['type'] ?? 'mobile'),
                'capabilities' => $data['capabilities'] ?? [],
                'monthly_cost' => $data['monthlyRentalPrice']['amount'] ?? 0,
                'setup_cost' => $data['setupPrice']['amount'] ?? 0,
                'currency' => $data['monthlyRentalPrice']['currency'] ?? 'EUR',
                'purchase_date' => now(),
                'status' => 'active',
                'configuration' => $configuration,
                'last_sync_at' => now(),
            ]);

            Log::info('Number purchased successfully', [
                'numberId' => $numberId,
                'customerId' => $customerId,
                'phoneNumber' => $infobipNumber->phone_number,
            ]);

            return $infobipNumber;
        } catch (Exception $e) {
            Log::error('InfobipNumberService::purchaseNumber failed', [
                'error' => $e->getMessage(),
                'numberId' => $numberId,
                'customerId' => $customerId,
            ]);
            throw $e;
        }
    }

    /**
     * Configure inbound webhook URL for a phone number
     */
    public function configureInbound(string $numberId, string $webhookUrl, array $additionalConfig = []): bool
    {
        try {
            $config = array_merge([
                'smsForwardUrl' => $webhookUrl . '/sms/inbound',
                'mmsForwardUrl' => $webhookUrl . '/mms/inbound',
                'voiceForwardUrl' => $webhookUrl . '/voice/inbound',
            ], $additionalConfig);

            $response = Http::withHeaders([
                'Authorization' => 'App ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->put($this->baseUrl . "/numbers/1/numbers/{$numberId}/config", $config);

            if (!$response->successful()) {
                Log::error('Infobip configure number API error', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'numberId' => $numberId,
                    'webhookUrl' => $webhookUrl,
                ]);
                throw new Exception('Failed to configure number: ' . $response->body());
            }

            // Update local record
            InfobipNumber::where('infobip_number_id', $numberId)
                ->update([
                    'inbound_webhook_url' => $webhookUrl,
                    'configuration' => $config,
                    'last_sync_at' => now(),
                ]);

            Log::info('Number configuration updated', [
                'numberId' => $numberId,
                'webhookUrl' => $webhookUrl,
            ]);

            return true;
        } catch (Exception $e) {
            Log::error('InfobipNumberService::configureInbound failed', [
                'error' => $e->getMessage(),
                'numberId' => $numberId,
                'webhookUrl' => $webhookUrl,
            ]);
            return false;
        }
    }

    /**
     * Get all owned numbers for a customer
     */
    public function getOwnedNumbers(int $customerId, bool $syncWithApi = false): array
    {
        try {
            $localNumbers = InfobipNumber::forCustomer($customerId)
                ->active()
                ->get();

            if ($syncWithApi) {
                $this->syncOwnedNumbers($customerId);
                // Refetch after sync
                $localNumbers = InfobipNumber::forCustomer($customerId)
                    ->active()
                    ->get();
            }

            return [
                'numbers' => $localNumbers->toArray(),
                'total' => $localNumbers->count(),
                'last_sync' => $localNumbers->max('last_sync_at'),
            ];
        } catch (Exception $e) {
            Log::error('InfobipNumberService::getOwnedNumbers failed', [
                'error' => $e->getMessage(),
                'customerId' => $customerId,
            ]);
            throw $e;
        }
    }

    /**
     * Sync owned numbers with Infobip API
     */
    private function syncOwnedNumbers(int $customerId): void
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'App ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/numbers/1/numbers');

            if (!$response->successful()) {
                throw new Exception('Failed to sync numbers: ' . $response->body());
            }

            $data = $response->json();
            $apiNumbers = $data['results'] ?? [];

            $localNumbers = InfobipNumber::forCustomer($customerId)->get();

            foreach ($apiNumbers as $apiNumber) {
                $local = $localNumbers->where('infobip_number_id', $apiNumber['numberId'])->first();
                
                if ($local) {
                    // Update existing
                    $local->update([
                        'status' => $this->mapApiStatus($apiNumber['status']),
                        'capabilities' => $apiNumber['capabilities'] ?? [],
                        'last_sync_at' => now(),
                    ]);
                } else {
                    // This shouldn't happen if we properly track purchases, but handle it
                    Log::warning('Found untracked number in Infobip API', [
                        'numberId' => $apiNumber['numberId'],
                        'customerId' => $customerId,
                    ]);
                }
            }
        } catch (Exception $e) {
            Log::error('Failed to sync owned numbers', [
                'error' => $e->getMessage(),
                'customerId' => $customerId,
            ]);
        }
    }

    /**
     * Release a phone number
     */
    public function releaseNumber(string $numberId): bool
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'App ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->delete($this->baseUrl . "/numbers/1/numbers/{$numberId}");

            if (!$response->successful()) {
                Log::error('Infobip release number API error', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'numberId' => $numberId,
                ]);
                throw new Exception('Failed to release number: ' . $response->body());
            }

            // Update local record
            InfobipNumber::where('infobip_number_id', $numberId)
                ->update([
                    'status' => 'released',
                    'last_sync_at' => now(),
                ]);

            Log::info('Number released successfully', [
                'numberId' => $numberId,
            ]);

            return true;
        } catch (Exception $e) {
            Log::error('InfobipNumberService::releaseNumber failed', [
                'error' => $e->getMessage(),
                'numberId' => $numberId,
            ]);
            return false;
        }
    }

    /**
     * Get number usage statistics
     */
    public function getNumberStats(string $numberId, string $startDate, string $endDate): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'App ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->get($this->baseUrl . "/numbers/1/numbers/{$numberId}/stats", [
                'startDate' => $startDate,
                'endDate' => $endDate,
            ]);

            if (!$response->successful()) {
                throw new Exception('Failed to get number stats: ' . $response->body());
            }

            return $response->json();
        } catch (Exception $e) {
            Log::error('InfobipNumberService::getNumberStats failed', [
                'error' => $e->getMessage(),
                'numberId' => $numberId,
            ]);
            return [];
        }
    }

    /**
     * Validate webhook configuration
     */
    public function validateWebhookConfig(string $webhookUrl): bool
    {
        try {
            // Test webhook URL accessibility
            $testResponse = Http::timeout(10)->get($webhookUrl . '/health');
            
            if (!$testResponse->successful()) {
                Log::warning('Webhook URL health check failed', [
                    'url' => $webhookUrl,
                    'status' => $testResponse->status(),
                ]);
                return false;
            }

            return true;
        } catch (Exception $e) {
            Log::error('Webhook validation failed', [
                'url' => $webhookUrl,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Map Infobip API status to local status
     */
    private function mapApiStatus(string $apiStatus): string
    {
        $statusMap = [
            'ACTIVE' => 'active',
            'PENDING' => 'pending',
            'SUSPENDED' => 'suspended',
            'RELEASED' => 'released',
            'TERMINATED' => 'released',
        ];

        return $statusMap[strtoupper($apiStatus)] ?? 'pending';
    }

    /**
     * Get webhook URL for current environment
     */
    private function getWebhookBaseUrl(): string
    {
        if (app()->environment('production')) {
            return 'https://text.blueroots.io/api/webhooks/infobip';
        }
        
        return 'http://localhost:8081/api/webhooks/infobip';
    }

    /**
     * Configure webhooks for a specific number
     */
    public function configureWebhooks(string $numberId, array $configuration): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'App ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->put($this->baseUrl . '/numbers/1/numbers/' . $numberId . '/configuration', [
                'webhooks' => $configuration,
            ]);

            if (!$response->successful()) {
                Log::error('Infobip webhook configuration API error', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'numberId' => $numberId,
                ]);
                throw new Exception('Failed to configure webhooks: ' . $response->body());
            }

            return $response->json();
            
        } catch (Exception $e) {
            Log::error('InfobipNumberService::configureWebhooks failed', [
                'error' => $e->getMessage(),
                'numberId' => $numberId,
            ]);
            throw $e;
        }
    }

    /**
     * Get usage statistics for a specific number
     */
    public function getNumberUsageStats(string $number, int $days = 30): array
    {
        try {
            // Get actual usage from conversation threads
            $startDate = now()->subDays($days);
            $endDate = now();
            
            $sentCount = DB::table('conversation_threads')
                ->where('phone_number', $number)
                ->where('direction', 'outbound')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();
                
            $receivedCount = DB::table('conversation_threads')
                ->where('phone_number', $number)
                ->where('direction', 'inbound')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count();
                
            // Get cost data from message logs if available
            $totalCost = DB::table('message_logs')
                ->where('to', $number)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('cost') ?? 0;
            
            return [
                'number' => $number,
                'period' => [
                    'start' => $startDate->toDateString(),
                    'end' => $endDate->toDateString(),
                    'days' => $days
                ],
                'sent_count' => $sentCount,
                'received_count' => $receivedCount,
                'delivered_count' => $sentCount, // Assuming all sent are delivered for now
                'failed_count' => 0,
                'total_cost' => number_format($totalCost, 2),
                'currency' => 'EUR',
                'daily_breakdown' => $this->getDailyBreakdown($number, $startDate, $endDate)
            ];
            
        } catch (Exception $e) {
            Log::error('InfobipNumberService::getNumberUsageStats failed', [
                'error' => $e->getMessage(),
                'number' => $number,
            ]);
            throw $e;
        }
    }

    /**
     * Get daily usage breakdown for analytics
     */
    private function getDailyBreakdown(string $number, $startDate, $endDate): array
    {
        $days = [];
        $current = clone $startDate;
        
        while ($current <= $endDate) {
            $dayStart = $current->copy()->startOfDay();
            $dayEnd = $current->copy()->endOfDay();
            
            $sent = DB::table('conversation_threads')
                ->where('phone_number', $number)
                ->where('direction', 'outbound')
                ->whereBetween('created_at', [$dayStart, $dayEnd])
                ->count();
                
            $received = DB::table('conversation_threads')
                ->where('phone_number', $number)
                ->where('direction', 'inbound')
                ->whereBetween('created_at', [$dayStart, $dayEnd])
                ->count();
            
            $days[] = [
                'date' => $current->toDateString(),
                'sent' => $sent,
                'received' => $received,
                'total' => $sent + $received
            ];
            
            $current->addDay();
        }
        
        return $days;
    }

    /**
     * Auto-configure webhook for purchased number
     */
    public function autoConfigureWebhook(InfobipNumber $number): bool
    {
        $webhookUrl = $this->getWebhookBaseUrl();
        
        if (!$this->validateWebhookConfig($webhookUrl)) {
            Log::warning('Webhook configuration skipped due to validation failure', [
                'numberId' => $number->infobip_number_id,
                'webhookUrl' => $webhookUrl,
            ]);
            return false;
        }

        return $this->configureInbound($number->infobip_number_id, $webhookUrl);
    }
}