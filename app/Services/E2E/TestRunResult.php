<?php

namespace App\Services\E2E;

use Illuminate\Support\Str;

/**
 * Value object representing the aggregate result of a complete test run.
 */
class TestRunResult
{
    public string $runId;
    public string $triggerType;
    public \DateTime $startedAt;
    public ?\DateTime $completedAt = null;
    public string $status = 'running';
    public array $testResults = [];
    public ?string $artifactsPath = null;
    public ?string $commitHash = null;

    public function __construct(string $triggerType)
    {
        $this->runId = (string) Str::uuid();
        $this->triggerType = $triggerType;
        $this->startedAt = new \DateTime();
    }

    public function addTestResult(TestResult $result): void
    {
        $this->testResults[] = $result;
    }

    public function complete(): void
    {
        $this->completedAt = new \DateTime();

        $hasFailures = false;
        $hasErrors = false;

        foreach ($this->testResults as $result) {
            if ($result->status === 'failed') {
                $hasFailures = true;
            }
            if ($result->status === 'error') {
                $hasErrors = true;
            }
        }

        if ($hasErrors) {
            $this->status = 'error';
        } elseif ($hasFailures) {
            $this->status = 'failed';
        } else {
            $this->status = 'passed';
        }
    }

    public function getDurationSeconds(): int
    {
        if ($this->completedAt) {
            return $this->completedAt->getTimestamp() - $this->startedAt->getTimestamp();
        }
        return 0;
    }

    public function getPassedCount(): int
    {
        return count(array_filter($this->testResults, fn($r) => $r->status === 'passed'));
    }

    public function getFailedCount(): int
    {
        return count(array_filter($this->testResults, fn($r) => $r->status === 'failed'));
    }

    public function getFailedTests(): array
    {
        return array_values(array_filter($this->testResults, fn($r) => $r->status === 'failed' || $r->status === 'error'));
    }
}
