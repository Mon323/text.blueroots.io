<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class InboundMessage extends Model
{
    protected $fillable = [
        'customer_id',
        'from_number',
        'to_number',
        'message_text',
        'clean_text',
        'keyword',
        'message_type',
        'infobip_message_id',
        'received_at',
        'sms_parts',
        'media_files',
        'media_count',
        'price_per_message',
        'currency',
        'processed_at',
        'status',
        'webhook_data',
    ];

    protected $casts = [
        'media_files' => 'array',
        'webhook_data' => 'array',
        'received_at' => 'datetime',
        'processed_at' => 'datetime',
        'price_per_message' => 'decimal:6',
    ];

    protected $dates = [
        'received_at',
        'processed_at',
        'created_at',
        'updated_at',
    ];

    /**
     * Get the customer that owns this inbound message.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the contact associated with this message.
     */
    public function contact()
    {
        return Contact::where('phone', $this->from_number)
                     ->where('customer_id', $this->customer_id)
                     ->first();
    }

    /**
     * Check if this is an MMS message.
     */
    public function isMms(): bool
    {
        return $this->message_type === 'MMS';
    }

    /**
     * Check if message has media files.
     */
    public function hasMedia(): bool
    {
        return $this->media_count > 0 && !empty($this->media_files);
    }

    /**
     * Get the extracted keyword from message.
     */
    public function getKeywordAttribute($value): ?string
    {
        if ($value) {
            return strtoupper($value);
        }

        if ($this->clean_text) {
            $words = explode(' ', trim($this->clean_text));
            return strtoupper($words[0] ?? null);
        }

        return null;
    }

    /**
     * Get clean text without special characters.
     */
    public function getCleanTextAttribute($value): ?string
    {
        if ($value) {
            return $value;
        }

        if ($this->message_text) {
            return preg_replace('/[^\p{L}\p{N}\s]/u', '', $this->message_text);
        }

        return null;
    }

    /**
     * Mark message as processed.
     */
    public function markAsProcessed(): void
    {
        $this->update([
            'status' => 'processed',
            'processed_at' => now(),
        ]);
    }

    /**
     * Mark message as failed.
     */
    public function markAsFailed(): void
    {
        $this->update(['status' => 'failed']);
    }

    /**
     * Scope for unprocessed messages.
     */
    public function scopeUnprocessed($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for messages by customer.
     */
    public function scopeForCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    /**
     * Scope for messages from specific number.
     */
    public function scopeFromNumber($query, $phoneNumber)
    {
        return $query->where('from_number', $phoneNumber);
    }

    /**
     * Scope for messages to specific number.
     */
    public function scopeToNumber($query, $phoneNumber)
    {
        return $query->where('to_number', $phoneNumber);
    }

    /**
     * Scope for recent messages.
     */
    public function scopeRecent($query, $hours = 24)
    {
        return $query->where('received_at', '>=', Carbon::now()->subHours($hours));
    }
}