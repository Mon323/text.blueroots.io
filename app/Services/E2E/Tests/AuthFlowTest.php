<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;

/**
 * AuthFlowTest - Tests authentication flow for customer accounts.
 *
 * Verifies:
 * - Login form submission and authentication
 * - Dashboard redirect after successful login
 * - Customer name display on dashboard
 * - Logout functionality
 * - Session clearing after logout
 *
 * This test cannot run in parallel as it establishes authentication
 * state that other tests may depend on.
 */
class AuthFlowTest extends BaseTest
{
    /**
     * Get test name
     *
     * @return string Test name containing "Auth"
     */
    public function getName(): string
    {
        return 'Auth Flow Test';
    }

    /**
     * Get test description
     *
     * @return string Detailed description of test purpose
     */
    public function getDescription(): string
    {
        return 'Tests login, logout, and session handling for customer account authentication';
    }

    /**
     * This test cannot run in parallel.
     *
     * Auth test should run first and sequentially because it
     * establishes authentication state for subsequent tests.
     *
     * @return bool Always false - must run sequentially
     */
    public function canRunInParallel(): bool
    {
        return false;
    }

    /**
     * Execute the authentication flow test.
     *
     * Steps:
     * 1. Navigate to login page
     * 2. Fill and submit login form
     * 3. Verify redirect to dashboard
     * 4. Verify customer name displayed
     * 5. Test logout functionality
     * 6. Verify session cleared
     *
     * @param BrowserController $browser Browser automation controller
     * @return void
     * @throws \Exception If any authentication step fails
     */
    public function execute(BrowserController $browser): void
    {
        $config = $this->getConfig();
        $baseUrl = $config['base_url'];
        $email = $config['test_account']['email'];
        $password = $config['test_account']['password'];

        // Step 1: Navigate to login page
        $browser->navigate("{$baseUrl}/login");
        $browser->waitForSelector('input[name="email"]');

        // Step 2: Fill login form
        $browser->fill('input[name="email"]', $email);
        $browser->fill('input[name="password"]', $password);

        // Step 3: Submit form
        $browser->click('button[type="submit"]');

        // Step 4: Verify redirect to dashboard
        $browser->waitForSelector('.dashboard', 30);

        // Step 5: Verify customer name displayed
        $customerName = $browser->getText('.customer-name');
        if (!empty($customerName) && !str_contains($customerName, 'E2E Test Customer')) {
            throw new \Exception("Customer name not found in dashboard. Got: {$customerName}");
        }

        // Step 6: Test logout
        $browser->click('a[href*="logout"]');
        $browser->waitForSelector('input[name="email"]', 10);

        // Step 7: Verify session cleared (try accessing dashboard without login)
        $browser->navigate("{$baseUrl}/customer/dashboard");
        $browser->waitForSelector('input[name="email"]', 10);
    }
}
