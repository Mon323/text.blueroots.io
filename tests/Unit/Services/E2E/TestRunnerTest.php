<?php

namespace Tests\Unit\Services\E2E;

use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

/**
 * TDD RED PHASE: Tests for TestRunner orchestrator
 *
 * TestRunner is responsible for:
 * - Registering all 5 test case classes (AuthFlowTest, CampaignCreationTest, etc.)
 * - Running tests sequentially by default
 * - Running tests in parallel when flag is set
 * - Filtering tests with --only parameter
 * - Creating TestRunResult with correct trigger type
 * - Marking test results as passed/failed correctly
 * - Capturing commit hash
 * - Providing available tests metadata via getAvailableTests()
 * - Progress output when verbose mode enabled
 *
 * Expected: All tests FAIL with "Class does not exist" until implementation is created.
 *
 * @see thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan-part2.md (Task 4.1)
 */
class TestRunnerTest extends TestCase
{
    // ========================================
    // Class Existence and Construction Tests
    // ========================================

    /** @test */
    public function test_runner_class_exists(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist at App\Services\E2E\TestRunner'
        );
    }

    /** @test */
    public function test_runner_can_be_instantiated(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $this->assertInstanceOf('App\Services\E2E\TestRunner', $runner);
    }

    /** @test */
    public function test_runner_has_config_property(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasProperty('config'),
            'TestRunner should have config property'
        );
    }

    /** @test */
    public function test_runner_has_tests_property(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasProperty('tests'),
            'TestRunner should have tests property'
        );
    }

    /** @test */
    public function test_runner_has_parallel_property(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasProperty('parallel'),
            'TestRunner should have parallel property'
        );
    }

    /** @test */
    public function test_runner_has_verbose_property(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasProperty('verbose'),
            'TestRunner should have verbose property'
        );
    }

    // ========================================
    // registerTests() Method Tests
    // ========================================

    /** @test */
    public function test_runner_has_register_tests_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasMethod('registerTests'),
            'TestRunner should have registerTests() method'
        );
    }

    /** @test */
    public function register_tests_is_private_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('registerTests');
        $this->assertTrue(
            $method->isPrivate(),
            'registerTests() should be private'
        );
    }

    /** @test */
    public function register_tests_loads_all_five_test_case_classes(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        $this->assertCount(5, $tests, 'Should register exactly 5 test cases');
    }

    /** @test */
    public function register_tests_includes_auth_flow_test(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        $testNames = array_column($tests, 'name');
        $this->assertContains('Auth Flow Test', $testNames);
    }

    /** @test */
    public function register_tests_includes_campaign_creation_test(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        $testNames = array_column($tests, 'name');
        $this->assertContains('Campaign Creation Test', $testNames);
    }

    /** @test */
    public function register_tests_includes_message_sending_test(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        $testNames = array_column($tests, 'name');
        $this->assertContains('Message Sending Test', $testNames);
    }

    /** @test */
    public function register_tests_includes_sms_delivery_test(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        $testNames = array_column($tests, 'name');
        $this->assertContains('SMS Delivery Test', $testNames);
    }

    /** @test */
    public function register_tests_includes_dashboard_stats_test(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        $testNames = array_column($tests, 'name');
        $this->assertContains('Dashboard Stats Test', $testNames);
    }

    /** @test */
    public function register_tests_creates_instances_implementing_e2e_test_interface(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $this->assertTrue(
            interface_exists('App\Services\E2E\Tests\E2ETestInterface'),
            'E2ETestInterface should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // Use reflection to access private tests array
        $reflection = new \ReflectionClass($runner);
        $property = $reflection->getProperty('tests');
        $property->setAccessible(true);
        $tests = $property->getValue($runner);

        foreach ($tests as $test) {
            $this->assertInstanceOf(
                'App\Services\E2E\Tests\E2ETestInterface',
                $test,
                'All registered tests should implement E2ETestInterface'
            );
        }
    }

    // ========================================
    // run() Method Tests - Basic Execution
    // ========================================

    /** @test */
    public function test_runner_has_run_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasMethod('run'),
            'TestRunner should have run() method'
        );
    }

    /** @test */
    public function run_accepts_options_array_parameter(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('run');
        $params = $method->getParameters();

        // Should have options parameter with default value
        $this->assertCount(1, $params);
        $this->assertEquals('options', $params[0]->getName());
        $this->assertTrue($params[0]->isDefaultValueAvailable());
        $this->assertEquals([], $params[0]->getDefaultValue());
    }

    /** @test */
    public function run_returns_test_run_result_instance(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunResult'),
            'TestRunResult should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('run');
        $returnType = $method->getReturnType();

        $this->assertNotNull($returnType, 'run() should have return type');
        $this->assertEquals('App\Services\E2E\TestRunResult', $returnType->getName());
    }

    /** @test */
    public function run_creates_test_run_result_with_default_manual_trigger(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        $this->assertEquals('manual', $result->triggerType);
    }

    /** @test */
    public function run_creates_test_run_result_with_scheduled_trigger_when_specified(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run(['trigger_type' => 'scheduled']);

        $this->assertEquals('scheduled', $result->triggerType);
    }

    /** @test */
    public function run_creates_test_run_result_with_post_deploy_trigger_when_specified(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run(['trigger_type' => 'post-deploy']);

        $this->assertEquals('post-deploy', $result->triggerType);
    }

    /** @test */
    public function run_generates_unique_run_id(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result1 = $runner->run();
        $result2 = $runner->run();

        $this->assertNotEquals($result1->runId, $result2->runId);
    }

    /** @test */
    public function run_calls_complete_on_test_run_result(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        // complete() sets status and completedAt
        $this->assertNotEquals('running', $result->status);
        $this->assertNotNull($result->completedAt);
    }

    // ========================================
    // run() Method Tests - Test Execution
    // ========================================

    /** @test */
    public function run_executes_tests_sequentially_by_default(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // Use reflection to check parallel setting
        $reflection = new \ReflectionClass($runner);
        $property = $reflection->getProperty('parallel');
        $property->setAccessible(true);

        // Default should be false (sequential)
        $this->assertFalse($property->getValue($runner));
    }

    /** @test */
    public function run_adds_test_results_to_run_result(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        // Should have results for all 5 tests (or filtered tests)
        $this->assertNotEmpty($result->testResults);
    }

    /** @test */
    public function run_marks_test_results_as_passed_or_failed(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        foreach ($result->testResults as $testResult) {
            $this->assertContains(
                $testResult->status,
                ['passed', 'failed', 'error'],
                'Each test result should have a valid status'
            );
        }
    }

    /** @test */
    public function run_captures_duration_for_each_test(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        foreach ($result->testResults as $testResult) {
            $this->assertGreaterThanOrEqual(
                0,
                $testResult->durationSeconds,
                'Each test result should have a non-negative duration'
            );
        }
    }

    // ========================================
    // run() Method Tests - Filtering with --only
    // ========================================

    /** @test */
    public function run_filters_tests_with_only_parameter(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run(['only' => 'Auth']);

        // Should only run tests matching "Auth"
        $this->assertCount(1, $result->testResults);
        $this->assertStringContainsString('Auth', $result->testResults[0]->testName);
    }

    /** @test */
    public function run_only_filter_is_case_insensitive(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run(['only' => 'auth']);

        // Should match "Auth Flow Test" case-insensitively
        $this->assertCount(1, $result->testResults);
        $this->assertStringContainsStringIgnoringCase('auth', $result->testResults[0]->testName);
    }

    /** @test */
    public function run_only_filter_matches_partial_name(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run(['only' => 'Campaign']);

        // Should match "Campaign Creation Test"
        $this->assertCount(1, $result->testResults);
        $this->assertStringContainsString('Campaign', $result->testResults[0]->testName);
    }

    /** @test */
    public function run_throws_exception_when_no_tests_match_filter(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No tests found matching');

        $runner->run(['only' => 'NonExistentTestName']);
    }

    /** @test */
    public function run_only_filter_can_match_multiple_tests(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // "Test" should match all tests that have "Test" in their name
        $result = $runner->run(['only' => 'Test']);

        // All 5 tests should have "Test" in their name
        $this->assertGreaterThan(1, count($result->testResults));
    }

    // ========================================
    // run() Method Tests - Parallel Execution
    // ========================================

    /** @test */
    public function run_accepts_parallel_option(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // Should not throw
        $result = $runner->run(['parallel' => true]);

        $this->assertInstanceOf('App\Services\E2E\TestRunResult', $result);
    }

    /** @test */
    public function run_parallel_mode_separates_auth_tests(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        $result = $runner->run(['parallel' => true]);

        // Auth test cannot run in parallel (canRunInParallel() returns false)
        // Tests should still complete
        $this->assertNotEmpty($result->testResults);
    }

    /** @test */
    public function run_parallel_option_updates_internal_state(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // Run with parallel option
        $runner->run(['parallel' => true]);

        // Use reflection to verify parallel was set
        $reflection = new \ReflectionClass($runner);
        $property = $reflection->getProperty('parallel');
        $property->setAccessible(true);

        $this->assertTrue($property->getValue($runner));
    }

    // ========================================
    // run() Method Tests - Commit Hash
    // ========================================

    /** @test */
    public function run_captures_commit_hash(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        // Should attempt to capture git commit hash
        // May be null if not in git repo, but property should exist
        $this->assertTrue(property_exists($result, 'commitHash'));
    }

    /** @test */
    public function run_captures_valid_git_commit_hash_format(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        // If we're in a git repo, commit hash should be a valid SHA
        if ($result->commitHash !== null) {
            $this->assertMatchesRegularExpression(
                '/^[a-f0-9]{40}$/',
                $result->commitHash,
                'Commit hash should be a 40-character hex string'
            );
        } else {
            // Not in a git repo is acceptable
            $this->assertNull($result->commitHash);
        }
    }

    // ========================================
    // run() Method Tests - Verbose Mode
    // ========================================

    /** @test */
    public function run_accepts_verbose_option(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // Should not throw
        $result = $runner->run(['verbose' => true]);

        $this->assertInstanceOf('App\Services\E2E\TestRunResult', $result);
    }

    /** @test */
    public function run_verbose_option_updates_internal_state(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // Run with verbose option
        $runner->run(['verbose' => true]);

        // Use reflection to verify verbose was set
        $reflection = new \ReflectionClass($runner);
        $property = $reflection->getProperty('verbose');
        $property->setAccessible(true);

        $this->assertTrue($property->getValue($runner));
    }

    // ========================================
    // getAvailableTests() Method Tests
    // ========================================

    /** @test */
    public function test_runner_has_get_available_tests_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasMethod('getAvailableTests'),
            'TestRunner should have getAvailableTests() method'
        );
    }

    /** @test */
    public function get_available_tests_is_public_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('getAvailableTests');
        $this->assertTrue(
            $method->isPublic(),
            'getAvailableTests() should be public'
        );
    }

    /** @test */
    public function get_available_tests_returns_array(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        $this->assertIsArray($tests);
    }

    /** @test */
    public function get_available_tests_returns_test_metadata_with_name(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        foreach ($tests as $test) {
            $this->assertArrayHasKey('name', $test);
            $this->assertIsString($test['name']);
            $this->assertNotEmpty($test['name']);
        }
    }

    /** @test */
    public function get_available_tests_returns_test_metadata_with_description(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        foreach ($tests as $test) {
            $this->assertArrayHasKey('description', $test);
            $this->assertIsString($test['description']);
            $this->assertNotEmpty($test['description']);
        }
    }

    /** @test */
    public function get_available_tests_returns_test_metadata_with_timeout(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        foreach ($tests as $test) {
            $this->assertArrayHasKey('timeout', $test);
            $this->assertIsInt($test['timeout']);
            $this->assertGreaterThan(0, $test['timeout']);
        }
    }

    /** @test */
    public function get_available_tests_returns_test_metadata_with_parallel_flag(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        foreach ($tests as $test) {
            $this->assertArrayHasKey('parallel', $test);
            $this->assertIsBool($test['parallel']);
        }
    }

    /** @test */
    public function get_available_tests_auth_test_has_parallel_false(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $tests = $runner->getAvailableTests();

        $authTest = null;
        foreach ($tests as $test) {
            if (str_contains($test['name'], 'Auth')) {
                $authTest = $test;
                break;
            }
        }

        $this->assertNotNull($authTest, 'Auth Flow Test should be in available tests');
        $this->assertFalse($authTest['parallel'], 'Auth Flow Test should not run in parallel');
    }

    // ========================================
    // filterTests() Private Method Tests
    // ========================================

    /** @test */
    public function test_runner_has_filter_tests_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasMethod('filterTests'),
            'TestRunner should have filterTests() method'
        );
    }

    /** @test */
    public function filter_tests_is_private_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('filterTests');
        $this->assertTrue(
            $method->isPrivate(),
            'filterTests() should be private'
        );
    }

    /** @test */
    public function filter_tests_returns_empty_array_for_no_match(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        $reflection = new \ReflectionClass($runner);
        $method = $reflection->getMethod('filterTests');
        $method->setAccessible(true);

        $filtered = $method->invoke($runner, 'NonExistentName');

        $this->assertEmpty($filtered);
    }

    /** @test */
    public function filter_tests_returns_all_tests_when_null(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        $reflection = new \ReflectionClass($runner);
        $method = $reflection->getMethod('filterTests');
        $method->setAccessible(true);

        $filtered = $method->invoke($runner, null);

        $this->assertCount(5, $filtered);
    }

    // ========================================
    // getCommitHash() Private Method Tests
    // ========================================

    /** @test */
    public function test_runner_has_get_commit_hash_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasMethod('getCommitHash'),
            'TestRunner should have getCommitHash() method'
        );
    }

    /** @test */
    public function get_commit_hash_is_private_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('getCommitHash');
        $this->assertTrue(
            $method->isPrivate(),
            'getCommitHash() should be private'
        );
    }

    /** @test */
    public function get_commit_hash_returns_string_or_null(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        $reflection = new \ReflectionClass($runner);
        $method = $reflection->getMethod('getCommitHash');
        $method->setAccessible(true);

        $hash = $method->invoke($runner);

        $this->assertTrue(
            is_string($hash) || is_null($hash),
            'getCommitHash should return string or null'
        );
    }

    // ========================================
    // outputProgress() Private Method Tests
    // ========================================

    /** @test */
    public function test_runner_has_output_progress_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasMethod('outputProgress'),
            'TestRunner should have outputProgress() method'
        );
    }

    /** @test */
    public function output_progress_is_private_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('outputProgress');
        $this->assertTrue(
            $method->isPrivate(),
            'outputProgress() should be private'
        );
    }

    // ========================================
    // runTestsSequentially() Private Method Tests
    // ========================================

    /** @test */
    public function test_runner_has_run_tests_sequentially_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasMethod('runTestsSequentially'),
            'TestRunner should have runTestsSequentially() method'
        );
    }

    /** @test */
    public function run_tests_sequentially_is_private_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('runTestsSequentially');
        $this->assertTrue(
            $method->isPrivate(),
            'runTestsSequentially() should be private'
        );
    }

    // ========================================
    // runTestsInParallel() Private Method Tests
    // ========================================

    /** @test */
    public function test_runner_has_run_tests_in_parallel_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $this->assertTrue(
            $reflection->hasMethod('runTestsInParallel'),
            'TestRunner should have runTestsInParallel() method'
        );
    }

    /** @test */
    public function run_tests_in_parallel_is_private_method(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $reflection = new \ReflectionClass('App\Services\E2E\TestRunner');
        $method = $reflection->getMethod('runTestsInParallel');
        $this->assertTrue(
            $method->isPrivate(),
            'runTestsInParallel() should be private'
        );
    }

    // ========================================
    // Error Handling Tests
    // ========================================

    /** @test */
    public function run_handles_test_exception_gracefully(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // Run should not throw even if individual tests fail
        $result = $runner->run();

        // Should still return a result
        $this->assertInstanceOf('App\Services\E2E\TestRunResult', $result);
    }

    /** @test */
    public function run_continues_after_test_failure(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        // Even if first test fails, should attempt other tests
        $this->assertNotEmpty($result->testResults);
    }

    // ========================================
    // Integration Tests
    // ========================================

    /** @test */
    public function full_run_with_all_options(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        $result = $runner->run([
            'trigger_type' => 'post-deploy',
            'parallel' => false,
            'verbose' => false,
            'only' => null,
        ]);

        $this->assertInstanceOf('App\Services\E2E\TestRunResult', $result);
        $this->assertEquals('post-deploy', $result->triggerType);
        $this->assertNotEmpty($result->testResults);
    }

    /** @test */
    public function run_single_test_with_filter(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        $result = $runner->run([
            'only' => 'Dashboard',
        ]);

        $this->assertCount(1, $result->testResults);
        $this->assertStringContainsString('Dashboard', $result->testResults[0]->testName);
    }

    /** @test */
    public function result_status_reflects_test_outcomes(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        // Status should be 'passed', 'failed', or 'error' based on test results
        $this->assertContains($result->status, ['passed', 'failed', 'error']);
    }

    /** @test */
    public function result_counts_match_test_results(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run();

        $expectedPassed = count(array_filter($result->testResults, fn($r) => $r->status === 'passed'));
        $expectedFailed = count(array_filter($result->testResults, fn($r) => $r->status === 'failed'));

        $this->assertEquals($expectedPassed, $result->getPassedCount());
        $this->assertEquals($expectedFailed, $result->getFailedCount());
    }

    // ========================================
    // Browser Controller Integration Tests
    // ========================================

    /** @test */
    public function run_creates_browser_controller_with_run_id(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();
        $result = $runner->run(['only' => 'Auth']);

        // The browser controller should be created with the run ID
        // We verify indirectly by checking the result has a valid run ID
        $this->assertNotEmpty($result->runId);
    }

    /** @test */
    public function run_closes_browser_after_tests_complete(): void
    {
        $this->assertTrue(
            class_exists('App\Services\E2E\TestRunner'),
            'TestRunner should exist'
        );

        $runner = new \App\Services\E2E\TestRunner();

        // Should not throw - browser should be properly closed
        $result = $runner->run(['only' => 'Auth']);

        $this->assertNotNull($result->completedAt);
    }
}
