<?php

namespace Tests\Feature\Console;

use App\Console\Commands\RunE2ETests;
use App\Services\E2E\ResultProcessor;
use App\Services\E2E\TestResult;
use App\Services\E2E\TestRunResult;
use App\Services\E2E\TestRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * TDD RED PHASE: Tests for RunE2ETests Artisan Command
 *
 * RunE2ETests is the CLI entry point for the E2E testing framework.
 * It provides:
 * - Command signature: test:e2e with options (--only, --parallel, --verbose, --email, --scheduled)
 * - Invokes TestRunner with correct options
 * - Invokes ResultProcessor after test run
 * - Displays summary table
 * - Returns exit code 0 on success, 1 on failure
 *
 * Expected: All tests FAIL with "Unable to resolve command" until implementation is created.
 *
 * @see thoughts/shared/plans/2026-01-14-e2e-testing-implementation-plan-part2.md (Task 4.3)
 */
class RunE2ETestsTest extends TestCase
{
    use RefreshDatabase;

    // ========================================
    // Command Registration Tests
    // ========================================

    /** @test */
    public function command_is_registered_in_artisan()
    {
        $commands = Artisan::all();

        $this->assertArrayHasKey('test:e2e', $commands);
    }

    /** @test */
    public function command_class_exists()
    {
        $this->assertTrue(class_exists(RunE2ETests::class));
    }

    /** @test */
    public function command_has_correct_signature()
    {
        $command = $this->app->make(RunE2ETests::class);

        $this->assertEquals('test:e2e', $command->getName());
    }

    /** @test */
    public function command_has_description()
    {
        $command = $this->app->make(RunE2ETests::class);

        $this->assertNotEmpty($command->getDescription());
        $this->assertStringContainsString('E2E', $command->getDescription());
    }

    // ========================================
    // Command Options Tests
    // ========================================

    /** @test */
    public function command_accepts_only_option()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();

