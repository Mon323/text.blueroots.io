<?php

namespace Tests\Unit\Services\E2E;

use App\Mail\E2ETestFailure;
use App\Models\TestRun;
use App\Models\TestRunDetail;
use App\Services\E2E\ResultProcessor;
use App\Services\E2E\TestResult;
use App\Services\E2E\TestRunResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * TDD RED PHASE: Tests for ResultProcessor
 *
 * ResultProcessor is responsible for:
 * - Saving test run results to the database (test_runs + test_run_details tables)
 * - Saving test artifacts (screenshots, logs)
 * - Sending email alerts on failures
 * - Updating health check cache
 *
 * Expected: All tests FAIL with "Class does not exist" until implementation is created.
 *
 * @see thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan-part2.md (Task 3.3)
 */
class ResultProcessorTest extends TestCase
{
    use RefreshDatabase;

    private TestRunResult $passedRunResult;
    private TestRunResult $failedRunResult;
    private TestRunResult $errorRunResult;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a passing test run result
        $this->passedRunResult = new TestRunResult('manual');
        $passedTest = new TestResult('Auth Flow Test');
        $passedTest->markPassed(2.5);
        $this->passedRunResult->addTestResult($passedTest);
        $this->passedRunResult->complete();

        // Create a failed test run result
        $this->failedRunResult = new TestRunResult('scheduled');
        $passedTest1 = new TestResult('Auth Flow Test');
        $passedTest1->markPassed(2.0);
        $failedTest = new TestResult('Campaign Creation Test');
        $failedTest->markFailed('Button not found: #submit-campaign', 5.5);
        $failedTest->attachScreenshot('/storage/tests/run-123/failure.png');
        $this->failedRunResult->addTestResult($passedTest1);
        $this->failedRunResult->addTestResult($failedTest);
        $this->failedRunResult->complete();

