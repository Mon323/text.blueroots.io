<?php

namespace Tests\Unit\Services\E2E;

use PHPUnit\Framework\TestCase;

/**
 * TDD RED PHASE: Failing tests for E2ETestInterface and BaseTest
 *
 * These tests define the expected behavior of the BaseTest abstract class
 * and will fail until the implementation is complete.
 */
class BaseTestTest extends TestCase
{
    /**
     * A concrete test class that extends BaseTest for testing purposes.
     * This will be created once BaseTest is implemented.
     */
    private function createConcreteTest(
        string $name = 'Concrete Test',
        string $description = 'A test for testing',
        ?int $timeout = null,
        ?bool $canRunInParallel = null,
        ?\Closure $executeCallback = null
    ): object {
        // This will use the real BaseTest class once implemented
        $baseTestClass = 'App\Services\E2E\Tests\BaseTest';

        return new class($name, $description, $timeout, $canRunInParallel, $executeCallback) extends \stdClass {
            private string $name;
            private string $description;
            private ?int $timeout;
            private ?bool $canRunInParallel;
            private ?\Closure $executeCallback;

            public function __construct(
                string $name,
                string $description,
                ?int $timeout,
                ?bool $canRunInParallel,
                ?\Closure $executeCallback
            ) {
                $this->name = $name;
                $this->description = $description;
                $this->timeout = $timeout;
                $this->canRunInParallel = $canRunInParallel;
                $this->executeCallback = $executeCallback;
            }

            public function getName(): string { return $this->name; }
            public function getDescription(): string { return $this->description; }
            public function getTimeout(): int { return $this->timeout ?? 300; }
            public function canRunInParallel(): bool { return $this->canRunInParallel ?? true; }
        };
    }

    // =====================================================
    // Interface Existence Tests
    // =====================================================

    /** @test */
    public function e2e_test_interface_exists(): void
    {
        $this->assertTrue(
            interface_exists('App\Services\E2E\Tests\E2ETestInterface'),
            'E2ETestInterface should exist at App\Services\E2E\Tests\E2ETestInterface'
        );
    }

    /** @test */
    public function e2e_test_interface_has_run_method(): void
    {
        $this->assertTrue(
            interface_exists('App\Services\E2E\Tests\E2ETestInterface'),
            'E2ETestInterface should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\E2ETestInterface');
        $this->assertTrue(
            $reflection->hasMethod('run'),
            'E2ETestInterface should have run() method'
        );

        $method = $reflection->getMethod('run');
        $params = $method->getParameters();
        $this->assertCount(1, $params, 'run() should accept 1 parameter');
        $this->assertEquals('browser', $params[0]->getName(), 'run() parameter should be named "browser"');
    }

    /** @test */
    public function e2e_test_interface_has_get_name_method(): void
    {
        $this->assertTrue(
            interface_exists('App\Services\E2E\Tests\E2ETestInterface'),
            'E2ETestInterface should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\E2ETestInterface');
        $this->assertTrue(
            $reflection->hasMethod('getName'),
            'E2ETestInterface should have getName() method'
        );

        $method = $reflection->getMethod('getName');
        $returnType = $method->getReturnType();
        $this->assertNotNull($returnType, 'getName() should have return type');
        $this->assertEquals('string', $returnType->getName(), 'getName() should return string');
    }

    /** @test */
    public function e2e_test_interface_has_get_description_method(): void
    {
        $this->assertTrue(
            interface_exists('App\Services\E2E\Tests\E2ETestInterface'),
            'E2ETestInterface should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\E2ETestInterface');
        $this->assertTrue(
            $reflection->hasMethod('getDescription'),
            'E2ETestInterface should have getDescription() method'
        );

        $method = $reflection->getMethod('getDescription');
        $returnType = $method->getReturnType();
        $this->assertNotNull($returnType, 'getDescription() should have return type');
        $this->assertEquals('string', $returnType->getName(), 'getDescription() should return string');
    }

    /** @test */
    public function e2e_test_interface_has_get_timeout_method(): void
    {
        $this->assertTrue(
            interface_exists('App\Services\E2E\Tests\E2ETestInterface'),
            'E2ETestInterface should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\E2ETestInterface');
        $this->assertTrue(
            $reflection->hasMethod('getTimeout'),
            'E2ETestInterface should have getTimeout() method'
        );

        $method = $reflection->getMethod('getTimeout');
        $returnType = $method->getReturnType();
        $this->assertNotNull($returnType, 'getTimeout() should have return type');
        $this->assertEquals('int', $returnType->getName(), 'getTimeout() should return int');
    }

