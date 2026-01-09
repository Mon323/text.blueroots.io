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
 * Billing Request Confirmation Email to Customer
 *
 * Sends confirmation when customer requests a billing plan change
 *
 * @package App\Mail
 * @version 2.3.0
 */
class BillingRequestMail extends Mailable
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
        return new Envelope(
            subject: 'Billing Plan Request Received - Nexus SMS',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.billing-request-customer',
            with: [
                'customerName' => $this->customer->full_name,
                'planName' => $this->plan->name,
                'planPrice' => $this->plan->price,
                'planDescription' => $this->plan->description ?? '',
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
