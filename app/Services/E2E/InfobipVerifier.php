<?php

namespace App\Services\E2E;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

/**
 * InfobipVerifier - Verifies SMS delivery status via Infobip API.
 *
 * Used in E2E tests to confirm messages were actually delivered
 * by polling the Infobip logs endpoint for DLR (Delivery Report) status.
 */
class InfobipVerifier
{
    /**
     * Infobip API key for authentication
     */
    private string $apiKey;

    /**
     * Infobip API base URL
     */
    private string $apiBaseUrl;

    /**
     * Default poll interval in seconds
     */
    private const DEFAULT_POLL_INTERVAL = 5;

    /**
     * Status values that indicate pending/in-progress (should return null)
     */
    private const PENDING_STATUSES = ['pending'];

    /**
     * Create a new InfobipVerifier instance.
     * Loads API credentials from config.
     */
    public function __construct()
    {
        $this->apiKey = config('services.infobip.api_key', '');
        $this->apiBaseUrl = config('services.infobip.base_url') ?? 'https://api.infobip.com';
    }

    /**
     * Wait for delivery reports for the given message IDs.
     *
     * Polls the Infobip API every $pollIntervalSeconds seconds until
     * all messages have a final status or the timeout is reached.
     *
     * @param array $messageIds Array of Infobip message IDs
     * @param int $maxWaitSeconds Maximum seconds to wait for DLRs
     * @param int $pollIntervalSeconds Seconds between polls (default 5)
     * @return array Associative array of messageId => status
     */
    public function waitForDelivery(array $messageIds, int $maxWaitSeconds, int $pollIntervalSeconds = self::DEFAULT_POLL_INTERVAL): array
    {
        // Handle empty array immediately
        if (empty($messageIds)) {
            return [];
        }

        $startTime = time();
        $deliveryStatus = [];
        $pendingMessageIds = $messageIds;

        try {
            Log::info("[E2E InfobipVerifier] Waiting for DLRs for " . count($messageIds) . " messages", [
                'max_wait' => $maxWaitSeconds,
                'poll_interval' => $pollIntervalSeconds,
            ]);
        } catch (\RuntimeException $e) {
            // Log facade not available - ignore
        }

        while ((time() - $startTime) < $maxWaitSeconds) {
            // Only poll for messages that haven't received a final status
            $stillPending = [];

            foreach ($pendingMessageIds as $messageId) {
                // Skip if we already have a final status for this message
                if (isset($deliveryStatus[$messageId])) {
                    continue;
                }

                $status = $this->getMessageStatus($messageId);

                if ($status !== null) {
                    $deliveryStatus[$messageId] = $status;
                    try {
                        Log::debug("[E2E InfobipVerifier] Message {$messageId} status: {$status}");
                    } catch (\RuntimeException $e) {
                        // Log facade not available - ignore
                    }
                } else {
                    // Still pending, need to poll again
                    $stillPending[] = $messageId;
                }
            }

            // Update the list of pending message IDs
            $pendingMessageIds = $stillPending;

            // Check if all messages have final statuses
            if (count($deliveryStatus) === count($messageIds)) {
                try {
                    Log::info("[E2E InfobipVerifier] All DLRs received after " . (time() - $startTime) . "s");
                } catch (\RuntimeException $e) {
                    // Log facade not available - ignore
                }
                return $deliveryStatus;
            }

            // Sleep before next poll
            sleep($pollIntervalSeconds);
        }

        try {
            Log::warning("[E2E InfobipVerifier] Timeout after {$maxWaitSeconds}s. Got " . count($deliveryStatus) . "/" . count($messageIds) . " DLRs");
        } catch (\RuntimeException $e) {
            // Log facade not available - ignore
        }

        return $deliveryStatus;
    }

    /**
     * Get the delivery status for a single message ID.
     *
     * Calls the Infobip SMS logs endpoint to retrieve the message status.
     *
     * @param string $messageId The Infobip message ID
     * @return string|null The status (lowercase) or null if pending/not found
     */
    public function getMessageStatus(string $messageId): ?string
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "App {$this->apiKey}",
            ])->get("{$this->apiBaseUrl}/sms/1/logs", [
                'messageId' => $messageId,
                'limit' => 1,
            ]);

            if ($response->failed()) {
                try {
                    Log::error("[E2E InfobipVerifier] API error for message {$messageId}: HTTP " . $response->status());
                } catch (\RuntimeException $e) {
                    // Log facade not available - ignore
                }
                return null;
            }

            $data = $response->json();

            // Check if we have results
            if (!isset($data['results']) || empty($data['results'])) {
                return null;
            }

            // Get the status group name
            if (isset($data['results'][0]['status']['groupName'])) {
                $status = strtolower($data['results'][0]['status']['groupName']);

                // Return null for pending statuses (need to poll again)
                if (in_array($status, self::PENDING_STATUSES)) {
                    return null;
                }

                return $status;
            }

            return null;

        } catch (ConnectionException $e) {
            try {
                Log::error("[E2E InfobipVerifier] Connection error for message {$messageId}: " . $e->getMessage());
            } catch (\RuntimeException $e2) {
                // Log facade not available - ignore
            }
            return null;
        } catch (\Exception $e) {
            try {
                Log::error("[E2E InfobipVerifier] Error getting message status for {$messageId}: " . $e->getMessage());
            } catch (\RuntimeException $e2) {
                // Log facade not available - ignore
            }
            return null;
        }
    }
}
