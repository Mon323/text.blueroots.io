<?php

namespace Tests\Unit\Services\E2E;

use App\Services\E2E\TestResult;
use App\Services\E2E\TestRunResult;
use Tests\TestCase;

/**
 * TDD RED PHASE: Tests for E2E Value Objects
 *
 * These tests define the expected behavior of TestResult and TestRunResult
 * value objects used in the E2E testing framework.
 *
 * Expected: All tests FAIL with "Class does not exist" errors until
 * the implementation is created.
 */
class ValueObjectsTest extends TestCase
{
    // ========================================
    // TestResult - Construction Tests
    // ========================================

    /** @test */
    public function test_result_can_be_constructed_with_test_name()
    {
        $result = new TestResult('Auth Flow Test');

        $this->assertInstanceOf(TestResult::class, $result);
        $this->assertEquals('Auth Flow Test', $result->testName);
    }

    /** @test */
    public function test_result_has_running_status_on_construction()
    {
        $result = new TestResult('Campaign Creation Test');

        $this->assertEquals('running', $result->status);
    }

    /** @test */
    public function test_result_has_zero_duration_on_construction()
    {
        $result = new TestResult('Message Sending Test');

        $this->assertEquals(0, $result->durationSeconds);
    }

    /** @test */
    public function test_result_has_null_error_message_on_construction()
    {
        $result = new TestResult('SMS Delivery Test');

        $this->assertNull($result->errorMessage);
    }

    /** @test */
    public function test_result_has_null_screenshot_path_on_construction()
    {
        $result = new TestResult('Dashboard Stats Test');

        $this->assertNull($result->screenshotPath);
    }

    /** @test */
    public function test_result_has_null_log_path_on_construction()
    {
        $result = new TestResult('Dashboard Stats Test');

        $this->assertNull($result->logPath);
    }

    /** @test */
    public function test_result_has_empty_console_logs_on_construction()
    {
        $result = new TestResult('Auth Flow Test');

        $this->assertIsArray($result->consoleLogs);
        $this->assertEmpty($result->consoleLogs);
    }

    /** @test */
    public function test_result_has_empty_network_logs_on_construction()
    {
        $result = new TestResult('Auth Flow Test');

        $this->assertIsArray($result->networkLogs);
        $this->assertEmpty($result->networkLogs);
    }

    // ========================================
    // TestResult - Status Transition Tests
    // ========================================

    /** @test */
    public function test_result_can_be_marked_as_passed()
    {
        $result = new TestResult('Auth Flow Test');

        $result->markPassed(2.5);

        $this->assertEquals('passed', $result->status);
        $this->assertEquals(2.5, $result->durationSeconds);
    }

    /** @test */
    public function test_result_can_be_marked_as_failed_with_error_message()
    {
        $result = new TestResult('Campaign Creation Test');

        $result->markFailed('Login button not found', 5.3);

        $this->assertEquals('failed', $result->status);
        $this->assertEquals('Login button not found', $result->errorMessage);
        $this->assertEquals(5.3, $result->durationSeconds);
    }

    /** @test */
    public function test_result_can_be_marked_as_error()
    {
        $result = new TestResult('Message Sending Test');

        $result->markError('Browser crashed unexpectedly', 10.2);

        $this->assertEquals('error', $result->status);
        $this->assertEquals('Browser crashed unexpectedly', $result->errorMessage);
        $this->assertEquals(10.2, $result->durationSeconds);
    }

    /** @test */
    public function test_result_status_transitions_from_running_to_passed()
    {
        $result = new TestResult('Test');

        $this->assertEquals('running', $result->status);

        $result->markPassed(1.0);

        $this->assertEquals('passed', $result->status);
    }

    /** @test */
    public function test_result_status_transitions_from_running_to_failed()
    {
        $result = new TestResult('Test');

        $this->assertEquals('running', $result->status);

        $result->markFailed('Error occurred', 1.0);

        $this->assertEquals('failed', $result->status);
    }

    /** @test */
    public function test_result_status_transitions_from_running_to_error()
    {
        $result = new TestResult('Test');

        $this->assertEquals('running', $result->status);

        $result->markError('System failure', 1.0);

        $this->assertEquals('error', $result->status);
    }

    // ========================================
    // TestResult - Artifact Attachment Tests
    // ========================================

    /** @test */
    public function test_result_can_attach_screenshot()
    {
        $result = new TestResult('Auth Flow Test');

        $result->attachScreenshot('/storage/tests/run-123/auth-failure.png');

        $this->assertEquals('/storage/tests/run-123/auth-failure.png', $result->screenshotPath);
    }

