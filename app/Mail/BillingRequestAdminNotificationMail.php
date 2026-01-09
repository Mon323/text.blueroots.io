<?php

namespace App\Mail;

use App\Models\Customer;
use App\Models\Plan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Billing Request Admin Notification Email
 *
 * Notifies admin when customer requests a billing plan change
 *
 * @package App\Mail
 * @version 2.3.0
 */
class BillingRequestAdminNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Customer $customer;
    public Plan $plan;

    /**
     * Create a new message instance.
     */
    public function __construct(Customer $customer, Plan $plan)
    {
        $this->customer = $customer;
        $this->plan = $plan;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $adminEmail = get_settings('admin_email') ?? config('mail.from.address');

        return new Envelope(
            to: [$adminEmail],
            subject: 'New Billing Plan Request - Nexus SMS',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.billing-request-admin',
            with: [
                'customerName' => $this->customer->full_name,
                'customerEmail' => $this->customer->email,
                'planName' => $this->plan->name,
                'planPrice' => $this->plan->price,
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