    /** @test */
    public function e2e_test_interface_has_can_run_in_parallel_method(): void
    {
        $this->assertTrue(
            interface_exists('App\Services\E2E\Tests\E2ETestInterface'),
            'E2ETestInterface should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\E2ETestInterface');
        $this->assertTrue(
            $reflection->hasMethod('canRunInParallel'),
            'E2ETestInterface should have canRunInParallel() method'
        );

        $method = $reflection->getMethod('canRunInParallel');
        $returnType = $method->getReturnType();
        $this->assertNotNull($returnType, 'canRunInParallel() should have return type');
        $this->assertEquals('bool', $returnType->getName(), 'canRunInParallel() should return bool');
    }

    // =====================================================
    // BaseTest Class Tests
    // =====================================================

    /** @test */
    public function base_test_class_exists(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist at App\Services\E2E\Tests\BaseTest'
        );
    }

    /** @test */
    public function base_test_is_abstract(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\BaseTest');
        $this->assertTrue(
            $reflection->isAbstract(),
            'BaseTest should be abstract'
        );
    }

    /** @test */
    public function base_test_implements_e2e_test_interface(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $this->assertTrue(
            interface_exists('App\Services\E2E\Tests\E2ETestInterface'),
            'E2ETestInterface should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\BaseTest');
        $this->assertTrue(
            $reflection->implementsInterface('App\Services\E2E\Tests\E2ETestInterface'),
            'BaseTest should implement E2ETestInterface'
        );
    }

    /** @test */
    public function base_test_has_abstract_execute_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\BaseTest');
        $this->assertTrue(
            $reflection->hasMethod('execute'),
            'BaseTest should have execute() method'
        );

        $method = $reflection->getMethod('execute');
        $this->assertTrue(
            $method->isAbstract(),
            'execute() should be abstract'
        );
    }

    /** @test */
    public function base_test_default_timeout_is_300_seconds(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        // Create a concrete implementation to test default timeout
        $test = $this->createConcreteTestClass();

        $this->assertEquals(
            300,
            $test->getTimeout(),
            'Default timeout should be 300 seconds'
        );
    }

    /** @test */
    public function base_test_default_can_run_in_parallel_is_true(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        // Create a concrete implementation to test default parallel setting
        $test = $this->createConcreteTestClass();

        $this->assertTrue(
            $test->canRunInParallel(),
            'Default canRunInParallel should be true'
        );
    }

    // =====================================================
    // run() Method Behavior Tests
    // =====================================================

    /** @test */
    public function run_calls_abstract_execute_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $this->assertTrue(
            class_exists('App\Services\E2E\BrowserController'),
            'BrowserController should exist'
        );

        $executeCalled = false;

        $test = $this->createConcreteTestClass(function($browser) use (&$executeCalled) {
            $executeCalled = true;
        });
        $browser = $this->createMockBrowser();

        $test->run($browser);

        $this->assertTrue(
            $executeCalled,
            'run() should call the abstract execute() method'
        );
    }

    /** @test */
    public function run_returns_test_result(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $this->assertTrue(
            class_exists('App\Services\E2E\TestResult'),
            'TestResult should exist'
        );

        $test = $this->createConcreteTestClass(function($browser) {
            // Successful execution
        });

        $browser = $this->createMockBrowser();

        $result = $test->run($browser);

        $this->assertInstanceOf(
            'App\Services\E2E\TestResult',
            $result,
            'run() should return a TestResult instance'
        );
    }

    /** @test */
    public function run_marks_result_as_passed_on_success(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $test = $this->createConcreteTestClass(function($browser) {
            // Successful execution - no exception
        });

        $browser = $this->createMockBrowser();

        $result = $test->run($browser);

        $this->assertEquals(
            'passed',
            $result->status,
            'run() should mark result as passed when execute() succeeds'
        );
    }

    /** @test */
    public function run_catches_exceptions_and_marks_as_failed(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $test = $this->createConcreteTestClass(function($browser) {
            throw new \Exception('Test failure message');
        });

        $browser = $this->createMockBrowser();

        $result = $test->run($browser);

        $this->assertEquals(
            'failed',
            $result->status,
            'run() should mark result as failed when execute() throws exception'
        );

        $this->assertEquals(
            'Test failure message',
            $result->errorMessage,
            'run() should capture the exception message'
        );
    }

    /** @test */
    public function run_captures_failure_screenshot_on_exception(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $this->assertTrue(
            class_exists('App\Services\E2E\BrowserController'),
            'BrowserController should exist'
        );

        $screenshotCaptured = false;

        $test = $this->createConcreteTestClass(function($browser) {
            throw new \Exception('Failure');
        });

        // Create a mock browser that tracks screenshot calls
        $browser = $this->createMockBrowserWithScreenshotTracking($screenshotCaptured);

        $result = $test->run($browser);

        $this->assertTrue(
            $screenshotCaptured,
            'run() should capture screenshot on failure'
        );

        $this->assertNotNull(
            $result->screenshotPath,
            'run() should attach screenshot path to result on failure'
        );
    }

    /** @test */
    public function run_measures_duration_correctly(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $test = $this->createConcreteTestClass(function($browser) {
            // Simulate some work - sleep for 100ms
            usleep(100000);
        });

        $browser = $this->createMockBrowser();

        $result = $test->run($browser);

        $this->assertGreaterThan(
            0.09, // At least 90ms
            $result->durationSeconds,
            'run() should measure duration accurately'
        );

        $this->assertLessThan(
            1.0, // Less than 1 second
            $result->durationSeconds,
            'run() should not report excessive duration'
        );
    }

    /** @test */
    public function run_attaches_console_logs_on_failure(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $test = $this->createConcreteTestClass(function($browser) {
            throw new \Exception('Failure');
        });

        // Create a mock browser that returns console logs
        $browser = $this->createMockBrowserWithLogs(
            consoleLogs: ['console.error: Something went wrong'],
            networkLogs: []
        );

        $result = $test->run($browser);

        $this->assertEquals(
            ['console.error: Something went wrong'],
            $result->consoleLogs,
            'run() should attach console logs to result on failure'
        );
    }

    /** @test */
    public function run_attaches_network_logs_on_failure(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $test = $this->createConcreteTestClass(function($browser) {
            throw new \Exception('Failure');
        });

        // Create a mock browser that returns network logs
        $browser = $this->createMockBrowserWithLogs(
            consoleLogs: [],
            networkLogs: ['POST /api/login 500 Internal Server Error']
        );

        $result = $test->run($browser);

        $this->assertEquals(
            ['POST /api/login 500 Internal Server Error'],
            $result->networkLogs,
            'run() should attach network logs to result on failure'
        );
    }

    // =====================================================
    // loginAsTestCustomer() Helper Tests
    // =====================================================

    /** @test */
    public function login_as_test_customer_uses_config_credentials(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $this->assertTrue(
            class_exists('App\Services\E2E\ConfigLoader'),
            'ConfigLoader should exist'
        );

        // This test verifies that loginAsTestCustomer() uses ConfigLoader
        // to get test_account.email and test_account.password

        $emailUsed = null;
        $passwordUsed = null;

        $test = $this->createConcreteTestClassWithLoginTracking(
            $emailUsed,
            $passwordUsed
        );

        // Set test config to avoid needing Laravel's base_path()
        $test->setConfig([
            'base_url' => 'https://test.example.com',
            'test_account' => [
                'email' => 'test@example.com',
                'password' => 'testpassword123',
            ],
        ]);

        $browser = $this->createMockBrowserThatTracksCredentials($emailUsed, $passwordUsed);

        // Call the protected loginAsTestCustomer method via reflection or
        // by having the execute() method call it
        $test->run($browser);

        // Verify credentials came from config
        $this->assertNotNull(
            $emailUsed,
            'loginAsTestCustomer() should use email from config'
        );

        $this->assertNotNull(
            $passwordUsed,
            'loginAsTestCustomer() should use password from config'
        );
    }

    /** @test */
    public function base_test_has_protected_login_as_test_customer_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\Tests\BaseTest'),
            'BaseTest should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\Tests\BaseTest');
        $this->assertTrue(
            $reflection->hasMethod('loginAsTestCustomer'),
            'BaseTest should have loginAsTestCustomer() method'
        );

        $method = $reflection->getMethod('loginAsTestCustomer');
        $this->assertTrue(
            $method->isProtected(),
            'loginAsTestCustomer() should be protected'
        );
    }

    // =====================================================
    // Helper Methods for Creating Test Fixtures
    // =====================================================

    /**
     * Create a concrete test class instance that extends BaseTest.
     * Returns the instance directly.
     */
    private function createConcreteTestClass(?\Closure $executeCallback = null): object
    {
        // This is a placeholder that will fail until BaseTest exists.
        // Once BaseTest is implemented, we'll create actual anonymous classes.

        if (!class_exists('App\Services\E2E\Tests\BaseTest')) {
            $this->fail('BaseTest class does not exist yet');
        }

        // Create anonymous class extending BaseTest
        $callback = $executeCallback ?? function($browser) { /* success */ };

        // Return the instance directly (anonymous classes can't be easily re-instantiated)
        return new class($callback) extends \App\Services\E2E\Tests\BaseTest {
            private \Closure $callback;

            public function __construct(\Closure $callback)
            {
                $this->callback = $callback;
                parent::__construct();
            }

            public function getName(): string
            {
                return 'Concrete Test';
            }

            public function getDescription(): string
            {
                return 'A test for testing';
            }

            public function execute(\App\Services\E2E\BrowserController $browser): void
            {
                ($this->callback)($browser);
            }
        };
    }

    /**
     * Create a concrete test class instance that tracks login calls.
     */
    private function createConcreteTestClassWithLoginTracking(&$emailUsed, &$passwordUsed): object
    {
        if (!class_exists('App\Services\E2E\Tests\BaseTest')) {
            $this->fail('BaseTest class does not exist yet');
        }

        return new class($emailUsed, $passwordUsed) extends \App\Services\E2E\Tests\BaseTest {
            private $emailRef;
            private $passwordRef;

            public function __construct(&$emailRef, &$passwordRef)
            {
                $this->emailRef = &$emailRef;
                $this->passwordRef = &$passwordRef;
                parent::__construct();
            }

            public function getName(): string
            {
                return 'Login Tracking Test';
            }

            public function getDescription(): string
            {
                return 'Test that tracks login calls';
            }

            public function execute(\App\Services\E2E\BrowserController $browser): void
            {
                $this->loginAsTestCustomer($browser);
            }
        };
    }

    /**
     * Create a mock BrowserController.
     */
    private function createMockBrowser(): object
    {
        if (!class_exists('App\Services\E2E\BrowserController')) {
            $this->fail('BrowserController class does not exist yet');
        }

        return $this->createMock('App\Services\E2E\BrowserController');
    }

    /**
     * Create a mock BrowserController that tracks screenshot calls.
     */
    private function createMockBrowserWithScreenshotTracking(bool &$screenshotCaptured): object
    {
        if (!class_exists('App\Services\E2E\BrowserController')) {
            $this->fail('BrowserController class does not exist yet');
        }

        $mock = $this->createMock('App\Services\E2E\BrowserController');
        $mock->method('screenshot')
            ->willReturnCallback(function($filename) use (&$screenshotCaptured) {
                $screenshotCaptured = true;
                return '/tmp/test-screenshot.png';
            });
        $mock->method('getConsoleLogs')->willReturn([]);
        $mock->method('getNetworkLogs')->willReturn([]);

        return $mock;
    }

    /**
     * Create a mock BrowserController with predefined logs.
     */
    private function createMockBrowserWithLogs(array $consoleLogs, array $networkLogs): object
    {
        if (!class_exists('App\Services\E2E\BrowserController')) {
            $this->fail('BrowserController class does not exist yet');
        }

        $mock = $this->createMock('App\Services\E2E\BrowserController');
        $mock->method('screenshot')->willReturn('/tmp/test-screenshot.png');
        $mock->method('getConsoleLogs')->willReturn($consoleLogs);
        $mock->method('getNetworkLogs')->willReturn($networkLogs);

        return $mock;
    }

    /**
     * Create a mock BrowserController that tracks credentials.
     */
    private function createMockBrowserThatTracksCredentials(&$emailUsed, &$passwordUsed): object
    {
        if (!class_exists('App\Services\E2E\BrowserController')) {
            $this->fail('BrowserController class does not exist yet');
        }

        $mock = $this->createMock('App\Services\E2E\BrowserController');
        $mock->method('fill')
            ->willReturnCallback(function($selector, $value) use (&$emailUsed, &$passwordUsed) {
                if (str_contains($selector, 'email')) {
                    $emailUsed = $value;
                }
                if (str_contains($selector, 'password')) {
                    $passwordUsed = $value;
                }
            });
        // void methods - don't set willReturn for void return types
        $mock->method('navigate');
        $mock->method('click');
        $mock->method('waitForSelector')->willReturn(true);

        return $mock;
    }
}
