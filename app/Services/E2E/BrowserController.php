<?php

namespace App\Services\E2E;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * BrowserController - HTTP client for Playwright microservice
 *
 * This class communicates with the Playwright microservice via HTTP
 * to perform browser automation for E2E tests.
 */
class BrowserController
{
    private string $runId;
    private string $baseUrl;
    private bool $sessionInitialized = false;
    private int $timeout;

    /**
     * Create a new BrowserController instance
     *
     * @param string $runId Unique identifier for this test run
     * @param string|null $baseUrl Base URL for Playwright service (default: from env or localhost:3000)
     */
    public function __construct(string $runId, ?string $baseUrl = null)
    {
        $this->runId = $runId;
        $this->baseUrl = $baseUrl ?? env('PLAYWRIGHT_SERVICE_URL', 'http://playwright-service:3000');
        $this->timeout = (int) env('PLAYWRIGHT_TIMEOUT', 30);

        $this->initializeSession();
    }

    /**
     * Initialize a browser session with the Playwright service
     */
    private function initializeSession(): void
    {
        try {
            $response = $this->post('/session/create', [
                'sessionId' => $this->runId,
            ]);

            if ($response['success'] ?? false) {
                $this->sessionInitialized = true;
                Log::info("[E2E Browser] Session initialized: {$this->runId}");
            } else {
                throw new \RuntimeException($response['error'] ?? 'Failed to create session');
            }
        } catch (\Exception $e) {
            Log::error("[E2E Browser] Failed to initialize session: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Make a POST request to the Playwright service
     *
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @return array Response data
     */
    private function post(string $endpoint, array $data): array
    {
        $url = $this->baseUrl . $endpoint;

        try {
            $response = Http::timeout($this->timeout)
                ->post($url, $data);

            if ($response->failed()) {
                $body = $response->json();
                throw new \RuntimeException($body['error'] ?? 'Request failed with status ' . $response->status());
            }

            return $response->json();
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error("[E2E Browser] Connection failed to {$url}: " . $e->getMessage());
            throw new \RuntimeException("Playwright service unavailable: " . $e->getMessage());
        }
    }

    /**
     * Navigate to a URL
     *
     * @param string $url URL to navigate to
     * @param string $waitUntil Wait condition: 'load', 'domcontentloaded', 'networkidle'
     */
    public function navigate(string $url, string $waitUntil = 'networkidle'): void
    {
        Log::info("[E2E Browser] Navigating to: {$url}");

        $this->post('/navigate', [
            'sessionId' => $this->runId,
            'url' => $url,
            'waitUntil' => $waitUntil,
        ]);

        Log::info("[E2E Browser] Navigation completed");
    }

    /**
     * Click on an element
     *
     * @param string $selector CSS selector
     * @param int $timeout Timeout in milliseconds
     */
    public function click(string $selector, int $timeout = 10000): void
    {
        Log::info("[E2E Browser] Clicking: {$selector}");

        $this->post('/click', [
            'sessionId' => $this->runId,
            'selector' => $selector,
            'timeout' => $timeout,
        ]);
    }

    /**
     * Fill a form field with a value
     *
     * @param string $selector CSS selector
     * @param string $value Value to fill
     * @param int $timeout Timeout in milliseconds
     */
    public function fill(string $selector, string $value, int $timeout = 10000): void
    {
        Log::info("[E2E Browser] Filling {$selector}");

        $this->post('/fill', [
            'sessionId' => $this->runId,
            'selector' => $selector,
            'value' => $value,
            'timeout' => $timeout,
        ]);
    }

    /**
     * Wait for an element selector to appear
     *
     * @param string $selector CSS selector to wait for
     * @param int $timeout Timeout in seconds
     * @return bool True if element found, false if timeout
     */
    public function waitForSelector(string $selector, int $timeout = 30): bool
    {
        Log::info("[E2E Browser] Waiting for selector: {$selector}");

        try {
            $response = $this->post('/wait-for-selector', [
                'sessionId' => $this->runId,
                'selector' => $selector,
                'timeout' => $timeout * 1000, // Convert to milliseconds
                'state' => 'visible',
            ]);

            return $response['success'] ?? false;
        } catch (\Exception $e) {
            Log::warning("[E2E Browser] Timeout waiting for: {$selector}");
            return false;
        }
    }

    /**
     * Capture a screenshot and save to storage
     *
     * @param string $filename The filename for the screenshot
     * @param bool $fullPage Capture full page or just viewport
     * @return string The full path to the saved screenshot
     */
    public function screenshot(string $filename, bool $fullPage = false): string
    {
        $path = storage_path("app/tests/{$this->runId}/{$filename}");

        // Ensure directory exists
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        Log::info("[E2E Browser] Capturing screenshot: {$path}");

        $this->post('/screenshot', [
            'sessionId' => $this->runId,
            'path' => $path,
            'fullPage' => $fullPage,
        ]);

        return $path;
    }

    /**
     * Get text content from an element
     *
     * @param string $selector CSS selector
     * @param int $timeout Timeout in milliseconds
     * @return string Text content
     */
    public function getText(string $selector, int $timeout = 10000): string
    {
        Log::info("[E2E Browser] Getting text from: {$selector}");

        $response = $this->post('/get-text', [
            'sessionId' => $this->runId,
            'selector' => $selector,
            'timeout' => $timeout,
        ]);

        return $response['text'] ?? '';
    }

    /**
     * Get browser console logs
     *
     * @return array Console log entries
     */
    public function getConsoleLogs(): array
    {
        $response = $this->post('/get-console-logs', [
            'sessionId' => $this->runId,
        ]);

        return $response['logs'] ?? [];
    }

    /**
     * Get network request logs
     *
     * @return array Network log entries
     */
    public function getNetworkLogs(): array
    {
        $response = $this->post('/get-network-logs', [
            'sessionId' => $this->runId,
        ]);

        return $response['logs'] ?? [];
    }

    /**
     * Select an option from a dropdown
     *
     * @param string $selector CSS selector for the select element
     * @param string $value Value to select
     * @param int $timeout Timeout in milliseconds
     */
    public function select(string $selector, string $value, int $timeout = 10000): void
    {
        Log::info("[E2E Browser] Selecting: {$selector} = {$value}");

        $this->post('/select', [
            'sessionId' => $this->runId,
            'selector' => $selector,
            'value' => $value,
            'timeout' => $timeout,
        ]);
    }

    /**
     * Check if an element exists on the page
     *
     * @param string $selector CSS selector
     * @return bool True if element exists
     */
    public function elementExists(string $selector): bool
    {
        $response = $this->post('/element-exists', [
            'sessionId' => $this->runId,
            'selector' => $selector,
        ]);

        return $response['exists'] ?? false;
    }

    /**
     * Get current page URL
     *
     * @return string Current URL
     */
    public function getCurrentUrl(): string
    {
        $response = $this->post('/get-url', [
            'sessionId' => $this->runId,
        ]);

        return $response['url'] ?? '';
    }

    /**
     * Press a keyboard key
     *
     * @param string $key Key to press (e.g., 'Enter', 'Tab', 'Escape')
     */
    public function press(string $key): void
    {
        Log::info("[E2E Browser] Pressing key: {$key}");

        $this->post('/press', [
            'sessionId' => $this->runId,
            'key' => $key,
        ]);
    }

    /**
     * Wait for navigation to complete
     *
     * @param int $timeout Timeout in seconds
     * @return string New URL after navigation
     */
    public function waitForNavigation(int $timeout = 30): string
    {
        Log::info("[E2E Browser] Waiting for navigation");

        $response = $this->post('/wait-for-navigation', [
            'sessionId' => $this->runId,
            'timeout' => $timeout * 1000,
        ]);

        return $response['url'] ?? '';
    }

    /**
     * Close the browser session
     */
    public function close(): void
    {
        if (!$this->sessionInitialized) {
            return;
        }

        try {
            Log::info("[E2E Browser] Closing browser session: {$this->runId}");

            $this->post('/session/close', [
                'sessionId' => $this->runId,
            ]);

            $this->sessionInitialized = false;
        } catch (\Exception $e) {
            Log::warning("[E2E Browser] Error closing session: " . $e->getMessage());
        }
    }

    /**
     * Destructor - ensure session is closed
     */
    public function __destruct()
    {
        $this->close();
    }

    /**
     * Check if Playwright service is available
     *
     * @return bool True if service is healthy
     */
    public static function isServiceAvailable(): bool
    {
        $baseUrl = env('PLAYWRIGHT_SERVICE_URL', 'http://playwright-service:3000');

        try {
            $response = Http::timeout(5)->get($baseUrl . '/health');
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }
}
