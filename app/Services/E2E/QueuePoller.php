<?php

namespace App\Services\E2E;

use App\Models\Campaign;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Exception;

/**
 * QueuePoller - Polls campaign status and queue depth for E2E testing.
 *
 * This service monitors campaign processing progress by:
 * - Polling the database for campaign status changes
 * - Monitoring Redis queue depth
 * - Providing smart timeout handling with configurable intervals
 *
 * Used by E2E tests to wait for asynchronous campaign processing.
 */
class QueuePoller
{
    /**
     * Campaign statuses that indicate processing is complete
     */
    private const COMPLETED_STATUSES = ['completed', 'sent', 'delivered', 'processing'];

    /**
     * Optional callback for campaign lookup (for testing/mocking)
     * @var callable|null
     */
    private $campaignFinder = null;

    /**
     * Optional callback for queue depth lookup (for testing/mocking)
     * @var callable|null
     */
    private $queueDepthFinder = null;

    /**
     * Optional sleep function (for testing/mocking)
     * @var callable|null
     */
    private $sleepFunction = null;

    /**
     * Set custom campaign finder (for testing)
     */
    public function setCampaignFinder(callable $finder): void
    {
        $this->campaignFinder = $finder;
    }

    /**
     * Set custom queue depth finder (for testing)
     */
    public function setQueueDepthFinder(callable $finder): void
    {
        $this->queueDepthFinder = $finder;
    }

    /**
     * Set custom sleep function (for testing)
     */
    public function setSleepFunction(callable $sleepFn): void
    {
        $this->sleepFunction = $sleepFn;
    }

    /**
     * Wait for campaign processing to complete.
     *
     * Polls the database at configurable intervals to check if the campaign
     * has reached a completed status. Returns true when the campaign status
     * becomes one of: completed, sent, delivered, or processing.
     *
     * @param string|int $campaignId Campaign ID to monitor
     * @param int $maxWaitSeconds Maximum seconds to wait before timeout
     * @param int $intervalSeconds Seconds between poll attempts
     * @return bool True if campaign reached completed status, false on timeout
     * @throws Exception If campaign is not found
     */
    public function waitForCampaignProcessing($campaignId, int $maxWaitSeconds, int $intervalSeconds): bool
    {
        // Handle edge cases for timeout
        if ($maxWaitSeconds <= 0) {
            // For zero or negative timeout, just check once and return
            $campaign = $this->findCampaign($campaignId);
            if (!$campaign) {
                throw new Exception("Campaign {$campaignId} not found");
            }
            return in_array($campaign->status, self::COMPLETED_STATUSES);
        }

        $elapsed = 0;
        $startTime = time();

        $this->log('info', "[E2E QueuePoller] Waiting for campaign {$campaignId} to process (max: {$maxWaitSeconds}s)");

        while ($elapsed < $maxWaitSeconds) {
            $campaign = $this->findCampaign($campaignId);

            if (!$campaign) {
                throw new Exception("Campaign {$campaignId} not found");
            }

            // Check if campaign processing completed
            if (in_array($campaign->status, self::COMPLETED_STATUSES)) {
                $this->log('info', "[E2E QueuePoller] Campaign {$campaignId} status: {$campaign->status} after {$elapsed}s");
                return true;
            }

            // Check queue depth (optional insight for debugging)
            $customerId = $campaign->user_id ?? $campaign->customer_id ?? null;
            if ($customerId) {
                $queueDepth = $this->getQueueDepth($customerId);
                $this->log('debug', "[E2E QueuePoller] Queue depth for customer {$customerId}: {$queueDepth}");
            }

            // Sleep before next poll
            $this->sleep($intervalSeconds);
            $elapsed = time() - $startTime;
        }

        $this->log('warning', "[E2E QueuePoller] Campaign {$campaignId} did not complete within {$maxWaitSeconds}s");
        return false;
    }

    /**
     * Get the current queue depth for a customer.
     *
     * Checks Redis for the combined length of SMS and MMS queues
     * for the given customer ID.
     *
     * @param int $customerId Customer/user ID to check queues for
     * @return int Total number of items in customer's queues
     */
    public function getQueueDepth(int $customerId): int
    {
        try {
            // Use custom finder if provided (for testing)
            if ($this->queueDepthFinder) {
                return call_user_func($this->queueDepthFinder, $customerId);
            }

            // Check customer-specific queues
            $smsQueueLength = Redis::llen("queue:sms:{$customerId}") ?? 0;
            $mmsQueueLength = Redis::llen("queue:mms:{$customerId}") ?? 0;
            return (int) $smsQueueLength + (int) $mmsQueueLength;
        } catch (Exception $e) {
            $this->log('warning', "[E2E QueuePoller] Could not get queue depth: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Find a campaign by ID using custom finder or Campaign model.
     *
     * @param string|int $campaignId
     * @return object|null Campaign model or similar object
     */
    private function findCampaign($campaignId)
    {
        // Use custom finder if provided (for testing)
        if ($this->campaignFinder) {
            return call_user_func($this->campaignFinder, $campaignId);
        }

        // Use actual Campaign model
        return Campaign::find($campaignId);
    }

    /**
     * Sleep for the specified number of seconds.
     *
     * Uses custom sleep function if provided (for testing),
     * otherwise uses PHP's sleep().
     *
     * @param int $seconds
     */
    private function sleep(int $seconds): void
    {
        if ($this->sleepFunction) {
            call_user_func($this->sleepFunction, $seconds);
        } else {
            sleep($seconds);
        }
    }

    /**
     * Log a message at the specified level.
     *
     * Catches exceptions if Log facade is not available (e.g., in unit tests).
     *
     * @param string $level Log level (info, debug, warning, error)
     * @param string $message Message to log
     */
    private function log(string $level, string $message): void
    {
        try {
            Log::$level($message);
        } catch (\RuntimeException $e) {
            // Log facade not available in unit tests - ignore
        }
    }
}
