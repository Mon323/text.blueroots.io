<?php

namespace App\Services\E2E;

use App\Mail\E2ETestFailure;
use App\Models\TestRun;
use App\Models\TestRunDetail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * ResultProcessor
 *
 * Responsible for processing E2E test run results:
 * - Saving test run results to the database (test_runs + test_run_details tables)
 * - Saving test artifacts (screenshots, logs)
 * - Sending email alerts on failures
 * - Updating health check cache
 */
class ResultProcessor
{
    /**
     * Process a completed test run result.
     *
     * @param TestRunResult $testRunResult
     * @return void
     */
    public function process(TestRunResult $testRunResult): void
    {
        // Save to database (wrapped in transaction)
        $testRun = $this->saveToDatabase($testRunResult);

        // Generate artifacts path and store it
        $artifactsPath = $this->saveArtifacts($testRunResult);
        $testRunResult->artifactsPath = $artifactsPath;

        // Update the test run with artifacts path
        $testRun->update(['artifacts_path' => $artifactsPath]);

        // Update health check cache
        $this->updateHealthCheck($testRunResult);

        // Send email alert if failed/error
        if (in_array($testRunResult->status, ['failed', 'error'])) {
            $emailSent = $this->sendEmailAlert($testRunResult);
            $testRun->update(['email_sent' => $emailSent]);
        }
    }

    /**
     * Save the test run result to the database.
     *
     * @param TestRunResult $testRunResult
     * @return TestRun
     */
    private function saveToDatabase(TestRunResult $testRunResult): TestRun
    {
        return DB::transaction(function () use ($testRunResult) {
            // Create the main test run record
            $testRun = TestRun::create([
                'run_id' => $testRunResult->runId,
                'trigger_type' => $testRunResult->triggerType,
                'started_at' => $testRunResult->startedAt,
                'completed_at' => $testRunResult->completedAt,
                'duration_seconds' => $testRunResult->getDurationSeconds(),
                'status' => $testRunResult->status,
                'tests_passed' => $testRunResult->getPassedCount(),
                'tests_failed' => $testRunResult->getFailedCount(),
                'email_sent' => false,
                'commit_hash' => $testRunResult->commitHash,
            ]);

            // Create detail records for each test
            foreach ($testRunResult->testResults as $testResult) {
                TestRunDetail::create([
                    'test_run_id' => $testRun->id,
                    'test_name' => $testResult->testName,
                    'status' => $testResult->status,
                    'duration_seconds' => $testResult->durationSeconds,
                    'error_message' => $testResult->errorMessage,
                    'screenshot_path' => $testResult->screenshotPath,
                    'log_path' => $testResult->logPath,
                ]);
            }

            return $testRun;
        });
    }

    /**
     * Save test artifacts (screenshots, logs) and return artifacts path.
     *
     * @param TestRunResult $testRunResult
     * @return string
     */
    private function saveArtifacts(TestRunResult $testRunResult): string
    {
        // Generate the artifacts path based on run ID
        $artifactsPath = storage_path('app/tests/' . $testRunResult->runId);

        // Ensure the directory exists
        if (!is_dir($artifactsPath)) {
            mkdir($artifactsPath, 0755, true);
        }

        return $artifactsPath;
    }

    /**
     * Send email alert for failed/error test runs.
     *
     * @param TestRunResult $testRunResult
     * @return bool Whether the email was sent successfully
     */
    private function sendEmailAlert(TestRunResult $testRunResult): bool
    {
        try {
            $recipients = config('services.e2e.alert_email', ['admin@example.com']);

            // Ensure recipients is an array
            if (!is_array($recipients)) {
                $recipients = [$recipients];
            }

            Mail::to($recipients)->send(new E2ETestFailure($testRunResult));

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to send E2E test failure email', [
                'run_id' => $testRunResult->runId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Update the health check cache with latest run data.
     *
     * @param TestRunResult $testRunResult
     * @return void
     */
    private function updateHealthCheck(TestRunResult $testRunResult): void
    {
        $cacheData = [
            'run_id' => $testRunResult->runId,
            'status' => $testRunResult->status,
            'started_at' => $testRunResult->startedAt->format('c'),
            'completed_at' => $testRunResult->completedAt ? $testRunResult->completedAt->format('c') : null,
            'duration_seconds' => $testRunResult->getDurationSeconds(),
            'tests_passed' => $testRunResult->getPassedCount(),
            'tests_failed' => $testRunResult->getFailedCount(),
            'trigger_type' => $testRunResult->triggerType,
        ];

        // Cache for 5 minutes (300 seconds)
        Cache::put('e2e_test_last_run', $cacheData, 300);
    }
}
