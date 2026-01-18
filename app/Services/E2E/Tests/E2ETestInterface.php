<?php

namespace App\Services\E2E\Tests;

use App\Services\E2E\BrowserController;
use App\Services\E2E\TestResult;

/**
 * Contract that all E2E test classes must implement.
 *
 * Defines the standard methods required for test execution,
 * metadata retrieval, and execution behavior configuration.
 */
interface E2ETestInterface
{
    /**
     * Run the test
     *
     * Executes the test using the provided browser controller
     * and returns a TestResult object with the outcome.
     *
     * @param BrowserController $browser Browser automation controller
     * @return TestResult Test execution result
     */
    public function run(BrowserController $browser): TestResult;

    /**
     * Get test name
     *
     * Returns a human-readable name for the test,
     * used in reporting and logging.
     *
     * @return string Test name
     */
    public function getName(): string;

    /**
     * Get test description
     *
     * Returns a description of what the test verifies,
     * useful for documentation and failure analysis.
     *
     * @return string Test description
     */
    public function getDescription(): string;

    /**
     * Get timeout in seconds
     *
     * Returns the maximum time the test is allowed to run
     * before being considered failed due to timeout.
     *
     * @return int Timeout in seconds
     */
    public function getTimeout(): int;

    /**
     * Should this test run in parallel mode?
     *
     * Returns whether this test can safely run alongside
     * other tests. Tests that modify shared state should
     * return false.
     *
     * @return bool True if test can run in parallel
     */
    public function canRunInParallel(): bool;
}
