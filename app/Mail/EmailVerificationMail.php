<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email Verification Email
 *
 * Sends verification link when user changes email address
 *
 * @package App\Mail
 * @version 2.3.0
 */
class EmailVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $userName;
    public string $verificationToken;
    public string $verificationUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(string $userName, string $newEmail, string $verificationToken)
    {
        $this->userName = $userName;
        $this->verificationToken = $verificationToken;
        $this->verificationUrl = route('admin.email.verify', [
            'token' => $verificationToken,
            'email' => $newEmail,
        ]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify Your Email Address - Nexus SMS',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.email-verification',
            with: [
                'userName' => $this->userName,
                'verificationUrl' => $this->verificationUrl,
                'token' => $this->verificationToken,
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
