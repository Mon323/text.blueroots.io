<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Services\CostTracker;
use App\Services\DeliveryReportAnalyzer;
use App\Models\PhoneFlag;

class ProcessDeliveryReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $deliveryReport;
    protected $messageType;

    public $timeout = 60;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(array $deliveryReport, string $messageType = 'sms')
    {
        $this->deliveryReport = $deliveryReport;
        $this->messageType = $messageType;

        // Use separate queue for delivery reports to not block sending
        $this->onQueue('delivery-reports');
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        try {
            if ($this->messageType === 'mms') {
                $this->processMmsDeliveryReport($this->deliveryReport);
            } else {
                $this->processSmsDeliveryReport($this->deliveryReport);
            }
        } catch (\Exception $e) {
            Log::error('ProcessDeliveryReport job failed', [
                'message_type' => $this->messageType,
                'message_id' => $this->deliveryReport['messageId'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);
            throw $e; // Re-throw to trigger retry
        }
    }

    /**
     * Process SMS delivery report
     */
    protected function processSmsDeliveryReport($result)
    {
        $messageId = $result['messageId'] ?? null;
        $status = $result['status'] ?? null;
        $error = $result['error'] ?? null;
        $price = $result['price'] ?? null;
        $doneAt = $result['doneAt'] ?? null;
        $smsCount = $result['smsCount'] ?? 1;

        if (!$messageId) {
            throw new \Exception('Missing messageId in delivery report');
        }

        // Find the message in our database (using indexed column only)
        $smsQueue = DB::table('sms_queues')
            ->where('infobip_message_id', $messageId)
            ->first();

        if (!$smsQueue) {
            // Try fallback to message_id if infobip_message_id not found
            $smsQueue = DB::table('sms_queues')
                ->where('message_id', $messageId)
                ->first();

            if (!$smsQueue) {
                Log::warning("SMS message not found for delivery report", ['messageId' => $messageId]);
                return;
            }
        }

        // Determine final status
        $finalStatus = $this->mapInfobipStatusToInternal($status, $error);
        $deliveredAt = $doneAt ? Carbon::parse($doneAt) : null;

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
            $costTracker = new CostTracker();
            $costTracker->trackMessageCost([
                'message_id' => $smsQueue->id,
                'customer_id' => $smsQueue->customer_id,
                'message_type' => 'SMS',
                'cost' => $price['pricePerMessage'],
                'currency' => $price['currency'] ?? 'USD',
                'sms_parts' => $smsCount,
                'gateway_id' => $smsQueue->dynamic_gateway_id,
                'delivered_at' => $deliveredAt,
                'status' => $finalStatus
            ]);
        }

        // REACTIVE PHONE INTELLIGENCE: Analyze delivery report for phone type detection
        $this->analyzePhoneIntelligence($result, $smsQueue->to ?? null);
    }

    /**
     * Process MMS delivery report
     */
    protected function processMmsDeliveryReport($result)
    {
        $messageId = $result['messageId'] ?? null;
        $status = $result['status'] ?? null;
        $error = $result['error'] ?? null;
        $price = $result['price'] ?? null;
        $doneAt = $result['doneAt'] ?? null;

        if (!$messageId) {
            throw new \Exception('Missing messageId in MMS delivery report');
        }

        // Find the message in our database
        $smsQueue = DB::table('sms_queues')
            ->where('infobip_message_id', $messageId)
            ->first();

        if (!$smsQueue) {
            $smsQueue = DB::table('sms_queues')
                ->where('message_id', $messageId)
                ->first();

            if (!$smsQueue) {
                Log::warning("MMS message not found for delivery report", ['messageId' => $messageId]);
                return;
            }
        }

        // Determine final status
        $finalStatus = $this->mapInfobipStatusToInternal($status, $error);
        $deliveredAt = $doneAt ? Carbon::parse($doneAt) : null;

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

        // Track costs if price information is available
        if ($price && isset($price['pricePerMessage'])) {
            $costTracker = new CostTracker();
            $costTracker->trackMessageCost([
                'message_id' => $smsQueue->id,
                'customer_id' => $smsQueue->customer_id,
                'message_type' => 'MMS',
                'cost' => $price['pricePerMessage'],
                'currency' => $price['currency'] ?? 'USD',
                'sms_parts' => 1,
                'gateway_id' => $smsQueue->dynamic_gateway_id,
                'delivered_at' => $deliveredAt,
                'status' => $finalStatus
            ]);
        }

        // REACTIVE PHONE INTELLIGENCE: Analyze delivery report for phone type detection
        $this->analyzePhoneIntelligence($result, $smsQueue->to ?? null);
    }

    /**
     * Map Infobip status to internal status
     */
    protected function mapInfobipStatusToInternal($status, $error)
    {
        if (!$status) {
            return 'pending';
        }

        $groupName = $status['groupName'] ?? 'UNKNOWN';

        switch ($groupName) {
            case 'DELIVERED':
                return 'delivered';
            case 'PENDING':
                return 'sent';
            case 'UNDELIVERABLE':
            case 'REJECTED':
            case 'EXPIRED':
                return 'failed';
            default:
                return 'pending';
        }
    }

    /**
     * Analyze delivery report for phone intelligence (landlines, invalid numbers, etc.)
     * This reactive approach learns from actual delivery attempts.
     */
    protected function analyzePhoneIntelligence($deliveryReport, $phoneNumber)
    {
        try {
            // Wrap single result in 'results' array format expected by analyzer
            $wrappedReport = [
                'results' => [$deliveryReport]
            ];

            $analyzer = new DeliveryReportAnalyzer();
            $analysis = $analyzer->analyze($wrappedReport);

            // Skip if no phone number or analysis failed
            if (!$phoneNumber || !$analysis['phone_type']) {
                return;
            }

            // Get or create phone flag record
            $phoneFlag = PhoneFlag::firstOrNew(['phone_number' => $phoneNumber]);

            // Update phone type and statistics
            $phoneFlag->phone_type = $analysis['phone_type'];
            $phoneFlag->last_detected_at = now();

            if (!$phoneFlag->exists) {
                $phoneFlag->first_detected_at = now();
            }

            // Record the attempt
            $phoneFlag->recordAttempt(
                $analysis['success'],
                $analysis['error_code'],
                $analysis['error_message']
            );

            // Block if recommended (landline, invalid, VOIP with permanent error)
            if ($analysis['should_block']) {
                $phoneFlag->is_blocked = true;
                $phoneFlag->blocked_at = now();
                $phoneFlag->blocked_reason = match ($analysis['phone_type']) {
                    'LANDLINE' => 'Landline detected via delivery report',
                    'INVALID' => 'Invalid number detected via delivery report',
                    'VOIP' => 'VOIP number not supported',
                    default => 'Failed delivery with permanent error'
                };

                Log::info('Phone number blocked via reactive intelligence', [
                    'phone' => $phoneNumber,
                    'type' => $analysis['phone_type'],
                    'error_code' => $analysis['error_code'],
                    'message_id' => $analysis['message_id']
                ]);
            }

            $phoneFlag->save();

        } catch (\Exception $e) {
            // Don't throw - phone intelligence is optional feature, don't fail main job
            Log::error('Phone intelligence analysis failed', [
                'phone' => $phoneNumber,
                'error' => $e->getMessage()
            ]);
        }
    }
}