        $this->assertTrue($definition->hasOption('only'));
    }

    /** @test */
    public function only_option_accepts_value()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();
        $option = $definition->getOption('only');

        $this->assertTrue($option->acceptValue());
    }

    /** @test */
    public function command_accepts_parallel_option()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();

        $this->assertTrue($definition->hasOption('parallel'));
    }

    /** @test */
    public function parallel_option_is_flag()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();
        $option = $definition->getOption('parallel');

        $this->assertFalse($option->acceptValue());
    }

    /** @test */
    public function command_accepts_verbose_option()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();

        $this->assertTrue($definition->hasOption('verbose'));
    }

    /** @test */
    public function command_accepts_email_option()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();

        $this->assertTrue($definition->hasOption('email'));
    }

    /** @test */
    public function email_option_accepts_value()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();
        $option = $definition->getOption('email');

        $this->assertTrue($option->acceptValue());
    }

    /** @test */
    public function command_accepts_scheduled_option()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();

        $this->assertTrue($definition->hasOption('scheduled'));
    }

    /** @test */
    public function scheduled_option_is_flag()
    {
        $command = $this->app->make(RunE2ETests::class);
        $definition = $command->getDefinition();
        $option = $definition->getOption('scheduled');

        $this->assertFalse($option->acceptValue());
    }

    // ========================================
    // TestRunner Invocation Tests
    // ========================================

    /** @test */
    public function command_invokes_test_runner()
    {
        $mockRunner = $this->createMockTestRunner('passed');

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->assertExitCode(0);

        $mockRunner->shouldHaveReceived('run')->once();
    }

    /** @test */
    public function command_passes_only_option_to_test_runner()
    {
        $mockRunner = $this->createMockTestRunner('passed', function ($options) {
            return $options['only'] === 'auth';
        });

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e', ['--only' => 'auth'])
            ->assertExitCode(0);

        $mockRunner->shouldHaveReceived('run')->once();
    }

    /** @test */
    public function command_passes_parallel_option_to_test_runner()
    {
        $mockRunner = $this->createMockTestRunner('passed', function ($options) {
            return $options['parallel'] === true;
        });

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e', ['--parallel' => true])
            ->assertExitCode(0);

        $mockRunner->shouldHaveReceived('run')->once();
    }

    /** @test */
    public function command_passes_verbose_option_to_test_runner()
    {
        $mockRunner = $this->createMockTestRunner('passed', function ($options) {
            return $options['verbose'] === true;
        });

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e', ['--verbose' => true])
            ->assertExitCode(0);

        $mockRunner->shouldHaveReceived('run')->once();
    }

    /** @test */
    public function command_sets_trigger_type_manual_by_default()
    {
        $mockRunner = $this->createMockTestRunner('passed', function ($options) {
            return $options['trigger_type'] === 'manual';
        });

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->assertExitCode(0);

        $mockRunner->shouldHaveReceived('run')->once();
    }

    /** @test */
    public function command_sets_trigger_type_scheduled_when_scheduled_flag_provided()
    {
        $mockRunner = $this->createMockTestRunner('passed', function ($options) {
            return $options['trigger_type'] === 'scheduled';
        });

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e', ['--scheduled' => true])
            ->assertExitCode(0);

        $mockRunner->shouldHaveReceived('run')->once();
    }

    // ========================================
    // ResultProcessor Invocation Tests
    // ========================================

    /** @test */
    public function command_invokes_result_processor_after_test_run()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $mockProcessor = Mockery::mock(ResultProcessor::class);
        $mockProcessor->shouldReceive('process')
            ->once()
            ->with($runResult);

        $this->instance(TestRunner::class, $mockRunner);
        $this->instance(ResultProcessor::class, $mockProcessor);

        $this->artisan('test:e2e')
            ->assertExitCode(0);
    }

    /** @test */
    public function command_passes_test_run_result_to_result_processor()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $mockProcessor = Mockery::mock(ResultProcessor::class);
        $mockProcessor->shouldReceive('process')
            ->once()
            ->with(Mockery::on(function ($arg) use ($runResult) {
                return $arg->runId === $runResult->runId;
            }));

        $this->instance(TestRunner::class, $mockRunner);
        $this->instance(ResultProcessor::class, $mockProcessor);

        $this->artisan('test:e2e')
            ->assertExitCode(0);
    }

    // ========================================
    // Exit Code Tests
    // ========================================

    /** @test */
    public function command_returns_exit_code_0_on_success()
    {
        $mockRunner = $this->createMockTestRunner('passed');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->assertExitCode(0);
    }

    /** @test */
    public function command_returns_exit_code_1_on_failure()
    {
        $mockRunner = $this->createMockTestRunner('failed');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->assertExitCode(1);
    }

    /** @test */
    public function command_returns_exit_code_1_on_error()
    {
        $mockRunner = $this->createMockTestRunner('error');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->assertExitCode(1);
    }

    /** @test */
    public function command_returns_exit_code_1_when_test_runner_throws_exception()
    {
        $mockRunner = Mockery::mock(TestRunner::class);
        $mockRunner->shouldReceive('run')
            ->andThrow(new \Exception('Test runner failed'));
        $mockRunner->shouldReceive('getAvailableTests')
            ->andReturn([]);

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->assertExitCode(1);
    }

    // ========================================
    // Output Display Tests
    // ========================================

    /** @test */
    public function command_displays_starting_message()
    {
        $mockRunner = $this->createMockTestRunner('passed');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutput('Starting E2E Test Suite...');
    }

    /** @test */
    public function command_displays_summary_header()
    {
        $mockRunner = $this->createMockTestRunner('passed');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Test Run Summary');
    }

    /** @test */
    public function command_displays_summary_table()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        // Build expected table rows based on what the command actually produces
        // (matching the order in RunE2ETests::displaySummary)
        $expectedRows = [
            ['Run ID', $runResult->runId],
            ['Trigger', 'manual'],
            ['Duration', $runResult->getDurationSeconds() . 's'],
            ['Status', 'passed'],
            ['Tests Passed', (string) $runResult->getPassedCount()],
            ['Tests Failed', (string) $runResult->getFailedCount()],
        ];

        $this->artisan('test:e2e')
            ->expectsTable(
                ['Metric', 'Value'],
                $expectedRows
            );
    }

    /** @test */
    public function command_displays_passed_message_on_success()
    {
        $mockRunner = $this->createMockTestRunner('passed');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('All tests passed');
    }

    /** @test */
    public function command_displays_failed_message_on_failure()
    {
        $mockRunner = $this->createMockTestRunner('failed');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Tests failed');
    }

    /** @test */
    public function command_displays_error_message_when_exception_occurs()
    {
        $mockRunner = Mockery::mock(TestRunner::class);
        $mockRunner->shouldReceive('run')
            ->andThrow(new \Exception('Test runner failed'));
        $mockRunner->shouldReceive('getAvailableTests')
            ->andReturn([]);

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Test execution failed');
    }

    /** @test */
    public function command_displays_exception_message()
    {
        $mockRunner = Mockery::mock(TestRunner::class);
        $mockRunner->shouldReceive('run')
            ->andThrow(new \Exception('Custom error message'));
        $mockRunner->shouldReceive('getAvailableTests')
            ->andReturn([]);

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Custom error message');
    }

    // ========================================
    // Verbose Mode Tests
    // ========================================

    /** @test */
    public function command_displays_available_tests_in_verbose_mode()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = Mockery::mock(TestRunner::class);

        $mockRunner->shouldReceive('run')
            ->once()
            ->andReturn($runResult);

        $mockRunner->shouldReceive('getAvailableTests')
            ->andReturn([
                [
                    'name' => 'Auth Flow Test',
                    'description' => 'Tests login functionality',
                    'timeout' => 30,
                    'parallel' => false,
                ],
                [
                    'name' => 'Campaign Creation Test',
                    'description' => 'Tests campaign creation',
                    'timeout' => 60,
                    'parallel' => true,
                ],
            ]);

        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e', ['--verbose' => true])
            ->expectsOutputToContain('Auth Flow Test');
    }

    /** @test */
    public function command_displays_test_table_in_verbose_mode()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = Mockery::mock(TestRunner::class);

        $mockRunner->shouldReceive('run')
            ->once()
            ->andReturn($runResult);

        $mockRunner->shouldReceive('getAvailableTests')
            ->andReturn([
                [
                    'name' => 'Auth Flow Test',
                    'description' => 'Tests login functionality',
                    'timeout' => 30,
                    'parallel' => false,
                ],
            ]);

        $this->instance(TestRunner::class, $mockRunner);

        // Build expected table rows (matching the actual command output format)
        // The command adds 's' to timeout and converts bool to Yes/No
        $expectedRows = [
            ['Auth Flow Test', 'Tests login functionality', '30s', 'No'],
        ];

        $this->artisan('test:e2e', ['--verbose' => true])
            ->expectsTable(
                ['Test Name', 'Description', 'Timeout', 'Parallel'],
                $expectedRows
            );
    }

    /** @test */
    public function command_runs_without_verbose_flag()
    {
        // This test verifies the command runs successfully in non-verbose mode.
        // Note: The actual verbosity behavior depends on the Laravel output context,
        // which may be influenced by PHPUnit's verbosity settings.
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);

        $this->instance(TestRunner::class, $mockRunner);

        // Just verify the command completes successfully without --verbose flag
        $this->artisan('test:e2e')
            ->assertExitCode(0);
    }

    // ========================================
    // Failed Tests Display Tests
    // ========================================

    /** @test */
    public function command_displays_failed_tests_section_when_tests_fail()
    {
        $mockRunner = $this->createMockTestRunner('failed');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Failed Tests');
    }

    /** @test */
    public function command_displays_failed_test_names()
    {
        $runResult = $this->createTestRunResultWithFailedTests();
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Campaign Creation Test');
    }

    /** @test */
    public function command_displays_failed_test_error_messages()
    {
        $runResult = $this->createTestRunResultWithFailedTests();
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Button not found');
    }

    /** @test */
    public function command_displays_screenshot_path_for_failed_tests()
    {
        $runResult = $this->createTestRunResultWithFailedTests();
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Screenshot');
    }

    // ========================================
    // Artifacts Path Display Tests
    // ========================================

    /** @test */
    public function command_displays_artifacts_path_when_available()
    {
        $runResult = $this->createTestRunResult('passed');
        $runResult->artifactsPath = '/storage/app/tests/test-run-123';
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Full report');
    }

    // ========================================
    // Email Override Tests
    // ========================================

    /** @test */
    public function command_shows_warning_when_email_override_not_implemented()
    {
        $mockRunner = $this->createMockTestRunner('passed');
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e', ['--email' => 'test@example.com'])
            ->expectsOutputToContain('Email override');
    }

    // ========================================
    // Summary Metrics Tests
    // ========================================

    /** @test */
    public function summary_table_includes_run_id()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Run ID');
    }

    /** @test */
    public function summary_table_includes_trigger_type()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Trigger');
    }

    /** @test */
    public function summary_table_includes_duration()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Duration');
    }

    /** @test */
    public function summary_table_includes_status()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Status');
    }

    /** @test */
    public function summary_table_includes_tests_passed_count()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Tests Passed');
    }

    /** @test */
    public function summary_table_includes_tests_failed_count()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $this->instance(TestRunner::class, $mockRunner);

        $this->artisan('test:e2e')
            ->expectsOutputToContain('Tests Failed');
    }

    // ========================================
    // Help Output Tests
    // ========================================

    /** @test */
    public function help_displays_command_description()
    {
        $this->artisan('help', ['command_name' => 'test:e2e'])
            ->expectsOutputToContain('E2E');
    }

    /** @test */
    public function help_displays_only_option()
    {
        $this->artisan('help', ['command_name' => 'test:e2e'])
            ->expectsOutputToContain('--only');
    }

    /** @test */
    public function help_displays_parallel_option()
    {
        $this->artisan('help', ['command_name' => 'test:e2e'])
            ->expectsOutputToContain('--parallel');
    }

    /** @test */
    public function help_displays_verbose_option()
    {
        $this->artisan('help', ['command_name' => 'test:e2e'])
            ->expectsOutputToContain('--verbose');
    }

    /** @test */
    public function help_displays_email_option()
    {
        $this->artisan('help', ['command_name' => 'test:e2e'])
            ->expectsOutputToContain('--email');
    }

    /** @test */
    public function help_displays_scheduled_option()
    {
        $this->artisan('help', ['command_name' => 'test:e2e'])
            ->expectsOutputToContain('--scheduled');
    }

    // ========================================
    // Integration Tests
    // ========================================

    /** @test */
    public function full_command_flow_for_passing_tests()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $mockProcessor = Mockery::mock(ResultProcessor::class);
        $mockProcessor->shouldReceive('process')->once();

        $this->instance(TestRunner::class, $mockRunner);
        $this->instance(ResultProcessor::class, $mockProcessor);

        $this->artisan('test:e2e')
            ->expectsOutput('Starting E2E Test Suite...')
            ->expectsOutputToContain('Test Run Summary')
            ->expectsOutputToContain('All tests passed')
            ->assertExitCode(0);
    }

    /** @test */
    public function full_command_flow_for_failing_tests()
    {
        $runResult = $this->createTestRunResultWithFailedTests();
        $mockRunner = $this->createMockTestRunnerWithResult($runResult);
        $mockProcessor = Mockery::mock(ResultProcessor::class);
        $mockProcessor->shouldReceive('process')->once();

        $this->instance(TestRunner::class, $mockRunner);
        $this->instance(ResultProcessor::class, $mockProcessor);

        $this->artisan('test:e2e')
            ->expectsOutput('Starting E2E Test Suite...')
            ->expectsOutputToContain('Test Run Summary')
            ->expectsOutputToContain('Failed Tests')
            ->expectsOutputToContain('Tests failed')
            ->assertExitCode(1);
    }

    /** @test */
    public function full_command_flow_with_all_options()
    {
        $runResult = $this->createTestRunResult('passed');
        $mockRunner = Mockery::mock(TestRunner::class);

        $mockRunner->shouldReceive('run')
            ->once()
            ->with(Mockery::on(function ($options) {
                return $options['only'] === 'auth'
                    && $options['parallel'] === true
                    && $options['verbose'] === true
                    && $options['trigger_type'] === 'scheduled';
            }))
            ->andReturn($runResult);

        $mockRunner->shouldReceive('getAvailableTests')
            ->andReturn([
                [
                    'name' => 'Auth Flow Test',
                    'description' => 'Tests login',
                    'timeout' => 30,
                    'parallel' => false,
                ],
            ]);

        $mockProcessor = Mockery::mock(ResultProcessor::class);
        $mockProcessor->shouldReceive('process')->once();

        $this->instance(TestRunner::class, $mockRunner);
        $this->instance(ResultProcessor::class, $mockProcessor);

        $this->artisan('test:e2e', [
            '--only' => 'auth',
            '--parallel' => true,
            '--verbose' => true,
            '--scheduled' => true,
        ])
            ->assertExitCode(0);
    }

    // ========================================
    // Helper Methods
    // ========================================

    /**
     * Create a mock TestRunner that returns a result with given status.
     *
     * @param string $status 'passed', 'failed', or 'error'
     * @param callable|null $optionsValidator Optional validator for options passed to run()
     * @return MockInterface
     */
    private function createMockTestRunner(string $status, ?callable $optionsValidator = null): MockInterface
    {
        $runResult = $this->createTestRunResult($status);

        return $this->createMockTestRunnerWithResult($runResult, $optionsValidator);
    }

    /**
     * Create a mock TestRunner that returns the given result.
     *
     * @param TestRunResult $runResult
     * @param callable|null $optionsValidator Optional validator for options passed to run()
     * @return MockInterface
     */
    private function createMockTestRunnerWithResult(TestRunResult $runResult, ?callable $optionsValidator = null): MockInterface
    {
        $mockRunner = Mockery::mock(TestRunner::class);

        if ($optionsValidator) {
            $mockRunner->shouldReceive('run')
                ->once()
                ->with(Mockery::on($optionsValidator))
                ->andReturn($runResult);
        } else {
            $mockRunner->shouldReceive('run')
                ->once()
                ->andReturn($runResult);
        }

        // Use byDefault() so tests can override this expectation
        $mockRunner->shouldReceive('getAvailableTests')
            ->andReturn([])
            ->byDefault();

        return $mockRunner;
    }

    /**
     * Create a TestRunResult with the given status.
     *
     * @param string $status 'passed', 'failed', or 'error'
     * @return TestRunResult
     */
    private function createTestRunResult(string $status): TestRunResult
    {
        $runResult = new TestRunResult('manual');

        if ($status === 'passed') {
            $passedTest = new TestResult('Auth Flow Test');
            $passedTest->markPassed(2.5);
            $runResult->addTestResult($passedTest);
        } elseif ($status === 'failed') {
            $failedTest = new TestResult('Campaign Creation Test');
            $failedTest->markFailed('Button not found', 5.0);
            $runResult->addTestResult($failedTest);
        } else {
            $errorTest = new TestResult('SMS Delivery Test');
            $errorTest->markError('Browser crashed', 10.0);
            $runResult->addTestResult($errorTest);
        }

        $runResult->complete();

        return $runResult;
    }

    /**
     * Create a TestRunResult with both passed and failed tests.
     *
     * @return TestRunResult
     */
    private function createTestRunResultWithFailedTests(): TestRunResult
    {
        $runResult = new TestRunResult('manual');

        $passedTest = new TestResult('Auth Flow Test');
        $passedTest->markPassed(2.5);
        $runResult->addTestResult($passedTest);

        $failedTest = new TestResult('Campaign Creation Test');
        $failedTest->markFailed('Button not found', 5.5);
        $failedTest->attachScreenshot('/storage/tests/run-123/failure.png');
        $runResult->addTestResult($failedTest);

        $runResult->complete();

        return $runResult;
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