    /** @test */
    public function test_result_can_attach_log()
    {
        $result = new TestResult('Campaign Creation Test');

        $result->attachLog('/storage/tests/run-123/campaign-test.log');

        $this->assertEquals('/storage/tests/run-123/campaign-test.log', $result->logPath);
    }

    /** @test */
    public function test_result_can_attach_both_screenshot_and_log()
    {
        $result = new TestResult('Message Sending Test');

        $result->attachScreenshot('/storage/tests/run-123/failure.png');
        $result->attachLog('/storage/tests/run-123/test.log');

        $this->assertEquals('/storage/tests/run-123/failure.png', $result->screenshotPath);
        $this->assertEquals('/storage/tests/run-123/test.log', $result->logPath);
    }

    /** @test */
    public function test_result_screenshot_can_be_replaced()
    {
        $result = new TestResult('Test');

        $result->attachScreenshot('/first.png');
        $result->attachScreenshot('/second.png');

        $this->assertEquals('/second.png', $result->screenshotPath);
    }

    // ========================================
    // TestResult - toArray Tests
    // ========================================

    /** @test */
    public function test_result_to_array_includes_test_name()
    {
        $result = new TestResult('Auth Flow Test');

        $array = $result->toArray();

        $this->assertArrayHasKey('test_name', $array);
        $this->assertEquals('Auth Flow Test', $array['test_name']);
    }

    /** @test */
    public function test_result_to_array_includes_status()
    {
        $result = new TestResult('Test');
        $result->markPassed(1.0);

        $array = $result->toArray();

        $this->assertArrayHasKey('status', $array);
        $this->assertEquals('passed', $array['status']);
    }

    /** @test */
    public function test_result_to_array_includes_duration_seconds()
    {
        $result = new TestResult('Test');
        $result->markPassed(3.14);

        $array = $result->toArray();

        $this->assertArrayHasKey('duration_seconds', $array);
        $this->assertEquals(3.14, $array['duration_seconds']);
    }

    /** @test */
    public function test_result_to_array_includes_error_message()
    {
        $result = new TestResult('Test');
        $result->markFailed('Something went wrong', 1.0);

        $array = $result->toArray();

        $this->assertArrayHasKey('error_message', $array);
        $this->assertEquals('Something went wrong', $array['error_message']);
    }

    /** @test */
    public function test_result_to_array_includes_screenshot_path()
    {
        $result = new TestResult('Test');
        $result->attachScreenshot('/path/to/screenshot.png');

        $array = $result->toArray();

        $this->assertArrayHasKey('screenshot_path', $array);
        $this->assertEquals('/path/to/screenshot.png', $array['screenshot_path']);
    }

    /** @test */
    public function test_result_to_array_includes_log_path()
    {
        $result = new TestResult('Test');
        $result->attachLog('/path/to/log.txt');

        $array = $result->toArray();

        $this->assertArrayHasKey('log_path', $array);
        $this->assertEquals('/path/to/log.txt', $array['log_path']);
    }

    /** @test */
    public function test_result_to_array_has_all_required_fields()
    {
        $result = new TestResult('Full Test');
        $result->markFailed('Error message', 5.5);
        $result->attachScreenshot('/screenshot.png');
        $result->attachLog('/log.txt');

        $array = $result->toArray();

        $this->assertArrayHasKey('test_name', $array);
        $this->assertArrayHasKey('status', $array);
        $this->assertArrayHasKey('duration_seconds', $array);
        $this->assertArrayHasKey('error_message', $array);
        $this->assertArrayHasKey('screenshot_path', $array);
        $this->assertArrayHasKey('log_path', $array);
    }

    // ========================================
    // TestRunResult - Construction Tests
    // ========================================

    /** @test */
    public function test_run_result_can_be_constructed_with_trigger_type()
    {
        $runResult = new TestRunResult('manual');

        $this->assertInstanceOf(TestRunResult::class, $runResult);
        $this->assertEquals('manual', $runResult->triggerType);
    }

