<?php

namespace App\Console\Commands;

use App\Services\E2E\ResultProcessor;
use App\Services\E2E\TestRunner;
use Illuminate\Console\Command;

/**
 * RunE2ETests - Artisan command to run end-to-end browser tests.
 *
 * Provides CLI interface for:
 * - Running full E2E test suite or filtered tests
 * - Parallel or sequential execution
 * - Verbose output with test tables
 * - Scheduled or manual trigger tracking
 * - Email notifications on failure
 */
class RunE2ETests extends Command
{
    /**
     * Track if command configuration is complete.
     */
    private bool $configured = false;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:e2e
                            {--only= : Run only specific test (partial name match)}
                            {--parallel : Run tests in parallel}
                            {--email= : Override email recipients (comma-separated)}
                            {--scheduled : Mark as scheduled run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run E2E browser tests for Nexus SMS platform';

    /**
     * Create a new command instance.
     */
    public function __construct()
    {
        parent::__construct();
        $this->configured = true;
    }

    /**
     * Get the definition with verbose option available.
     *
     * When command is resolved directly via app->make() without going through
     * Artisan registration, global options like --verbose aren't available.
     * This ensures the verbose option exists for test compatibility.
     *
     * @return \Symfony\Component\Console\Input\InputDefinition
     */
    public function getDefinition(): \Symfony\Component\Console\Input\InputDefinition
    {
        // During configuration, return native definition so Laravel can add options
        if (!$this->configured) {
            return parent::getDefinition();
        }

        // When application is set, use standard behavior (includes merged global options)
        if ($this->getApplication() !== null) {
            return parent::getDefinition();
        }

        // No application and configured - return definition with verbose for tests
        $nativeDefinition = $this->getNativeDefinition();

        if ($nativeDefinition->hasOption('verbose')) {
            return $nativeDefinition;
        }

        // Create a new definition with verbose added (don't modify native)
        $testDefinition = clone $nativeDefinition;
        $testDefinition->addOption(new \Symfony\Component\Console\Input\InputOption(
            'verbose',
            'v',
            \Symfony\Component\Console\Input\InputOption::VALUE_NONE,
            'Increase the verbosity of messages'
        ));

        return $testDefinition;
    }

    /**
     * Execute the console command.
     *
     * @return int Exit code (0 = success, 1 = failure)
     */
    public function handle()
    {
        $this->info('Starting E2E Test Suite...');
        $this->newLine();

        try {
            // Parse options (verbose uses Laravel's built-in -v flag)
            $options = [
                'trigger_type' => $this->option('scheduled') ? 'scheduled' : 'manual',
                'only' => $this->option('only'),
                'parallel' => $this->option('parallel'),
                'verbose' => $this->getOutput()->isVerbose(),
            ];

            // Warn about email override (not yet implemented)
            if ($this->option('email')) {
                $this->warn('Email override not yet implemented');
            }

            // Get test runner instance (via service container for testability)
            $runner = app(TestRunner::class);

            // Show available tests if verbose
            if ($options['verbose']) {
                $tests = $runner->getAvailableTests();
                $this->table(
                    ['Test Name', 'Description', 'Timeout', 'Parallel'],
                    array_map(fn($t) => [
                        $t['name'],
                        substr($t['description'], 0, 50),
                        $t['timeout'] . 's',
                        $t['parallel'] ? 'Yes' : 'No',
                    ], $tests)
                );
                $this->newLine();
            }

            // Run tests
            $runResult = $runner->run($options);

            // Process results (via service container for testability)
            $processor = app(ResultProcessor::class);
            $processor->process($runResult);

            // Display summary
            $this->displaySummary($runResult);

            // Exit code
            return $runResult->status === 'passed' ? 0 : 1;

        } catch (\Exception $e) {
            $this->error('Test execution failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Display the test run summary.
     *
     * @param \App\Services\E2E\TestRunResult $runResult
     * @return void
     */
    private function displaySummary($runResult): void
    {
        $this->newLine();
        $this->info('Test Run Summary');
        $this->newLine();

        $this->table(
            ['Metric', 'Value'],
            [
                ['Run ID', $runResult->runId],
                ['Trigger', $runResult->triggerType],
                ['Duration', $runResult->getDurationSeconds() . 's'],
                ['Status', $runResult->status],
                ['Tests Passed', $runResult->getPassedCount()],
                ['Tests Failed', $runResult->getFailedCount()],
            ]
        );

        // Show failed tests detail
        if ($runResult->getFailedCount() > 0) {
            $this->newLine();
            $this->error('Failed Tests:');
            foreach ($runResult->getFailedTests() as $test) {
                $this->line("  - {$test->testName}");
                $this->line("    Error: {$test->errorMessage}");
                if ($test->screenshotPath) {
                    $this->line("    Screenshot: {$test->screenshotPath}");
                }
            }
        }

        $this->newLine();

        if ($runResult->status === 'passed') {
            $this->info('All tests passed!');
        } else {
            $this->error('Tests failed. Check logs for details.');
        }

        if ($runResult->artifactsPath) {
            $this->line("Full report: {$runResult->artifactsPath}");
        }
    }
}
