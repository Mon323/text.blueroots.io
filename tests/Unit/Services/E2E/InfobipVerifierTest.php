<?php

namespace Tests\Unit\Services\E2E;

use Tests\TestCase;
use App\Services\E2E\InfobipVerifier;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;
use Illuminate\Http\Client\Request;

/**
 * Unit tests for InfobipVerifier class
 *
 * TDD RED PHASE: These tests are written BEFORE the full implementation.
 * They should all FAIL until InfobipVerifier is properly implemented.
 * The current stub returns mock "delivered" status for all messages without
 * actually calling the Infobip API.
 *
 * @see thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan.md (Task 3.2)
 */
class InfobipVerifierTest extends TestCase
{
    /**
     * Infobip API credentials for testing
     */
    protected string $testApiKey = 'test-api-key-12345';
    protected string $testBaseUrl = 'https://api.infobip.com';

    /**
     * Set up test environment
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Set up test configuration for Infobip API
        Config::set('services.infobip.api_key', $this->testApiKey);
        Config::set('services.infobip.base_url', $this->testBaseUrl);

        // Prevent actual HTTP calls
        Http::preventStrayRequests();
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        Http::preventStrayRequests();
        parent::tearDown();
    }

    // =========================================================================
    // Test: Constructor and Configuration
    // =========================================================================

    /** @test */
    public function test_constructor_loads_api_key_from_config()
    {
        // Arrange
        Config::set('services.infobip.api_key', 'my-custom-api-key');

        // Act
        $verifier = new InfobipVerifier();

        // Assert - Using reflection to check private property
        $reflection = new \ReflectionClass($verifier);
        $property = $reflection->getProperty('apiKey');
        $property->setAccessible(true);

        $this->assertEquals('my-custom-api-key', $property->getValue($verifier));
    }

    /** @test */
    public function test_constructor_loads_base_url_from_config()
    {
        // Arrange
        Config::set('services.infobip.base_url', 'https://custom.infobip.com');

        // Act
        $verifier = new InfobipVerifier();

        // Assert - Using reflection to check private property
        $reflection = new \ReflectionClass($verifier);
        $property = $reflection->getProperty('apiBaseUrl');
        $property->setAccessible(true);

        $this->assertEquals('https://custom.infobip.com', $property->getValue($verifier));
    }

    /** @test */
    public function test_constructor_uses_default_base_url_when_not_configured()
    {
        // Arrange
        Config::set('services.infobip.base_url', null);

        // Act
        $verifier = new InfobipVerifier();

        // Assert - Should default to https://api.infobip.com
        $reflection = new \ReflectionClass($verifier);
        $property = $reflection->getProperty('apiBaseUrl');
        $property->setAccessible(true);

        $this->assertEquals('https://api.infobip.com', $property->getValue($verifier));
    }

    // =========================================================================
    // Test: getMessageStatus() - API Call and Response Parsing
    // =========================================================================