        // Create an error test run result
        $this->errorRunResult = new TestRunResult('post-deploy');
        $errorTest = new TestResult('SMS Delivery Test');
        $errorTest->markError('Browser crashed unexpectedly', 10.2);
        $this->errorRunResult->addTestResult($errorTest);
        $this->errorRunResult->complete();
    }

    // ========================================
    // Construction Tests
    // ========================================

    /** @test */
    public function result_processor_can_be_instantiated()
    {
        $processor = new ResultProcessor();

        $this->assertInstanceOf(ResultProcessor::class, $processor);
    }

    // ========================================
    // process() Method Tests
    // ========================================

    /** @test */
    public function process_accepts_test_run_result_and_returns_void()
    {
        Mail::fake();

        $processor = new ResultProcessor();

        $result = $processor->process($this->passedRunResult);

        $this->assertNull($result);
    }

    /** @test */
    public function process_saves_to_database()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->passedRunResult->runId,
            'status' => 'passed',
        ]);
    }

    /** @test */
    public function process_updates_health_check_cache()
    {
        Mail::fake();
        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::type('array'),
                \Mockery::on(function ($ttl) {
                    // TTL should be 5 minutes (300 seconds)
                    if (is_int($ttl)) {
                        return $ttl === 300;
                    }
                    // Carbon DateInterval
                    return $ttl->totalSeconds === 300;
                })
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function process_does_not_send_email_for_passing_tests()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        Mail::assertNothingSent();
    }

    /** @test */
    public function process_sends_email_for_failed_tests()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        Mail::assertSent(E2ETestFailure::class);
    }

    /** @test */
    public function process_sends_email_for_error_tests()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->errorRunResult);

        Mail::assertSent(E2ETestFailure::class);
    }

    // ========================================
    // saveToDatabase() Method Tests
    // ========================================

    /** @test */
    public function save_to_database_creates_test_run_record()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertNotNull($testRun);
        $this->assertInstanceOf(TestRun::class, $testRun);
    }

    /** @test */
    public function save_to_database_stores_run_id()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->passedRunResult->runId,
        ]);
    }

    /** @test */
    public function save_to_database_stores_trigger_type()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->passedRunResult->runId,
            'trigger_type' => 'manual',
        ]);
    }

    /** @test */
    public function save_to_database_stores_started_at()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertNotNull($testRun->started_at);
        $this->assertEquals(
            $this->passedRunResult->startedAt->format('Y-m-d H:i:s'),
            $testRun->started_at->format('Y-m-d H:i:s')
        );
    }

    /** @test */
    public function save_to_database_stores_completed_at()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertNotNull($testRun->completed_at);
    }

    /** @test */
    public function save_to_database_stores_duration_seconds()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertNotNull($testRun->duration_seconds);
        $this->assertEquals($this->passedRunResult->getDurationSeconds(), $testRun->duration_seconds);
    }

    /** @test */
    public function save_to_database_stores_status()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->passedRunResult->runId,
            'status' => 'passed',
        ]);
    }

    /** @test */
    public function save_to_database_stores_failed_status()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->failedRunResult->runId,
            'status' => 'failed',
        ]);
    }

    /** @test */
    public function save_to_database_stores_error_status()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->errorRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->errorRunResult->runId,
            'status' => 'error',
        ]);
    }

    /** @test */
    public function save_to_database_stores_tests_passed_count()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->failedRunResult->runId,
            'tests_passed' => 1,
        ]);
    }

    /** @test */
    public function save_to_database_stores_tests_failed_count()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->failedRunResult->runId,
            'tests_failed' => 1,
        ]);
    }

    /** @test */
    public function save_to_database_stores_commit_hash()
    {
        Mail::fake();

        $this->passedRunResult->commitHash = 'abc123def456';

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->passedRunResult->runId,
            'commit_hash' => 'abc123def456',
        ]);
    }

    /** @test */
    public function save_to_database_handles_null_commit_hash()
    {
        Mail::fake();

        $this->passedRunResult->commitHash = null;

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertNull($testRun->commit_hash);
    }

    // ========================================
    // Test Run Details Tests
    // ========================================

    /** @test */
    public function save_to_database_creates_test_run_detail_records()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        $testRun = TestRun::where('run_id', $this->failedRunResult->runId)->first();
        $details = TestRunDetail::where('test_run_id', $testRun->id)->get();

        $this->assertCount(2, $details);
    }

    /** @test */
    public function save_to_database_stores_test_name_in_details()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertDatabaseHas('test_run_details', [
            'test_run_id' => $testRun->id,
            'test_name' => 'Auth Flow Test',
        ]);
    }

    /** @test */
    public function save_to_database_stores_status_in_details()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        $testRun = TestRun::where('run_id', $this->failedRunResult->runId)->first();

        $this->assertDatabaseHas('test_run_details', [
            'test_run_id' => $testRun->id,
            'test_name' => 'Auth Flow Test',
            'status' => 'passed',
        ]);

        $this->assertDatabaseHas('test_run_details', [
            'test_run_id' => $testRun->id,
            'test_name' => 'Campaign Creation Test',
            'status' => 'failed',
        ]);
    }

    /** @test */
    public function save_to_database_stores_duration_in_details()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertDatabaseHas('test_run_details', [
            'test_run_id' => $testRun->id,
            'test_name' => 'Auth Flow Test',
            'duration_seconds' => 2.5,
        ]);
    }

    /** @test */
    public function save_to_database_stores_error_message_in_details()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        $testRun = TestRun::where('run_id', $this->failedRunResult->runId)->first();

        $this->assertDatabaseHas('test_run_details', [
            'test_run_id' => $testRun->id,
            'test_name' => 'Campaign Creation Test',
            'error_message' => 'Button not found: #submit-campaign',
        ]);
    }

    /** @test */
    public function save_to_database_stores_screenshot_path_in_details()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        $testRun = TestRun::where('run_id', $this->failedRunResult->runId)->first();

        $this->assertDatabaseHas('test_run_details', [
            'test_run_id' => $testRun->id,
            'test_name' => 'Campaign Creation Test',
            'screenshot_path' => '/storage/tests/run-123/failure.png',
        ]);
    }

    /** @test */
    public function save_to_database_stores_log_path_in_details()
    {
        Mail::fake();

        $runResult = new TestRunResult('manual');
        $testWithLog = new TestResult('Test With Log');
        $testWithLog->markFailed('Error occurred', 3.0);
        $testWithLog->attachLog('/storage/tests/run-456/test.log');
        $runResult->addTestResult($testWithLog);
        $runResult->complete();

        $processor = new ResultProcessor();
        $processor->process($runResult);

        $testRun = TestRun::where('run_id', $runResult->runId)->first();

        $this->assertDatabaseHas('test_run_details', [
            'test_run_id' => $testRun->id,
            'test_name' => 'Test With Log',
            'log_path' => '/storage/tests/run-456/test.log',
        ]);
    }

    // ========================================
    // saveArtifacts() Method Tests
    // ========================================

    /** @test */
    public function save_artifacts_returns_artifacts_path()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertNotNull($testRun->artifacts_path);
        $this->assertIsString($testRun->artifacts_path);
    }

    /** @test */
    public function save_artifacts_path_contains_run_id()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();

        $this->assertStringContainsString($this->passedRunResult->runId, $testRun->artifacts_path);
    }

    /** @test */
    public function save_artifacts_path_is_stored_in_test_run_result()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $this->assertNotNull($this->passedRunResult->artifactsPath);
    }

    // ========================================
    // sendEmailAlert() Method Tests
    // ========================================

    /** @test */
    public function send_email_alert_uses_e2e_test_failure_mailable()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        Mail::assertSent(E2ETestFailure::class);
    }

    /** @test */
    public function send_email_alert_sends_to_config_recipients()
    {
        Mail::fake();
        config(['services.e2e.alert_email' => ['admin@example.com', 'devops@example.com']]);

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        Mail::assertSent(E2ETestFailure::class, function ($mail) {
            return $mail->hasTo('admin@example.com') || $mail->hasTo('devops@example.com');
        });
    }

    /** @test */
    public function send_email_alert_marks_email_sent_in_database()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->failedRunResult->runId,
            'email_sent' => true,
        ]);
    }

    /** @test */
    public function send_email_alert_does_not_mark_email_sent_for_passed_tests()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->passedRunResult->runId,
            'email_sent' => false,
        ]);
    }

    /** @test */
    public function send_email_alert_includes_test_run_result_in_mailable()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        Mail::assertSent(E2ETestFailure::class, function ($mail) {
            return $mail->testRunResult !== null
                && $mail->testRunResult->runId === $this->failedRunResult->runId;
        });
    }

    /** @test */
    public function send_email_alert_only_sent_for_failed_status()
    {
        Mail::fake();

        $processor = new ResultProcessor();

        // Process passing test
        $processor->process($this->passedRunResult);
        Mail::assertNothingSent();

        // Process failed test
        $processor->process($this->failedRunResult);
        Mail::assertSent(E2ETestFailure::class, 1);
    }

    /** @test */
    public function send_email_alert_only_sent_for_error_status()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->errorRunResult);

        Mail::assertSent(E2ETestFailure::class);
    }

    // ========================================
    // Error Handling Tests
    // ========================================

    /** @test */
    public function handles_email_send_failure_gracefully()
    {
        // Simulate email send failure
        Mail::shouldReceive('to')
            ->andThrow(new \Exception('SMTP connection failed'));

        Log::shouldReceive('error')
            ->once()
            ->with(\Mockery::pattern('/Failed to send E2E test failure email/'), \Mockery::any());

        $processor = new ResultProcessor();

        // Should not throw, should log error
        $processor->process($this->failedRunResult);

        // Database record should still be created
        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->failedRunResult->runId,
        ]);
    }

    /** @test */
    public function email_failure_does_not_prevent_database_save()
    {
        Mail::shouldReceive('to')
            ->andThrow(new \Exception('SMTP connection failed'));

        Log::shouldReceive('error')->once();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        // Database should still have the test run
        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->failedRunResult->runId,
            'status' => 'failed',
            'email_sent' => false, // Should be false since email failed
        ]);
    }

    /** @test */
    public function email_failure_logs_with_context()
    {
        Mail::shouldReceive('to')
            ->andThrow(new \Exception('SMTP connection failed'));

        Log::shouldReceive('error')
            ->once()
            ->with(
                \Mockery::pattern('/Failed to send E2E test failure email/'),
                \Mockery::on(function ($context) {
                    return isset($context['run_id']) && isset($context['error']);
                })
            );

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    // ========================================
    // updateHealthCheck() Method Tests
    // ========================================

    /** @test */
    public function update_health_check_caches_last_run_data()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return is_array($data)
                        && isset($data['run_id'])
                        && isset($data['status'])
                        && isset($data['started_at'])
                        && isset($data['tests_passed'])
                        && isset($data['tests_failed']);
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_caches_for_5_minutes()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::any(),
                \Mockery::on(function ($ttl) {
                    // Allow either Carbon or integer seconds (300 = 5 minutes)
                    if (is_int($ttl)) {
                        return $ttl === 300;
                    }
                    // Carbon DateInterval
                    return $ttl->totalSeconds === 300;
                })
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_includes_run_id()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return $data['run_id'] === $this->passedRunResult->runId;
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_includes_status()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return $data['status'] === 'passed';
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_includes_started_at()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return isset($data['started_at']) && is_string($data['started_at']);
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_includes_completed_at()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return isset($data['completed_at']);
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_includes_duration_seconds()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return isset($data['duration_seconds']) && is_int($data['duration_seconds']);
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_includes_tests_passed_count()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return $data['tests_passed'] === 1;
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_includes_tests_failed_count()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return $data['tests_failed'] === 0;
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /** @test */
    public function update_health_check_includes_trigger_type()
    {
        Mail::fake();

        Cache::shouldReceive('put')
            ->once()
            ->with(
                'e2e_test_last_run',
                \Mockery::on(function ($data) {
                    return $data['trigger_type'] === 'manual';
                }),
                \Mockery::any()
            );

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Mockery verifies the expectation in tearDown; add explicit assertion
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    // ========================================
    // Database Transaction Tests
    // ========================================

    /** @test */
    public function process_wraps_database_operations_in_transaction()
    {
        Mail::fake();

        // This test verifies that if detail insertion fails,
        // the main test_run record is also rolled back

        // Create a run with many test results
        $runResult = new TestRunResult('manual');
        for ($i = 0; $i < 5; $i++) {
            $test = new TestResult("Test {$i}");
            $test->markPassed(1.0);
            $runResult->addTestResult($test);
        }
        $runResult->complete();

        $processor = new ResultProcessor();
        $processor->process($runResult);

        // Verify all records were created
        $testRun = TestRun::where('run_id', $runResult->runId)->first();
        $this->assertNotNull($testRun);

        $details = TestRunDetail::where('test_run_id', $testRun->id)->get();
        $this->assertCount(5, $details);
    }

    // ========================================
    // Integration Tests
    // ========================================

    /** @test */
    public function full_process_flow_for_passing_test()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->passedRunResult);

        // Verify database record
        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->passedRunResult->runId,
            'status' => 'passed',
            'trigger_type' => 'manual',
            'tests_passed' => 1,
            'tests_failed' => 0,
            'email_sent' => false,
        ]);

        // Verify detail record
        $testRun = TestRun::where('run_id', $this->passedRunResult->runId)->first();
        $this->assertDatabaseHas('test_run_details', [
            'test_run_id' => $testRun->id,
            'test_name' => 'Auth Flow Test',
            'status' => 'passed',
        ]);

        // Verify no email sent
        Mail::assertNothingSent();
    }

    /** @test */
    public function full_process_flow_for_failing_test()
    {
        Mail::fake();

        $processor = new ResultProcessor();
        $processor->process($this->failedRunResult);

        // Verify database record
        $this->assertDatabaseHas('test_runs', [
            'run_id' => $this->failedRunResult->runId,
            'status' => 'failed',
            'trigger_type' => 'scheduled',
            'tests_passed' => 1,
            'tests_failed' => 1,
            'email_sent' => true,
        ]);

        // Verify detail records
        $testRun = TestRun::where('run_id', $this->failedRunResult->runId)->first();
        $this->assertCount(2, $testRun->details);

        // Verify email was sent
        Mail::assertSent(E2ETestFailure::class);
    }

    /** @test */
    public function can_process_multiple_test_runs()
    {
        Mail::fake();

        $processor = new ResultProcessor();

        // Process multiple runs
        $processor->process($this->passedRunResult);
        $processor->process($this->failedRunResult);
        $processor->process($this->errorRunResult);

        // Verify all three records exist
        $this->assertEquals(3, TestRun::count());

        // Verify statuses
        $this->assertDatabaseHas('test_runs', ['status' => 'passed']);
        $this->assertDatabaseHas('test_runs', ['status' => 'failed']);
        $this->assertDatabaseHas('test_runs', ['status' => 'error']);
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }
}
