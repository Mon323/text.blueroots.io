<?php

namespace App\Services\E2E;

use App\Services\E2E\Tests\E2ETestInterface;
use App\Services\E2E\Tests\AuthFlowTest;
use App\Services\E2E\Tests\CampaignCreationTest;
use App\Services\E2E\Tests\MessageSendingTest;
use App\Services\E2E\Tests\SMSDeliveryTest;
use App\Services\E2E\Tests\DashboardStatsTest;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * TestRunner - Main orchestrator for E2E test execution.
 *
 * Responsible for:
 * - Registering all 5 test case classes
 * - Running tests sequentially by default
 * - Running tests in parallel when flag is set
 * - Filtering tests with --only parameter
 * - Creating TestRunResult with correct trigger type
 * - Capturing commit hash
 * - Providing available tests metadata via getAvailableTests()
 */
class TestRunner
{
    private array $config;
    private array $tests = [];
    private bool $parallel = false;
    private bool $verbose = false;

    public function __construct()
    {
        // Try to load config, but don't fail if not available (unit tests)
        try {
            $this->config = ConfigLoader::get(null) ?? [];
            $this->parallel = $this->config['execution']['parallel'] ?? false;
        } catch (\Throwable $e) {
            $this->config = [];
        }
        $this->registerTests();
    }

    /**
     * Register all available E2E tests.
     */
    private function registerTests(): void
    {
        $this->tests = [
            new AuthFlowTest(),
            new CampaignCreationTest(),
            new MessageSendingTest(),
            new SMSDeliveryTest(),
            new DashboardStatsTest(),
        ];
    }

    /**
     * Run the E2E test suite.
     *
     * @param array $options Run options (trigger_type, only, parallel, verbose)
     * @return TestRunResult
     * @throws InvalidArgumentException If no tests match the filter
     */
    public function run(array $options = []): TestRunResult
    {
        $triggerType = $options['trigger_type'] ?? 'manual';
        $onlyTest = $options['only'] ?? null;
        $this->parallel = $options['parallel'] ?? $this->parallel;
        $this->verbose = $options['verbose'] ?? false;

        $this->log('info', "[E2E TestRunner] Starting test run", [
            'trigger_type' => $triggerType,
            'parallel' => $this->parallel,
            'only' => $onlyTest,
        ]);

        $runResult = new TestRunResult($triggerType);
        $runResult->commitHash = $this->getCommitHash();

        // Filter tests if --only specified
        $testsToRun = $this->filterTests($onlyTest);

        if (empty($testsToRun)) {
            throw new InvalidArgumentException("No tests found matching: {$onlyTest}");
        }

        // Run tests
        if ($this->parallel && count($testsToRun) > 1) {
            $this->runTestsInParallel($testsToRun, $runResult);
        } else {
            $this->runTestsSequentially($testsToRun, $runResult);
        }

        $runResult->complete();

        $this->log('info', "[E2E TestRunner] Test run complete", [
            'run_id' => $runResult->runId,
            'status' => $runResult->status,
            'passed' => $runResult->getPassedCount(),
            'failed' => $runResult->getFailedCount(),
            'duration' => $runResult->getDurationSeconds(),
        ]);

        return $runResult;
    }

    /**
     * Filter tests by name.
     *
     * @param string|null $onlyTest Test name filter (partial match, case-insensitive)
     * @return array Filtered tests
     */
    private function filterTests(?string $onlyTest): array
    {
        if ($onlyTest === null) {
            return $this->tests;
        }

        // Filter by test name (case-insensitive, partial match)
        return array_values(array_filter($this->tests, function (E2ETestInterface $test) use ($onlyTest) {
            return stripos($test->getName(), $onlyTest) !== false;
        }));
    }

    /**
     * Run tests sequentially.
     *
     * @param array $tests Tests to run
     * @param TestRunResult $runResult Result object to populate
     */
    private function runTestsSequentially(array $tests, TestRunResult $runResult): void
    {
        $browser = new BrowserController($runResult->runId);

        try {
            foreach ($tests as $test) {
                $this->outputProgress("Running: {$test->getName()}");

                $testResult = $test->run($browser);
                $runResult->addTestResult($testResult);

                $this->outputProgress(
                    $testResult->status === 'passed'
                        ? "PASSED: {$test->getName()} ({$testResult->durationSeconds}s)"
                        : "FAILED: {$test->getName()} - {$testResult->errorMessage}"
                );
            }
        } finally {
            try {
                $browser->close();
            } catch (\Throwable $e) {
                // Ignore close errors in unit tests
            }
        }
    }

    /**
     * Run tests in parallel.
     *
     * @param array $tests Tests to run
     * @param TestRunResult $runResult Result object to populate
     */
    private function runTestsInParallel(array $tests, TestRunResult $runResult): void
    {
        // Separate auth test (must run first) from others
        $authTests = array_filter($tests, fn($t) => !$t->canRunInParallel());
        $parallelTests = array_filter($tests, fn($t) => $t->canRunInParallel());

        // Run auth tests first (sequential)
        if (!empty($authTests)) {
            $this->runTestsSequentially(array_values($authTests), $runResult);
        }

        // Run remaining tests in parallel
        if (!empty($parallelTests)) {
            $this->outputProgress("Running " . count($parallelTests) . " tests in parallel...");

            // For MVP, run sequentially but log that parallel is requested
            // TODO: Implement actual parallel execution using Process or queue workers
            $this->log('warning', "[E2E TestRunner] Parallel mode requested but not yet implemented. Running sequentially.");
            $this->runTestsSequentially(array_values($parallelTests), $runResult);
        }
    }

    /**
     * Output progress message.
     *
     * @param string $message Progress message
     */
    private function outputProgress(string $message): void
    {
        if ($this->verbose) {
            echo $message . "\n";
        }
        $this->log('info', "[E2E TestRunner] " . $message);
    }

    /**
     * Log a message (gracefully handles unavailable facade).
     *
     * @param string $level Log level (info, warning, error)
     * @param string $message Log message
     * @param array $context Additional context
     */
    private function log(string $level, string $message, array $context = []): void
    {
        try {
            Log::$level($message, $context);
        } catch (\Throwable $e) {
            // Log facade not available (unit tests without Laravel bootstrap)
        }
    }

    /**
     * Get the current git commit hash.
     *
     * @return string|null Commit hash or null if not in git repo
     */
    private function getCommitHash(): ?string
    {
        $hash = @shell_exec('git rev-parse HEAD 2>/dev/null');
        if ($hash !== null) {
            $hash = trim($hash);
            return $hash !== '' ? $hash : null;
        }
        return null;
    }

    /**
     * Get metadata for all available tests.
     *
     * @return array Test metadata (name, description, timeout, parallel)
     */
    public function getAvailableTests(): array
    {
        return array_map(fn(E2ETestInterface $test) => [
            'name' => $test->getName(),
            'description' => $test->getDescription(),
            'timeout' => $test->getTimeout(),
            'parallel' => $test->canRunInParallel(),
        ], $this->tests);
    }
}
