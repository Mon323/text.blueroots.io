<?php

namespace App\Mail;

use App\Models\Customer;
use App\Models\Number;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Number Purchase Admin Notification Email
 *
 * Notifies admin when customer requests to purchase a number
 *
 * @package App\Mail
 * @version 2.3.0
 */
class NumberPurchaseAdminNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Customer $customer;
    public Number $number;

    /**
     * Create a new message instance.
     */
    public function __construct(Customer $customer, Number $number)
    {
        $this->customer = $customer;
        $this->number = $number;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $adminEmail = get_settings('admin_email') ?? config('mail.from.address');

        return new Envelope(
            to: [$adminEmail],
            subject: 'New Number Purchase Request - Nexus SMS',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.number-purchase-admin',
            with: [
                'customerName' => $this->customer->full_name,
                'customerEmail' => $this->customer->email,
                'number' => $this->number->number,
                'numberPrice' => $this->number->price ?? 'TBD',
                'requestDate' => now()->format('Y-m-d H:i:s'),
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
