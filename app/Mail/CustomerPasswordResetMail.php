<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Customer Password Reset Email
 *
 * Sends password reset link to customers
 *
 * @package App\Mail
 * @version 2.3.0
 */
class CustomerPasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public Customer $customer;
    public string $token;
    public string $resetUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(Customer $customer, string $token)
    {
        $this->customer = $customer;
        $this->token = $token;
        $this->resetUrl = route('customer.password.reset.confirm', [
            'customer' => $customer->id,
            'token' => $token,
            'type' => 'customer'
        ]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset Your Password - Nexus SMS',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.customer-password-reset',
            with: [
                'customerName' => $this->customer->full_name,
                'resetUrl' => $this->resetUrl,
                'token' => $this->token,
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
