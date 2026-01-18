<?php

namespace Tests\Unit\Services\E2E;

use Tests\TestCase;
use App\Services\E2E\BrowserController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Unit tests for BrowserController
 *
 * BrowserController communicates with the Playwright microservice via HTTP.
 * These tests mock HTTP responses to verify the controller's behavior.
 */
class BrowserControllerTest extends TestCase
{
    private string $testRunId = 'test-run-12345';
    private string $mockBaseUrl = 'http://playwright-service:3000';

    protected function setUp(): void
    {
        parent::setUp();

        // Mock successful session creation for all tests
        Http::fake([
            '*/session/create' => Http::response(['success' => true, 'sessionId' => $this->testRunId], 200),
            '*/session/close' => Http::response(['success' => true], 200),
        ]);

        // Silence logs during tests
        Log::shouldReceive('info')->andReturn(null);
        Log::shouldReceive('warning')->andReturn(null);
        Log::shouldReceive('error')->andReturn(null);
    }

    /**
     * @test
     */
    public function constructor_initializes_session_with_playwright_service(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true, 'sessionId' => $this->testRunId], 200),
        ]);

        $browser = new BrowserController($this->testRunId);

        $this->assertInstanceOf(BrowserController::class, $browser);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/session/create') &&
                   $request['sessionId'] === $this->testRunId;
        });
    }

    /**
     * @test
     */
    public function navigate_sends_request_to_playwright_service(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/navigate' => Http::response(['success' => true, 'url' => 'https://example.com'], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $browser->navigate('https://example.com');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/navigate') &&
                   $request['url'] === 'https://example.com' &&
                   $request['sessionId'] === $this->testRunId;
        });
    }

    /**
     * @test
     */
    public function click_sends_request_with_selector(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/click' => Http::response(['success' => true], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $browser->click('button.submit');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/click') &&
                   $request['selector'] === 'button.submit';
        });
    }

    /**
     * @test
     */
    public function fill_sends_request_with_selector_and_value(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/fill' => Http::response(['success' => true], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $browser->fill('input[name="email"]', 'test@example.com');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/fill') &&
                   $request['selector'] === 'input[name="email"]' &&
                   $request['value'] === 'test@example.com';
        });
    }

    /**
     * @test
     */
    public function waitForSelector_returns_true_on_success(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/wait-for-selector' => Http::response(['success' => true], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $result = $browser->waitForSelector('.dashboard');

        $this->assertTrue($result);
    }

    /**
     * @test
     */
    public function waitForSelector_returns_false_on_timeout(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/wait-for-selector' => Http::response(['error' => 'Timeout', 'timeout' => true], 500),
        ]);

        $browser = new BrowserController($this->testRunId);
        $result = $browser->waitForSelector('.missing-element', 5);

        $this->assertFalse($result);
    }

    /**
     * @test
     */
    public function screenshot_sends_request_with_path(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/screenshot' => Http::response(['success' => true, 'path' => '/storage/app/tests/test.png'], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $path = $browser->screenshot('failure.png');

        $this->assertIsString($path);
        $this->assertStringContainsString($this->testRunId, $path);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/screenshot') &&
                   str_contains($request['path'], 'failure.png');
        });
    }

    /**
     * @test
     */
    public function getText_returns_text_from_response(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/get-text' => Http::response(['success' => true, 'text' => 'Hello World'], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $text = $browser->getText('.customer-name');

        $this->assertEquals('Hello World', $text);
    }

    /**
     * @test
     */
    public function getConsoleLogs_returns_logs_from_response(): void
    {
        $mockLogs = [
            ['type' => 'log', 'text' => 'Test log', 'timestamp' => '2026-01-15T00:00:00Z'],
        ];

        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/get-console-logs' => Http::response(['success' => true, 'logs' => $mockLogs], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $logs = $browser->getConsoleLogs();

        $this->assertIsArray($logs);
        $this->assertCount(1, $logs);
        $this->assertEquals('Test log', $logs[0]['text']);
    }

    /**
     * @test
     */
    public function getNetworkLogs_returns_logs_from_response(): void
    {
        $mockLogs = [
            ['type' => 'request', 'url' => 'https://api.example.com', 'method' => 'GET'],
        ];

        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/get-network-logs' => Http::response(['success' => true, 'logs' => $mockLogs], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $logs = $browser->getNetworkLogs();

        $this->assertIsArray($logs);
        $this->assertCount(1, $logs);
        $this->assertEquals('https://api.example.com', $logs[0]['url']);
    }

    /**
     * @test
     */
    public function close_sends_close_request_to_service(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/session/close' => Http::response(['success' => true], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $browser->close();

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/session/close') &&
                   $request['sessionId'] === $this->testRunId;
        });
    }

    /**
     * @test
     */
    public function close_can_be_called_multiple_times_safely(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/session/close' => Http::response(['success' => true], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $browser->close();
        $browser->close(); // Should not throw

        // Only one close request should be sent
        $closeRequests = Http::recorded(function ($request) {
            return str_contains($request->url(), '/session/close');
        });

        $this->assertCount(1, $closeRequests);
    }

    /**
     * @test
     */
    public function elementExists_returns_true_when_element_found(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/element-exists' => Http::response(['success' => true, 'exists' => true], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $exists = $browser->elementExists('.some-element');

        $this->assertTrue($exists);
    }

    /**
     * @test
     */
    public function elementExists_returns_false_when_element_not_found(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/element-exists' => Http::response(['success' => true, 'exists' => false], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $exists = $browser->elementExists('.missing-element');

        $this->assertFalse($exists);
    }

    /**
     * @test
     */
    public function getCurrentUrl_returns_url_from_response(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/get-url' => Http::response(['success' => true, 'url' => 'https://example.com/page'], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $url = $browser->getCurrentUrl();

        $this->assertEquals('https://example.com/page', $url);
    }

    /**
     * @test
     */
    public function select_sends_request_with_selector_and_value(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/select' => Http::response(['success' => true], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $browser->select('#country', 'US');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/select') &&
                   $request['selector'] === '#country' &&
                   $request['value'] === 'US';
        });
    }

    /**
     * @test
     */
    public function press_sends_request_with_key(): void
    {
        Http::fake([
            '*/session/create' => Http::response(['success' => true], 200),
            '*/press' => Http::response(['success' => true], 200),
        ]);

        $browser = new BrowserController($this->testRunId);
        $browser->press('Enter');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/press') &&
                   $request['key'] === 'Enter';
        });
    }

    /**
     * @test
     */
    public function isServiceAvailable_returns_true_when_service_healthy(): void
    {
        Http::fake([
            '*/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $result = BrowserController::isServiceAvailable();

        $this->assertTrue($result);
    }

    /**
     * @test
     */
    public function isServiceAvailable_returns_false_when_service_down(): void
    {
        Http::fake([
            '*/health' => Http::response(['error' => 'Service unavailable'], 503),
        ]);

        $result = BrowserController::isServiceAvailable();

        $this->assertFalse($result);
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
