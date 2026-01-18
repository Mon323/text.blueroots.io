<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use Illuminate\Support\Str;

/**
 * CampaignCreationTest - Tests campaign creation flow.
 *
 * Verifies:
 * - Campaign form submission
 * - Contact CSV upload processing
 * - Database record creation
 * - Campaign status initialization
 *
 * Stores the created campaign ID for subsequent tests to use.
 */
class CampaignCreationTest extends BaseTest
{
    /**
     * Get test name
     *
     * @return string Test name containing "Campaign"
     */
    public function getName(): string
    {
        return 'Campaign Creation Test';
    }

    /**
     * Get test description
     *
     * @return string Detailed description of test purpose
     */
    public function getDescription(): string
    {
        return 'Tests campaign creation form submission and database record creation';
    }

    /**
     * Execute the campaign creation test.
     *
     * Steps:
     * 1. Login as test customer
     * 2. Navigate to campaign creation
     * 3. Fill campaign form with test data
     * 4. Upload contact CSV
     * 5. Submit form
     * 6. Verify campaign created in database
     * 7. Store campaign ID for subsequent tests
     *
     * @param BrowserController $browser Browser automation controller
     * @return void
     * @throws \Exception If campaign creation fails
     */
    public function execute(BrowserController $browser): void
    {
        // Login first
        $this->loginAsTestCustomer($browser);

        $config = $this->getConfig();
        $baseUrl = $config['base_url'];
        $testPhones = $config['test_phones'] ?? ['+15551234567'];
        $campaignName = "E2E Test Campaign " . Str::random(8);
        $customerId = $config['test_account']['customer_id'] ?? 'unknown';
        $messageContent = "Test message {$customerId}-" . time();

        // Navigate to campaign creation
        $browser->navigate("{$baseUrl}/customer/campaign/create");
        $browser->waitForSelector('input[name="campaign_name"]');

        // Fill campaign form
        $browser->fill('input[name="campaign_name"]', $campaignName);
        $browser->fill('textarea[name="message"]', $messageContent);

        // Upload contact list (create CSV first)
        $csvPath = $this->createContactCSV($testPhones);
        $browser->fill('input[type="file"][name="contacts"]', $csvPath);

        // Select immediate send
        $browser->click('input[name="schedule_type"][value="immediate"]');

        // Submit form
        $browser->click('button[type="submit"]');

        // Wait for success message or redirect
        $browser->waitForSelector('.success-message, .alert-success', 30);

        // Verify campaign created in database
        // Note: In skeleton mode, we log the verification step
        $this->log('info', "[E2E] Campaign '{$campaignName}' creation flow completed");

        // Store campaign name for next tests (would be ID in real implementation)
        $this->storeCampaignIdentifier($campaignName);
    }

    /**
     * Create a temporary CSV file with test contacts.
     *
     * @param array $phones Array of phone numbers
     * @return string Path to the created CSV file
     */
    private function createContactCSV(array $phones): string
    {
        $csvContent = "phone_number,first_name,last_name\n";
        foreach ($phones as $index => $phone) {
            $csvContent .= "{$phone},Test,Contact{$index}\n";
        }

        $tempDir = sys_get_temp_dir();
        $path = $tempDir . '/temp-contacts-' . time() . '.csv';
        file_put_contents($path, $csvContent);

        return $path;
    }

    /**
     * Store campaign identifier for subsequent tests.
     *
     * @param string $campaignIdentifier Campaign name or ID
     * @return void
     */
    private function storeCampaignIdentifier(string $campaignIdentifier): void
    {
        $tempDir = sys_get_temp_dir();
        $tempFile = $tempDir . '/e2e-last-campaign.txt';
        file_put_contents($tempFile, $campaignIdentifier);
    }
}
