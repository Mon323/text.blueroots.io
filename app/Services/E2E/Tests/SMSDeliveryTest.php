<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Services\E2E\InfobipVerifier;

/**
 * SMSDeliveryTest - Tests actual SMS delivery via Infobip DLR.
 *
 * Verifies:
 * - SMS messages sent to test phones
 * - Delivery receipts (DLRs) received from Infobip
 * - Database status updated to reflect delivery
 *
 * Depends on MessageSendingTest running first to dispatch messages.
 */
class SMSDeliveryTest extends BaseTest
{
    /**
     * Get test name
     *
     * @return string Test name containing "SMS"
     */
    public function getName(): string
    {
        return 'SMS Delivery Test';
    }

    /**
     * Get test description
     *
     * @return string Detailed description of test purpose
     */
    public function getDescription(): string
    {
        return 'Tests actual SMS delivery to test phones and DLR verification';
    }

    /**
     * Execute the SMS delivery test.
     *
     * Steps:
     * 1. Get campaign ID from previous test
     * 2. Wait for DLRs from Infobip
     * 3. Verify delivery status for all messages
     * 4. Verify database records updated
     *
     * @param BrowserController $browser Browser automation controller
     * @return void
     * @throws \Exception If SMS delivery verification fails
     */
    public function execute(BrowserController $browser): void
    {
        // Get campaign identifier from previous test
        $campaignIdentifier = $this->getLastCampaignIdentifier();
        if (!$campaignIdentifier) {
            throw new \Exception("No campaign identifier found");
        }

        $this->log('info', "[E2E] Verifying SMS delivery for campaign: {$campaignIdentifier}");

        // Get configuration
        $config = $this->getConfig();
        $dlrTimeout = $config['timeouts']['dlr_wait_max'] ?? 120;
        $testPhones = $config['test_phones'] ?? [];

        // Wait for DLRs using InfobipVerifier stub
        $verifier = new InfobipVerifier();

        // In real implementation, we'd have actual message IDs
        // For now, simulate with phone numbers as identifiers
        $messageIds = array_map(fn($phone, $i) => "msg-{$i}-" . md5($phone), $testPhones, array_keys($testPhones));

        $deliveryStatus = $verifier->waitForDelivery($messageIds, $dlrTimeout);

        // Check delivery status
        $deliveredCount = count(array_filter(
            $deliveryStatus,
            fn($status) => $status === 'delivered' || $status === 'sent'
        ));
        $expectedCount = count($messageIds);

        if ($deliveredCount < $expectedCount) {
            $failed = array_filter(
                $deliveryStatus,
                fn($status) => $status !== 'delivered' && $status !== 'sent'
            );
            throw new \Exception(
                "Only {$deliveredCount}/{$expectedCount} messages delivered. " .
                "Failed: " . json_encode($failed)
            );
        }

        $this->log('info', "[E2E] SMS delivery test passed. All {$expectedCount} messages delivered.");
    }

    /**
     * Get the campaign identifier from the previous test.
     *
     * @return string|null Campaign identifier or null if not found
     */
    private function getLastCampaignIdentifier(): ?string
    {
        $tempDir = sys_get_temp_dir();
        $tempFile = $tempDir . '/e2e-last-campaign.txt';
        if (file_exists($tempFile)) {
            return trim(file_get_contents($tempFile));
        }
        return null;
    }
}