    /** @test */
    public function test_get_message_status_calls_correct_api_endpoint()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [
                    [
                        'messageId' => $messageId,
                        'status' => ['groupName' => 'DELIVERED'],
                    ],
                ],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert - Verify correct endpoint was called
        Http::assertSent(function (Request $request) use ($messageId) {
            return $request->url() === "{$this->testBaseUrl}/sms/1/logs?messageId={$messageId}&limit=1";
        });
    }

    /** @test */
    public function test_get_message_status_sends_api_key_in_authorization_header()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [
                    [
                        'messageId' => $messageId,
                        'status' => ['groupName' => 'DELIVERED'],
                    ],
                ],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $verifier->getMessageStatus($messageId);

        // Assert - Verify Authorization header contains API key
        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Authorization', "App {$this->testApiKey}");
        });
    }

    /** @test */
    public function test_get_message_status_returns_delivered_for_delivered_message()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [
                    [
                        'messageId' => $messageId,
                        'status' => ['groupName' => 'DELIVERED'],
                    ],
                ],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertEquals('delivered', $status);
    }

    /** @test */
    public function test_get_message_status_returns_sent_for_sent_message()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [
                    [
                        'messageId' => $messageId,
                        'status' => ['groupName' => 'SENT'],
                    ],
                ],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertEquals('sent', $status);
    }

    /** @test */
    public function test_get_message_status_returns_failed_for_failed_message()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [
                    [
                        'messageId' => $messageId,
                        'status' => ['groupName' => 'REJECTED'],
                    ],
                ],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertEquals('rejected', $status);
    }

    /** @test */
    public function test_get_message_status_returns_null_for_pending_message()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [
                    [
                        'messageId' => $messageId,
                        'status' => ['groupName' => 'PENDING'],
                    ],
                ],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertNull($status);
    }

    /** @test */
    public function test_get_message_status_returns_null_for_empty_results()
    {
        // Arrange
        $messageId = 'MSG-NONEXISTENT';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertNull($status);
    }

    /** @test */
    public function test_get_message_status_returns_null_on_api_error()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'requestError' => [
                    'serviceException' => [
                        'messageId' => 'UNAUTHORIZED',
                        'text' => 'Invalid API key',
                    ],
                ],
            ], 401),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertNull($status);
    }

    /** @test */
    public function test_get_message_status_returns_null_on_connection_exception()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timeout');
            },
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertNull($status);
    }

    /** @test */
    public function test_get_message_status_logs_error_on_api_failure()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([], 500),
        ]);

        Log::shouldReceive('error')
            ->once()
            ->withArgs(function ($message) {
                return strpos($message, '[E2E InfobipVerifier]') !== false;
            });

        $verifier = new InfobipVerifier();

        // Act
        $verifier->getMessageStatus($messageId);

        // Assert - handled by Log::shouldReceive
    }

    /** @test */
    public function test_get_message_status_normalizes_status_to_lowercase()
    {
        // Arrange
        $messageId = 'MSG-12345-ABCDE';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [
                    [
                        'messageId' => $messageId,
                        'status' => ['groupName' => 'DELIVERED'], // Uppercase from API
                    ],
                ],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert - should be lowercase
        $this->assertEquals('delivered', $status);
        $this->assertNotEquals('DELIVERED', $status);
    }

    // =========================================================================
    // Test: waitForDelivery() - Polling and Results
    // =========================================================================

    /** @test */
    public function test_wait_for_delivery_returns_array_mapping_message_id_to_status()
    {
        // Arrange
        $messageIds = ['MSG-001', 'MSG-002', 'MSG-003'];

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::sequence()
                ->push(['results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]]], 200)
                ->push(['results' => [['messageId' => 'MSG-002', 'status' => ['groupName' => 'SENT']]]], 200)
                ->push(['results' => [['messageId' => 'MSG-003', 'status' => ['groupName' => 'DELIVERED']]]], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 60);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('MSG-001', $result);
        $this->assertArrayHasKey('MSG-002', $result);
        $this->assertArrayHasKey('MSG-003', $result);
        $this->assertEquals('delivered', $result['MSG-001']);
        $this->assertEquals('sent', $result['MSG-002']);
        $this->assertEquals('delivered', $result['MSG-003']);
    }

    /** @test */
    public function test_wait_for_delivery_returns_all_statuses_when_all_delivered()
    {
        // Arrange
        $messageIds = ['MSG-001', 'MSG-002'];

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [
                    ['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']],
                ],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 60);

        // Assert - should have entries for all message IDs
        $this->assertCount(2, $result);
    }

    /** @test */
    public function test_wait_for_delivery_polls_until_all_messages_have_status()
    {
        // Arrange
        $messageIds = ['MSG-001', 'MSG-002'];
        $pollCount = 0;

        Http::fake(function (Request $request) use (&$pollCount) {
            $pollCount++;
            // First poll: MSG-001 pending, MSG-002 pending
            // Second poll: MSG-001 delivered, MSG-002 pending
            // Third poll: MSG-001 delivered, MSG-002 delivered
            if ($pollCount <= 2) {
                if (strpos($request->url(), 'MSG-001') !== false) {
                    return Http::response([
                        'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => $pollCount >= 2 ? 'DELIVERED' : 'PENDING']]],
                    ], 200);
                } else {
                    return Http::response([
                        'results' => [['messageId' => 'MSG-002', 'status' => ['groupName' => 'PENDING']]],
                    ], 200);
                }
            }
            return Http::response([
                'results' => [['messageId' => 'MSG-002', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 60);

        // Assert - Should have polled multiple times
        $this->assertGreaterThan(2, $pollCount);
    }

    /** @test */
    public function test_wait_for_delivery_respects_max_wait_timeout()
    {
        // Arrange
        $messageIds = ['MSG-001'];
        $maxWaitSeconds = 2; // Very short timeout for testing

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'PENDING']]],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $startTime = time();
        $result = $verifier->waitForDelivery($messageIds, $maxWaitSeconds);
        $elapsed = time() - $startTime;

        // Assert - Should not wait longer than max wait + some buffer for execution
        $this->assertLessThanOrEqual($maxWaitSeconds + 6, $elapsed); // Allow for 1 poll interval + overhead
    }

    /** @test */
    public function test_wait_for_delivery_returns_partial_results_on_timeout()
    {
        // Arrange
        $messageIds = ['MSG-001', 'MSG-002'];
        $maxWaitSeconds = 1;

        Http::fake(function (Request $request) {
            if (strpos($request->url(), 'MSG-001') !== false) {
                return Http::response([
                    'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
                ], 200);
            }
            // MSG-002 stays pending forever
            return Http::response([
                'results' => [['messageId' => 'MSG-002', 'status' => ['groupName' => 'PENDING']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, $maxWaitSeconds);

        // Assert - Should have MSG-001 status but not MSG-002 (since it never got non-pending status)
        $this->assertArrayHasKey('MSG-001', $result);
        $this->assertEquals('delivered', $result['MSG-001']);
        // MSG-002 should either be missing or not have a final status
    }

    /** @test */
    public function test_wait_for_delivery_uses_default_poll_interval_of_5_seconds()
    {
        // Arrange
        $messageIds = ['MSG-001'];
        $callTimes = [];

        Http::fake(function () use (&$callTimes) {
            $callTimes[] = microtime(true);
            if (count($callTimes) >= 2) {
                return Http::response([
                    'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
                ], 200);
            }
            return Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'PENDING']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $verifier->waitForDelivery($messageIds, 30);

        // Assert - Should have at least 5 second gap between calls (with some tolerance)
        if (count($callTimes) >= 2) {
            $gap = $callTimes[1] - $callTimes[0];
            $this->assertGreaterThanOrEqual(4.5, $gap); // Allow 0.5s tolerance
            $this->assertLessThanOrEqual(6.0, $gap); // Should not be much more than 5s
        }
    }

    /** @test */
    public function test_wait_for_delivery_accepts_custom_poll_interval()
    {
        // Arrange
        $messageIds = ['MSG-001'];
        $customInterval = 2; // 2 seconds
        $callTimes = [];

        Http::fake(function () use (&$callTimes) {
            $callTimes[] = microtime(true);
            if (count($callTimes) >= 2) {
                return Http::response([
                    'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
                ], 200);
            }
            return Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'PENDING']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act - Pass custom poll interval (requires method signature to support this)
        $verifier->waitForDelivery($messageIds, 30, $customInterval);

        // Assert - Gap should be around custom interval
        if (count($callTimes) >= 2) {
            $gap = $callTimes[1] - $callTimes[0];
            $this->assertGreaterThanOrEqual(1.5, $gap);
            $this->assertLessThanOrEqual(3.0, $gap);
        }
    }

    /** @test */
    public function test_wait_for_delivery_skips_already_delivered_messages_in_subsequent_polls()
    {
        // Arrange
        $messageIds = ['MSG-001', 'MSG-002'];
        $apiCallsForMsg001 = 0;

        Http::fake(function (Request $request) use (&$apiCallsForMsg001) {
            if (strpos($request->url(), 'MSG-001') !== false) {
                $apiCallsForMsg001++;
                return Http::response([
                    'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
                ], 200);
            }
            // MSG-002 becomes delivered on 3rd call
            static $msg002Calls = 0;
            $msg002Calls++;
            return Http::response([
                'results' => [['messageId' => 'MSG-002', 'status' => ['groupName' => $msg002Calls >= 3 ? 'DELIVERED' : 'PENDING']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $verifier->waitForDelivery($messageIds, 60);

        // Assert - MSG-001 should only be called once (not polled again after delivered)
        $this->assertEquals(1, $apiCallsForMsg001);
    }

    /** @test */
    public function test_wait_for_delivery_logs_polling_progress()
    {
        // Arrange
        $messageIds = ['MSG-001'];

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200),
        ]);

        // Expect info log for starting wait
        Log::shouldReceive('info')
            ->atLeast()
            ->once()
            ->withArgs(function ($message) {
                return strpos($message, '[E2E InfobipVerifier]') !== false;
            });

        // Allow debug logs
        Log::shouldReceive('debug')->zeroOrMoreTimes();
        Log::shouldReceive('warning')->zeroOrMoreTimes();

        $verifier = new InfobipVerifier();

        // Act
        $verifier->waitForDelivery($messageIds, 60);

        // Assert - handled by Log::shouldReceive
    }

    /** @test */
    public function test_wait_for_delivery_logs_when_all_dlrs_received()
    {
        // Arrange
        $messageIds = ['MSG-001'];

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200),
        ]);

        Log::shouldReceive('info')
            ->atLeast()
            ->once()
            ->withArgs(function ($message) {
                return strpos($message, 'All DLRs received') !== false ||
                       strpos($message, 'InfobipVerifier') !== false;
            });

        Log::shouldReceive('debug')->zeroOrMoreTimes();
        Log::shouldReceive('warning')->zeroOrMoreTimes();

        $verifier = new InfobipVerifier();

        // Act
        $verifier->waitForDelivery($messageIds, 60);
    }

    /** @test */
    public function test_wait_for_delivery_logs_warning_on_timeout()
    {
        // Arrange
        $messageIds = ['MSG-001'];

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'PENDING']]],
            ], 200),
        ]);

        Log::shouldReceive('warning')
            ->atLeast()
            ->once()
            ->withArgs(function ($message) {
                return strpos($message, 'Timeout') !== false ||
                       strpos($message, 'timeout') !== false ||
                       strpos($message, 'InfobipVerifier') !== false;
            });

        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('debug')->zeroOrMoreTimes();

        $verifier = new InfobipVerifier();

        // Act
        $verifier->waitForDelivery($messageIds, 1); // 1 second timeout
    }

    // =========================================================================
    // Test: waitForDelivery() - Edge Cases
    // =========================================================================

    /** @test */
    public function test_wait_for_delivery_handles_empty_message_ids_array()
    {
        // Arrange
        $messageIds = [];
        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 60);

        // Assert
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    /** @test */
    public function test_wait_for_delivery_handles_single_message_id()
    {
        // Arrange
        $messageIds = ['MSG-001'];

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 60);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals('delivered', $result['MSG-001']);
    }

    /** @test */
    public function test_wait_for_delivery_handles_large_number_of_messages()
    {
        // Arrange
        $messageIds = array_map(fn($i) => "MSG-{$i}", range(1, 100));

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => function (Request $request) {
                // Extract message ID from URL
                preg_match('/messageId=(MSG-\d+)/', $request->url(), $matches);
                $msgId = $matches[1] ?? 'MSG-UNKNOWN';
                return Http::response([
                    'results' => [['messageId' => $msgId, 'status' => ['groupName' => 'DELIVERED']]],
                ], 200);
            },
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 120);

        // Assert
        $this->assertCount(100, $result);
    }

    /** @test */
    public function test_wait_for_delivery_handles_mixed_status_results()
    {
        // Arrange
        $messageIds = ['MSG-001', 'MSG-002', 'MSG-003'];

        Http::fake(function (Request $request) {
            if (strpos($request->url(), 'MSG-001') !== false) {
                return Http::response([
                    'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
                ], 200);
            }
            if (strpos($request->url(), 'MSG-002') !== false) {
                return Http::response([
                    'results' => [['messageId' => 'MSG-002', 'status' => ['groupName' => 'REJECTED']]],
                ], 200);
            }
            return Http::response([
                'results' => [['messageId' => 'MSG-003', 'status' => ['groupName' => 'UNDELIVERABLE']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 60);

        // Assert
        $this->assertEquals('delivered', $result['MSG-001']);
        $this->assertEquals('rejected', $result['MSG-002']);
        $this->assertEquals('undeliverable', $result['MSG-003']);
    }

    /** @test */
    public function test_wait_for_delivery_handles_api_failures_gracefully()
    {
        // Arrange
        $messageIds = ['MSG-001', 'MSG-002'];
        $callCount = 0;

        Http::fake(function (Request $request) use (&$callCount) {
            $callCount++;
            if (strpos($request->url(), 'MSG-001') !== false) {
                // MSG-001 always fails
                return Http::response(['error' => 'Server error'], 500);
            }
            // MSG-002 works
            return Http::response([
                'results' => [['messageId' => 'MSG-002', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 10);

        // Assert - Should still return result for MSG-002
        $this->assertArrayHasKey('MSG-002', $result);
        $this->assertEquals('delivered', $result['MSG-002']);
    }

    // =========================================================================
    // Test: Status Mapping
    // =========================================================================

    /** @test */
    public function test_status_mapping_for_accepted_group()
    {
        // Arrange
        $messageId = 'MSG-001';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => $messageId, 'status' => ['groupName' => 'ACCEPTED']]],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert - ACCEPTED means message accepted but not yet delivered
        $this->assertNotNull($status);
        $this->assertEquals('accepted', $status);
    }

    /** @test */
    public function test_status_mapping_for_undeliverable_group()
    {
        // Arrange
        $messageId = 'MSG-001';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => $messageId, 'status' => ['groupName' => 'UNDELIVERABLE']]],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertEquals('undeliverable', $status);
    }

    /** @test */
    public function test_status_mapping_for_expired_group()
    {
        // Arrange
        $messageId = 'MSG-001';

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => $messageId, 'status' => ['groupName' => 'EXPIRED']]],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $status = $verifier->getMessageStatus($messageId);

        // Assert
        $this->assertEquals('expired', $status);
    }

    // =========================================================================
    // Test: Error Handling in waitForDelivery
    // =========================================================================

    /** @test */
    public function test_wait_for_delivery_continues_polling_after_individual_api_error()
    {
        // Arrange
        $messageIds = ['MSG-001'];
        $callCount = 0;

        Http::fake(function () use (&$callCount) {
            $callCount++;
            // First call fails, second succeeds
            if ($callCount === 1) {
                return Http::response(['error' => 'Temporary error'], 503);
            }
            return Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 30);

        // Assert - Should have eventually gotten the delivered status
        $this->assertArrayHasKey('MSG-001', $result);
        $this->assertEquals('delivered', $result['MSG-001']);
        $this->assertGreaterThan(1, $callCount);
    }

    /** @test */
    public function test_wait_for_delivery_handles_rate_limiting()
    {
        // Arrange
        $messageIds = ['MSG-001'];
        $callCount = 0;

        Http::fake(function () use (&$callCount) {
            $callCount++;
            // First two calls rate limited
            if ($callCount <= 2) {
                return Http::response([
                    'requestError' => ['serviceException' => ['messageId' => 'TOO_MANY_REQUESTS']],
                ], 429);
            }
            return Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 60);

        // Assert - Should handle rate limiting gracefully
        $this->assertArrayHasKey('MSG-001', $result);
    }

    // =========================================================================
    // Test: Integration with Log Facade
    // =========================================================================

    /** @test */
    public function test_logs_debug_message_for_each_status_update()
    {
        // Arrange
        $messageIds = ['MSG-001'];

        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200),
        ]);

        Log::shouldReceive('debug')
            ->atLeast()
            ->once()
            ->withArgs(function ($message) {
                return strpos($message, 'MSG-001') !== false &&
                       strpos($message, 'delivered') !== false;
            });

        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('warning')->zeroOrMoreTimes();

        $verifier = new InfobipVerifier();

        // Act
        $verifier->waitForDelivery($messageIds, 60);
    }

    // =========================================================================
    // RED PHASE VALIDATION: Current stub should fail these tests
    // =========================================================================

    /**
     * @test
     *
     * This test explicitly validates that the current stub implementation
     * is insufficient and needs to be replaced with real API calls.
     */
    public function test_stub_verification_api_is_actually_called()
    {
        // Arrange
        $messageIds = ['MSG-001'];

        // Set up a fake that will track if it was called
        Http::fake([
            "{$this->testBaseUrl}/sms/1/logs*" => Http::response([
                'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
            ], 200),
        ]);

        $verifier = new InfobipVerifier();

        // Act
        $verifier->waitForDelivery($messageIds, 60);

        // Assert - This test will FAIL if stub doesn't make actual API calls
        Http::assertSentCount(1);
    }

    /**
     * @test
     *
     * Current stub returns 'delivered' for all messages regardless of actual status.
     * This test verifies that the implementation actually checks message status.
     */
    public function test_stub_verification_different_statuses_returned()
    {
        // Arrange
        $messageIds = ['MSG-001', 'MSG-002'];

        Http::fake(function (Request $request) {
            if (strpos($request->url(), 'MSG-001') !== false) {
                return Http::response([
                    'results' => [['messageId' => 'MSG-001', 'status' => ['groupName' => 'DELIVERED']]],
                ], 200);
            }
            return Http::response([
                'results' => [['messageId' => 'MSG-002', 'status' => ['groupName' => 'REJECTED']]],
            ], 200);
        });

        $verifier = new InfobipVerifier();

        // Act
        $result = $verifier->waitForDelivery($messageIds, 60);

        // Assert - Current stub returns 'delivered' for both; real impl should differ
        $this->assertEquals('delivered', $result['MSG-001']);
        $this->assertEquals('rejected', $result['MSG-002']); // Stub will fail here
    }
}
