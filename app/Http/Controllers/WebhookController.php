<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\SmsQueue;
use App\Models\MessageLog;
use App\Services\CostTracker;
use Carbon\Carbon;

class WebhookController extends Controller
{
    protected $costTracker;

    public function __construct()
    {
        $this->costTracker = new CostTracker();
    }

    /**
     * Handle Infobip SMS delivery report webhook
     */
    public function infobipSmsDeliveryReport(Request $request)
    {
        try {
            // Validate webhook authenticity (optional security)
            if (!$this->validateWebhookSignature($request)) {
                Log::warning('Invalid webhook signature from Infobip SMS delivery report');
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $payload = $request->all();

            if (!isset($payload['results']) || !is_array($payload['results'])) {
                Log::error('Invalid Infobip SMS delivery report payload structure');
                return response()->json(['error' => 'Invalid payload'], 400);
            }

            $queuedCount = 0;

            // Queue each delivery report for background processing
            foreach ($payload['results'] as $result) {
                \App\Jobs\ProcessDeliveryReport::dispatch($result, 'sms');
                $queuedCount++;
            }

            // Return immediately - processing happens in background
            return response()->json([
                'status' => 'success',
                'queued' => $queuedCount
            ], 200);

        } catch (\Exception $e) {
            Log::error('Infobip SMS delivery report webhook error: ' . $e->getMessage());
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Handle Infobip MMS delivery report webhook
     */
    public function infobipMmsDeliveryReport(Request $request)
    {
        try {
            if (!$this->validateWebhookSignature($request)) {
                Log::warning('Invalid webhook signature from Infobip MMS delivery report');
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $payload = $request->all();

            if (!isset($payload['results']) || !is_array($payload['results'])) {
                Log::error('Invalid Infobip MMS delivery report payload structure');
                return response()->json(['error' => 'Invalid payload'], 400);
            }

            $queuedCount = 0;

            // Queue each delivery report for background processing
            foreach ($payload['results'] as $result) {
                \App\Jobs\ProcessDeliveryReport::dispatch($result, 'mms');
                $queuedCount++;
            }

            // Return immediately - processing happens in background
            return response()->json([
                'status' => 'success',
                'queued' => $queuedCount
            ], 200);

        } catch (\Exception $e) {
            Log::error('Infobip MMS delivery report webhook error: ' . $e->getMessage());
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Process individual SMS delivery report
     */
    protected function processSmsDeliveryReport($result)
    {
        $messageId = $result['messageId'] ?? null;
        $status = $result['status'] ?? null;
        $error = $result['error'] ?? null;
        $price = $result['price'] ?? null;
        $doneAt = $result['doneAt'] ?? null;
        $sentAt = $result['sentAt'] ?? null;
        $to = $result['to'] ?? null;
        $smsCount = $result['smsCount'] ?? 1;

        if (!$messageId) {
            throw new \Exception('Missing messageId in delivery report');
        }

        Log::info("Processing SMS delivery report for message {$messageId}", [
            'status' => $status['groupName'] ?? 'unknown',
            'to' => $to,
            'cost' => $price['pricePerMessage'] ?? 0
        ]);

        // Find the message in our database
        $smsQueue = DB::table('sms_queues')
            ->where('infobip_message_id', $messageId)
            ->orWhere('message_id', $messageId)
            ->first();

        if (!$smsQueue) {
            Log::warning("SMS message not found in queue for messageId: {$messageId}");
            return;
        }

        // Determine final status
        $finalStatus = $this->mapInfobipStatusToInternal($status, $error);
        $deliveredAt = $doneAt ? Carbon::parse($doneAt) : null;
        $errorMessage = null;

        if ($finalStatus === 'failed' && $error) {
            $errorMessage = $error['name'] . ': ' . $error['description'];
        }

        // Update sms_queues table
        DB::table('sms_queues')
            ->where('id', $smsQueue->id)
            ->update([
                'status' => $finalStatus,
                'delivered_at' => $deliveredAt,
                'infobip_message_id' => $messageId,
                'sms_parts' => $smsCount,
                'actual_cost' => $price['pricePerMessage'] ?? null,
                'cost_currency' => $price['currency'] ?? null,
                'delivery_report_received_at' => now(),
                'updated_at' => now()
            ]);

        // Update message_logs table
        DB::table('message_logs')
            ->where('message_id', $smsQueue->id)
            ->update([
                'status' => $finalStatus === 'delivered' ? 'succeed' : $finalStatus,
                'infobip_message_id' => $messageId,
                'actual_cost' => $price['pricePerMessage'] ?? null,
                'updated_at' => now()
            ]);

        // Track costs if price information is available
        if ($price && isset($price['pricePerMessage'])) {
            $this->costTracker->trackMessageCost([
                'message_id' => $smsQueue->id,
                'customer_id' => $smsQueue->customer_id,
                'message_type' => 'SMS',
                'cost' => $price['pricePerMessage'],
                'currency' => $price['currency'] ?? 'EUR',
                'sms_parts' => $smsCount,
                'gateway_id' => $smsQueue->dynamic_gateway_id,
                'delivered_at' => $deliveredAt,
                'status' => $finalStatus
            ]);
        }

        Log::info("SMS delivery report processed successfully", [
            'message_id' => $smsQueue->id,
            'infobip_message_id' => $messageId,
            'status' => $finalStatus,
            'cost' => $price['pricePerMessage'] ?? 0
        ]);
    }

    /**
     * Process individual MMS delivery report
     */
    protected function processMmsDeliveryReport($result)
    {
        $messageId = $result['messageId'] ?? null;
        $status = $result['status'] ?? null;
        $error = $result['error'] ?? null;
        $price = $result['price'] ?? null;
        $doneAt = $result['doneAt'] ?? null;
        $sentAt = $result['sentAt'] ?? null;
        $to = $result['to'] ?? null;

        if (!$messageId) {
            throw new \Exception('Missing messageId in MMS delivery report');
        }

        Log::info("Processing MMS delivery report for message {$messageId}", [
            'status' => $status['groupName'] ?? 'unknown',
            'to' => $to,
            'cost' => $price['pricePerMessage'] ?? 0
        ]);

        // Find the message in our database
        $smsQueue = DB::table('sms_queues')
            ->where('infobip_message_id', $messageId)
            ->orWhere('message_id', $messageId)
            ->whereNotNull('message_files') // MMS messages have files
            ->first();

        if (!$smsQueue) {
            Log::warning("MMS message not found in queue for messageId: {$messageId}");
            return;
        }

        // Determine final status
        $finalStatus = $this->mapInfobipStatusToInternal($status, $error);
        $deliveredAt = $doneAt ? Carbon::parse($doneAt) : null;
        $errorMessage = null;

        if ($finalStatus === 'failed' && $error) {
            $errorMessage = $error['name'] . ': ' . $error['description'];
        }

        // Update sms_queues table
        DB::table('sms_queues')
            ->where('id', $smsQueue->id)
            ->update([
                'status' => $finalStatus,
                'delivered_at' => $deliveredAt,
                'infobip_message_id' => $messageId,
                'actual_cost' => $price['pricePerMessage'] ?? null,
                'cost_currency' => $price['currency'] ?? null,
                'delivery_report_received_at' => now(),
                'updated_at' => now()
            ]);

        // Update message_logs table
        DB::table('message_logs')
            ->where('message_id', $smsQueue->id)
            ->update([
                'status' => $finalStatus === 'delivered' ? 'succeed' : $finalStatus,
                'infobip_message_id' => $messageId,
                'actual_cost' => $price['pricePerMessage'] ?? null,
                'updated_at' => now()
            ]);

        // Track MMS costs
        if ($price && isset($price['pricePerMessage'])) {
            $this->costTracker->trackMessageCost([
                'message_id' => $smsQueue->id,
                'customer_id' => $smsQueue->customer_id,
                'message_type' => 'MMS',
                'cost' => $price['pricePerMessage'],
                'currency' => $price['currency'] ?? 'EUR',
                'gateway_id' => $smsQueue->dynamic_gateway_id,
                'delivered_at' => $deliveredAt,
                'status' => $finalStatus
            ]);
        }

        Log::info("MMS delivery report processed successfully", [
            'message_id' => $smsQueue->id,
            'infobip_message_id' => $messageId,
            'status' => $finalStatus,
            'cost' => $price['pricePerMessage'] ?? 0
        ]);
    }

    /**
     * Map Infobip status to internal status
     */
    protected function mapInfobipStatusToInternal($status, $error)
    {
        if (!$status) {
            return 'failed';
        }

        $groupName = $status['groupName'] ?? '';
        $statusName = $status['name'] ?? '';

        // Map Infobip status groups to our internal status
        switch ($groupName) {
            case 'DELIVERED':
                return 'delivered';
                
            case 'PENDING':
                return 'processing';
                
            case 'UNDELIVERABLE':
            case 'EXPIRED':
            case 'REJECTED':
                return 'failed';
                
            default:
                // Check specific status names for edge cases
                if (in_array($statusName, [
                    'DELIVERED_TO_HANDSET',
                    'DELIVERED_TO_NETWORK'
                ])) {
                    return 'delivered';
                }
                
                if (in_array($statusName, [
                    'PENDING_ACCEPTED',
                    'PENDING_WAITING_DELIVERY'
                ])) {
                    return 'processing';
                }
                
                return 'failed';
        }
    }

    /**
     * Validate webhook signature for security
     */
    protected function validateWebhookSignature(Request $request)
    {
        // Infobip webhook validation based on their actual implementation
        // Focus on HTTPS + User-Agent + Content-Type + Payload validation
        // IP validation removed to avoid blocking legitimate Infobip webhooks
        
        // 1. Validate User-Agent (Infobip uses "java/socket")
        $userAgent = $request->userAgent();
        if (!$userAgent || $userAgent !== 'java/socket') {
            Log::warning('Invalid webhook user-agent for Infobip', [
                'expected' => 'java/socket',
                'received' => $userAgent,
                'ip' => $request->ip()
            ]);
            
            // Allow curl for testing in non-production
            if (!app()->environment('production') && str_contains($userAgent, 'curl')) {
                Log::info('Allowing curl user-agent in non-production environment');
                return true;
            }
            
            return false;
        }

        // 2. Validate Content-Type
        $contentType = $request->header('Content-Type');
        if (!$contentType || !str_contains($contentType, 'application/json')) {
            Log::warning('Invalid webhook content-type for Infobip', [
                'expected' => 'application/json',
                'received' => $contentType,
                'ip' => $request->ip()
            ]);
            return false;
        }

        // 3. Validate payload structure (most important validation)
        $payload = $request->all();
        if (!isset($payload['results']) || !is_array($payload['results'])) {
            Log::warning('Invalid webhook payload structure for Infobip', [
                'has_results' => isset($payload['results']),
                'results_type' => isset($payload['results']) ? gettype($payload['results']) : 'missing',
                'ip' => $request->ip()
            ]);
            return false;
        }

        // 4. Validate each result structure (support both delivery reports and inbound messages)
        foreach ($payload['results'] as $result) {
            // Check if this is a delivery report (has messageId, status, to)
            $isDeliveryReport = isset($result['messageId']) && isset($result['status']) && isset($result['to']);

            // Check if this is an inbound message (has sender, destination, content or text)
            $isInboundMessage = (isset($result['sender']) || isset($result['from'])) &&
                               (isset($result['destination']) || isset($result['to'])) &&
                               (isset($result['content']) || isset($result['text']));

            if (!$isDeliveryReport && !$isInboundMessage) {
                Log::warning('Invalid webhook result structure - not delivery report or inbound message', [
                    'delivery_report_fields' => [
                        'messageId' => isset($result['messageId']),
                        'status' => isset($result['status']),
                        'to' => isset($result['to'])
                    ],
                    'inbound_message_fields' => [
                        'sender_or_from' => isset($result['sender']) || isset($result['from']),
                        'destination_or_to' => isset($result['destination']) || isset($result['to']),
                        'content_or_text' => isset($result['content']) || isset($result['text'])
                    ],
                    'ip' => $request->ip(),
                    'result_keys' => array_keys($result)
                ]);
                return false;
            }
        }

        Log::info('Infobip webhook validation passed', [
            'ip' => $request->ip(),
            'user_agent' => $userAgent,
            'content_type' => $contentType,
            'results_count' => count($payload['results'])
        ]);

        return true;
    }

    /**
     * Validate that request comes from Infobip IP ranges
     */
    protected function validateInfobipIP(string $ip): bool
    {
        // Infobip webhook IP ranges (update as needed)
        $allowedRanges = [
            '185.12.248.0/24',
            '185.12.249.0/24',
            '91.207.204.0/24',
            '91.207.205.0/24',
            '193.105.74.0/24',  // Current Infobip webhook IP range
            '193.105.75.0/24',  // Additional Infobip range
            // Add more Infobip IP ranges as needed
        ];

        foreach ($allowedRanges as $range) {
            if ($this->ipInRange($ip, $range)) {
                return true;
            }
        }

        Log::warning('Webhook request from non-Infobip IP', [
            'ip' => $ip,
            'allowed_ranges' => $allowedRanges
        ]);
        
        return false;
    }

    /**
     * Check if IP is in CIDR range
     */
    protected function ipInRange(string $ip, string $range): bool
    {
        if (strpos($range, '/') === false) {
            return $ip === $range;
        }

        list($subnet, $bits) = explode('/', $range);
        $ip = ip2long($ip);
        $subnet = ip2long($subnet);
        $mask = -1 << (32 - $bits);
        $subnet &= $mask;
        
        return ($ip & $mask) === $subnet;
    }

    /**
     * Handle Infobip SMS inbound message webhook
     */
    public function infobipSmsInbound(Request $request)
    {
        Log::info('Infobip SMS Inbound Message Received', [
            'payload' => $request->all(),
            'headers' => $request->headers->all()
        ]);

        try {
            if (!$this->validateWebhookSignature($request)) {
                Log::warning('Invalid webhook signature from Infobip SMS inbound');
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $payload = $request->all();
            
            if (!isset($payload['results']) || !is_array($payload['results'])) {
                Log::error('Invalid Infobip SMS inbound payload structure');
                return response()->json(['error' => 'Invalid payload'], 400);
            }

            $processor = new \App\Services\InboundMessageProcessor();
            $result = $processor->processSmsInbound($payload);

            return response()->json($result, 200);

        } catch (\Exception $e) {
            Log::error('Infobip SMS inbound webhook error: ' . $e->getMessage());
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Handle Infobip MMS inbound message webhook
     */
    public function infobipMmsInbound(Request $request)
    {
        Log::info('Infobip MMS Inbound Message Received', [
            'payload' => $request->all(),
            'headers' => $request->headers->all()
        ]);

        try {
            if (!$this->validateWebhookSignature($request)) {
                Log::warning('Invalid webhook signature from Infobip MMS inbound');
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $payload = $request->all();
            
            if (!isset($payload['results']) || !is_array($payload['results'])) {
                Log::error('Invalid Infobip MMS inbound payload structure');
                return response()->json(['error' => 'Invalid payload'], 400);
            }

            $processor = new \App\Services\InboundMessageProcessor();
            $result = $processor->processMmsInbound($payload);

            return response()->json($result, 200);

        } catch (\Exception $e) {
            Log::error('Infobip MMS inbound webhook error: ' . $e->getMessage());
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Health check endpoint for webhook testing
     */
    public function healthCheck(Request $request)
    {
        Log::info('Webhook health check requested', [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toISOString(),
            'service' => 'Nexus SMS Webhook Handler'
        ], 200);
    }
}