<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Number Removal Confirmation Email
 *
 * Sends confirmation when customer removes a number
 *
 * @package App\Mail
 * @version 2.3.0
 */
class NumberRemovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public Customer $customer;
    public array $numberDetails;

    /**
     * Create a new message instance.
     */
    public function __construct(Customer $customer, array $numberDetails)
    {
        $this->customer = $customer;
        $this->numberDetails = $numberDetails;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Number Removed from Your Account - Nexus SMS',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.number-removal',
            with: [
                'customerName' => $this->customer->full_name,
                'number' => $this->numberDetails['number'],
                'removalDate' => now()->format('Y-m-d H:i:s'),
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
