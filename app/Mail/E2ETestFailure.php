<?php

namespace App\Mail;

use App\Services\E2E\TestRunResult;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * E2E Test Failure Email
 *
 * Sends notification when E2E tests fail or encounter errors.
 *
 * @package App\Mail
 */
class E2ETestFailure extends Mailable
{
    use Queueable, SerializesModels;

    public TestRunResult $testRunResult;

    /**
     * Create a new message instance.
     */
    public function __construct(TestRunResult $testRunResult)
    {
        $this->testRunResult = $testRunResult;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $status = strtoupper($this->testRunResult->status);
        return new Envelope(
            subject: "[{$status}] E2E Tests Failed - Nexus SMS",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.e2e-test-failure',
            with: [
                'runId' => $this->testRunResult->runId,
                'status' => $this->testRunResult->status,
                'triggerType' => $this->testRunResult->triggerType,
                'startedAt' => $this->testRunResult->startedAt,
                'completedAt' => $this->testRunResult->completedAt,
                'durationSeconds' => $this->testRunResult->getDurationSeconds(),
                'passedCount' => $this->testRunResult->getPassedCount(),
                'failedCount' => $this->testRunResult->getFailedCount(),
                'failedTests' => $this->testRunResult->getFailedTests(),
                'artifactsPath' => $this->testRunResult->artifactsPath,
                'commitHash' => $this->testRunResult->commitHash,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
