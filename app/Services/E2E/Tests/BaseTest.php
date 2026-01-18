<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Services\E2E\ConfigLoader;
use App\Services\E2E\TestResult;
use Illuminate\Support\Facades\Log;

/**
 * Abstract base class for E2E tests.
 *
 * Provides common functionality including:
 * - Template method pattern via run() wrapping execute()
 * - Exception handling with failure artifact capture
 * - Login helper for test customer authentication
 * - Default timeout and parallel execution settings
 */
abstract class BaseTest implements E2ETestInterface
{
    /**
     * Cached configuration array (lazy loaded)
     */
    protected ?array $config = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        // Config is lazy-loaded when needed to support testing
    }

    /**
     * Get configuration array (lazy loading)
     *
     * @return array Configuration data
     */
    protected function getConfig(): array
    {
        if ($this->config === null) {
            $this->config = ConfigLoader::load(base_path('tests/e2e.config.json'));
        }
        return $this->config;
    }

    /**
     * Set configuration array directly (for testing)
     *
     * @param array $config Configuration array
     * @return void
     */
    public function setConfig(array $config): void
    {
        $this->config = $config;
    }

    /**
     * Log a message (graceful when facade not available)
     *
     * @param string $level Log level (info, error, etc.)
     * @param string $message Log message
     * @param array $context Additional context
     * @return void
     */
    protected function log(string $level, string $message, array $context = []): void
    {
        try {
            Log::$level($message, $context);
        } catch (\RuntimeException $e) {
            // Log facade not available (running in unit test without Laravel)
            // Silently ignore - logging is optional for tests
        }
    }

    /**
     * Execute the test logic.
     *
     * Concrete test classes must implement this method with
     * the actual test steps and assertions.
     *
     * @param BrowserController $browser Browser automation controller
     * @return void
     * @throws \Exception If test fails
     */
    abstract public function execute(BrowserController $browser): void;

    /**
     * Run the test (template method).
     *
     * Wraps execute() with timing, exception handling,
     * and artifact capture on failure.
     *
     * @param BrowserController $browser Browser automation controller
     * @return TestResult Test execution result
     */
    public function run(BrowserController $browser): TestResult
    {
        $result = new TestResult($this->getName());
        $startTime = microtime(true);

        try {
            $this->log('info', "[E2E Test] Starting: {$this->getName()}");

            $this->execute($browser);

            $duration = microtime(true) - $startTime;
            $result->markPassed($duration);

            $this->log('info', "[E2E Test] PASSED: {$this->getName()} ({$duration}s)");

        } catch (\Throwable $e) {
            $duration = microtime(true) - $startTime;
            $result->markFailed($e->getMessage(), $duration);

            $this->log('error', "[E2E Test] FAILED: {$this->getName()}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Capture failure screenshot (ignore errors in unit tests)
            try {
                $screenshotPath = $browser->screenshot("{$this->getName()}-failure.png");
                $result->attachScreenshot($screenshotPath);

                // Attach logs for debugging
                $result->consoleLogs = $browser->getConsoleLogs();
                $result->networkLogs = $browser->getNetworkLogs();
            } catch (\Throwable $screenshotError) {
                // Ignore screenshot errors - may not have facade available
            }
        }

        return $result;
    }

    /**
     * Login as the test customer using config credentials.
     *
     * Helper method for tests that require authenticated access.
     * Uses email and password from e2e.config.json test_account.
     *
     * @param BrowserController $browser Browser automation controller
     * @return void
     */
    protected function loginAsTestCustomer(BrowserController $browser): void
    {
        $config = $this->getConfig();
        $email = $config['test_account']['email'];
        $password = $config['test_account']['password'];
        $baseUrl = $config['base_url'];

        $browser->navigate("{$baseUrl}/login");
        $browser->fill('input[name="email"]', $email);
        $browser->fill('input[name="password"]', $password);
        $browser->click('button[type="submit"]');
        $browser->waitForSelector('.dashboard', 30);
    }

    /**
     * Get default timeout in seconds.
     *
     * @return int Default timeout of 300 seconds (5 minutes)
     */
    public function getTimeout(): int
    {
        return 300;
    }

    /**
     * Check if test can run in parallel.
     *
     * @return bool Default true - most tests can run in parallel
     */
    public function canRunInParallel(): bool
    {
        return true;
    }
}