    /** @test */
    public function test_run_result_generates_uuid_on_construction()
    {
        $runResult = new TestRunResult('scheduled');

        $this->assertNotEmpty($runResult->runId);
        // UUID format: 8-4-4-4-12 hex characters
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $runResult->runId
        );
    }

    /** @test */
    public function test_run_result_has_started_at_on_construction()
    {
        $before = new \DateTime();
        $runResult = new TestRunResult('post-deploy');
        $after = new \DateTime();

        $this->assertInstanceOf(\DateTime::class, $runResult->startedAt);
        $this->assertGreaterThanOrEqual($before, $runResult->startedAt);
        $this->assertLessThanOrEqual($after, $runResult->startedAt);
    }

    /** @test */
    public function test_run_result_has_running_status_on_construction()
    {
        $runResult = new TestRunResult('manual');

        $this->assertEquals('running', $runResult->status);
    }

    /** @test */
    public function test_run_result_has_null_completed_at_on_construction()
    {
        $runResult = new TestRunResult('manual');

        $this->assertNull($runResult->completedAt);
    }

    /** @test */
    public function test_run_result_has_empty_test_results_on_construction()
    {
        $runResult = new TestRunResult('manual');

        $this->assertIsArray($runResult->testResults);
        $this->assertEmpty($runResult->testResults);
    }

    /** @test */
    public function test_run_result_has_null_artifacts_path_on_construction()
    {
        $runResult = new TestRunResult('manual');

        $this->assertNull($runResult->artifactsPath);
    }

    /** @test */
    public function test_run_result_has_null_commit_hash_on_construction()
    {
        $runResult = new TestRunResult('manual');

        $this->assertNull($runResult->commitHash);
    }

    /** @test */
    public function test_run_result_accepts_manual_trigger_type()
    {
        $runResult = new TestRunResult('manual');
        $this->assertEquals('manual', $runResult->triggerType);
    }

    /** @test */
    public function test_run_result_accepts_scheduled_trigger_type()
    {
        $runResult = new TestRunResult('scheduled');
        $this->assertEquals('scheduled', $runResult->triggerType);
    }

    /** @test */
    public function test_run_result_accepts_post_deploy_trigger_type()
    {
        $runResult = new TestRunResult('post-deploy');
        $this->assertEquals('post-deploy', $runResult->triggerType);
    }

    // ========================================
    // TestRunResult - Adding Test Results
    // ========================================

    /** @test */
    public function test_run_result_can_add_test_result()
    {
        $runResult = new TestRunResult('manual');
        $testResult = new TestResult('Auth Flow Test');
        $testResult->markPassed(2.5);

        $runResult->addTestResult($testResult);

        $this->assertCount(1, $runResult->testResults);
        $this->assertSame($testResult, $runResult->testResults[0]);
    }

    /** @test */
    public function test_run_result_can_add_multiple_test_results()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Auth Flow Test');
        $test1->markPassed(2.0);

        $test2 = new TestResult('Campaign Creation Test');
        $test2->markFailed('Button not found', 3.0);

        $test3 = new TestResult('Message Sending Test');
        $test3->markPassed(5.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->addTestResult($test3);

        $this->assertCount(3, $runResult->testResults);
    }

    // ========================================
    // TestRunResult - Status Calculation
    // ========================================

    /** @test */
    public function test_run_result_status_is_passed_when_all_tests_pass()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markPassed(1.0);

        $test2 = new TestResult('Test 2');
        $test2->markPassed(2.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->complete();

        $this->assertEquals('passed', $runResult->status);
    }

    /** @test */
    public function test_run_result_status_is_failed_when_any_test_fails()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markPassed(1.0);

        $test2 = new TestResult('Test 2');
        $test2->markFailed('Assertion failed', 2.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->complete();

        $this->assertEquals('failed', $runResult->status);
    }

    /** @test */
    public function test_run_result_status_is_error_when_any_test_has_error()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markPassed(1.0);

        $test2 = new TestResult('Test 2');
        $test2->markError('System crash', 2.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->complete();

        $this->assertEquals('error', $runResult->status);
    }

    /** @test */
    public function test_run_result_error_status_takes_precedence_over_failed()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markFailed('Assertion failed', 1.0);

        $test2 = new TestResult('Test 2');
        $test2->markError('System crash', 2.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->complete();

        // Error should take precedence over failed
        $this->assertEquals('error', $runResult->status);
    }

    /** @test */
    public function test_run_result_failed_status_takes_precedence_over_passed()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markPassed(1.0);

        $test2 = new TestResult('Test 2');
        $test2->markPassed(2.0);

        $test3 = new TestResult('Test 3');
        $test3->markFailed('Assertion failed', 3.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->addTestResult($test3);
        $runResult->complete();

        $this->assertEquals('failed', $runResult->status);
    }

    // ========================================
    // TestRunResult - Complete Method
    // ========================================

    /** @test */
    public function test_run_result_complete_sets_completed_at()
    {
        $runResult = new TestRunResult('manual');
        $test = new TestResult('Test');
        $test->markPassed(1.0);
        $runResult->addTestResult($test);

        $this->assertNull($runResult->completedAt);

        $runResult->complete();

        $this->assertInstanceOf(\DateTime::class, $runResult->completedAt);
    }

    /** @test */
    public function test_run_result_complete_calculates_overall_status()
    {
        $runResult = new TestRunResult('manual');
        $test = new TestResult('Test');
        $test->markPassed(1.0);
        $runResult->addTestResult($test);

        $this->assertEquals('running', $runResult->status);

        $runResult->complete();

        $this->assertEquals('passed', $runResult->status);
    }

    // ========================================
    // TestRunResult - Duration Calculation
    // ========================================

    /** @test */
    public function test_run_result_duration_is_zero_before_completion()
    {
        $runResult = new TestRunResult('manual');

        $this->assertEquals(0, $runResult->getDurationSeconds());
    }

    /** @test */
    public function test_run_result_duration_calculated_after_completion()
    {
        $runResult = new TestRunResult('manual');
        $test = new TestResult('Test');
        $test->markPassed(1.0);
        $runResult->addTestResult($test);

        // Simulate some time passing
        usleep(100000); // 0.1 seconds

        $runResult->complete();

        // Duration should be at least 0 seconds (may be 0 or 1 depending on timing)
        $this->assertGreaterThanOrEqual(0, $runResult->getDurationSeconds());
    }

    /** @test */
    public function test_run_result_duration_returns_integer()
    {
        $runResult = new TestRunResult('manual');
        $test = new TestResult('Test');
        $test->markPassed(1.0);
        $runResult->addTestResult($test);
        $runResult->complete();

        $this->assertIsInt($runResult->getDurationSeconds());
    }

    // ========================================
    // TestRunResult - Count Methods
    // ========================================

    /** @test */
    public function test_run_result_passed_count_returns_zero_when_empty()
    {
        $runResult = new TestRunResult('manual');

        $this->assertEquals(0, $runResult->getPassedCount());
    }

    /** @test */
    public function test_run_result_passed_count_returns_correct_value()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markPassed(1.0);

        $test2 = new TestResult('Test 2');
        $test2->markFailed('Error', 2.0);

        $test3 = new TestResult('Test 3');
        $test3->markPassed(3.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->addTestResult($test3);

        $this->assertEquals(2, $runResult->getPassedCount());
    }

    /** @test */
    public function test_run_result_failed_count_returns_zero_when_empty()
    {
        $runResult = new TestRunResult('manual');

        $this->assertEquals(0, $runResult->getFailedCount());
    }

    /** @test */
    public function test_run_result_failed_count_returns_correct_value()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markPassed(1.0);

        $test2 = new TestResult('Test 2');
        $test2->markFailed('Error', 2.0);

        $test3 = new TestResult('Test 3');
        $test3->markFailed('Another error', 3.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->addTestResult($test3);

        $this->assertEquals(2, $runResult->getFailedCount());
    }

    /** @test */
    public function test_run_result_failed_count_does_not_include_errors()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markFailed('Assertion failed', 1.0);

        $test2 = new TestResult('Test 2');
        $test2->markError('System crash', 2.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);

        // getFailedCount should only count 'failed' status, not 'error'
        $this->assertEquals(1, $runResult->getFailedCount());
    }

    // ========================================
    // TestRunResult - getFailedTests Method
    // ========================================

    /** @test */
    public function test_run_result_get_failed_tests_returns_empty_array_when_all_pass()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markPassed(1.0);

        $test2 = new TestResult('Test 2');
        $test2->markPassed(2.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);

        $failedTests = $runResult->getFailedTests();

        $this->assertIsArray($failedTests);
        $this->assertEmpty($failedTests);
    }

    /** @test */
    public function test_run_result_get_failed_tests_returns_failed_tests()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markPassed(1.0);

        $test2 = new TestResult('Test 2');
        $test2->markFailed('Error', 2.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);

        $failedTests = $runResult->getFailedTests();

        $this->assertCount(1, $failedTests);
    }

    /** @test */
    public function test_run_result_get_failed_tests_includes_error_status()
    {
        $runResult = new TestRunResult('manual');

        $test1 = new TestResult('Test 1');
        $test1->markFailed('Assertion failed', 1.0);

        $test2 = new TestResult('Test 2');
        $test2->markError('System crash', 2.0);

        $test3 = new TestResult('Test 3');
        $test3->markPassed(3.0);

        $runResult->addTestResult($test1);
        $runResult->addTestResult($test2);
        $runResult->addTestResult($test3);

        $failedTests = $runResult->getFailedTests();

        // Should include both 'failed' and 'error' statuses
        $this->assertCount(2, $failedTests);
    }

    // ========================================
    // TestRunResult - Unique Run IDs
    // ========================================

    /** @test */
    public function test_run_result_generates_unique_ids_for_each_instance()
    {
        $runResult1 = new TestRunResult('manual');
        $runResult2 = new TestRunResult('manual');
        $runResult3 = new TestRunResult('scheduled');

        $this->assertNotEquals($runResult1->runId, $runResult2->runId);
        $this->assertNotEquals($runResult2->runId, $runResult3->runId);
        $this->assertNotEquals($runResult1->runId, $runResult3->runId);
    }
}
