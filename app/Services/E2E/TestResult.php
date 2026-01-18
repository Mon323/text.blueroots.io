<?php

namespace App\Services\E2E;

/**
 * Value object representing the result of a single E2E test.
 */
class TestResult
{
    public string $testName;
    public string $status;
    public float $durationSeconds;
    public ?string $errorMessage = null;
    public ?string $screenshotPath = null;
    public ?string $logPath = null;
    public array $consoleLogs = [];
    public array $networkLogs = [];

    public function __construct(string $testName)
    {
        $this->testName = $testName;
        $this->status = 'running';
        $this->durationSeconds = 0;
    }

    public function markPassed(float $duration): void
    {
        $this->status = 'passed';
        $this->durationSeconds = $duration;
    }

    public function markFailed(string $error, float $duration): void
    {
        $this->status = 'failed';
        $this->errorMessage = $error;
        $this->durationSeconds = $duration;
    }

    public function markError(string $error, float $duration): void
    {
        $this->status = 'error';
        $this->errorMessage = $error;
        $this->durationSeconds = $duration;
    }

    public function attachScreenshot(string $path): void
    {
        $this->screenshotPath = $path;
    }

    public function attachLog(string $path): void
    {
        $this->logPath = $path;
    }

    public function toArray(): array
    {
        return [
            'test_name' => $this->testName,
            'status' => $this->status,
            'duration_seconds' => $this->durationSeconds,
            'error_message' => $this->errorMessage,
            'screenshot_path' => $this->screenshotPath,
            'log_path' => $this->logPath,
        ];
    }
}
