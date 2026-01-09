<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Number Removal Admin Notification Email
 *
 * Notifies admin when customer removes a number
 *
 * @package App\Mail
 * @version 2.3.0
 */
class NumberRemovalAdminNotificationMail extends Mailable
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
        $adminEmail = get_settings('admin_email') ?? config('mail.from.address');

        return new Envelope(
            to: [$adminEmail],
            subject: 'Customer Removed Number - Nexus SMS',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.number-removal-admin',
            with: [
                'customerName' => $this->customer->full_name,
                'customerEmail' => $this->customer->email,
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
