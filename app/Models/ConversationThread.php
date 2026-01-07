<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class ConversationThread extends Model
{
    protected $fillable = [
        'customer_id',
        'campaign_id',
        'phone_number',
        'direction',
        'message_text',
        'media_files',
        'message_id',
        'message_type',
        'message_reference',
        'is_read',
        'thread_timestamp',
    ];

    protected $casts = [
        'media_files' => 'array',
        'is_read' => 'boolean',
        'thread_timestamp' => 'datetime',
    ];

    protected $dates = [
        'thread_timestamp',
        'created_at',
        'updated_at',
    ];

    /**
     * Get the customer that owns this conversation thread.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the related inbound message if this is an inbound thread.
     */
    public function inboundMessage()
    {
        if ($this->direction === 'inbound' && $this->message_type === 'inbound') {
            return $this->belongsTo(InboundMessage::class, 'message_id');
        }
        return null;
    }

    /**
     * Get the related outbound message if this is an outbound thread.
     */
    public function outboundMessage()
    {
        if ($this->direction === 'outbound' && $this->message_type === 'outbound') {
            return $this->belongsTo(SmsQueue::class, 'message_id');
        }
        return null;
    }

    /**
     * Get the contact associated with this conversation.
     */
    public function contact()
    {
        return Contact::where('phone', $this->phone_number)
                     ->where('customer_id', $this->customer_id)
                     ->first();
    }

    /**
     * Check if this message is inbound.
     */
    public function isInbound(): bool
    {
        return $this->direction === 'inbound';
    }

    /**
     * Check if this message is outbound.
     */
    public function isOutbound(): bool
    {
        return $this->direction === 'outbound';
    }

    /**
     * Check if this message has media files.
     */
    public function hasMedia(): bool
    {
        return !empty($this->media_files);
    }

    /**
     * Mark conversation as read.
     */
    public function markAsRead(): void
    {
        $this->update(['is_read' => true]);
    }

    /**
     * Mark conversation as unread.
     */
    public function markAsUnread(): void
    {
        $this->update(['is_read' => false]);
    }

    /**
     * Create a new conversation thread from an inbound message.
     */
    public static function createFromInbound(InboundMessage $message): self
    {
        return self::create([
            'customer_id' => $message->customer_id,
            'phone_number' => $message->from_number,
            'direction' => 'inbound',
            'message_text' => $message->message_text,
            'media_files' => $message->media_files,
            'message_id' => $message->id,
            'message_type' => 'inbound',
            'is_read' => false,
            'thread_timestamp' => $message->received_at,
        ]);
    }

    /**
     * Create a new conversation thread from an outbound message.
     */
    public static function createFromOutbound(SmsQueue $message): self
    {
        return self::create([
            'customer_id' => $message->customer_id ?? $message->user_id, // Handle different column names
            'phone_number' => $message->to,
            'direction' => 'outbound',
            'message_text' => $message->message ?? $message->sms,
            'media_files' => $message->media_files ?? null,
            'message_id' => $message->id,
            'message_type' => 'outbound',
            'is_read' => true, // Outbound messages are always "read"
            'thread_timestamp' => $message->created_at,
        ]);
    }

    /**
     * Scope for conversations by customer.
     */
    public function scopeForCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    /**
     * Scope for conversation with specific phone number.
     */
    public function scopeWithPhoneNumber($query, $phoneNumber)
    {
        return $query->where('phone_number', $phoneNumber);
    }

    /**
     * Scope for unread conversations.
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope for inbound messages only.
     */
    public function scopeInbound($query)
    {
        return $query->where('direction', 'inbound');
    }

    /**
     * Scope for outbound messages only.
     */
    public function scopeOutbound($query)
    {
        return $query->where('direction', 'outbound');
    }

    /**
     * Scope for recent conversations.
     */
    public function scopeRecent($query, $hours = 24)
    {
        return $query->where('thread_timestamp', '>=', Carbon::now()->subHours($hours));
    }

    /**
     * Order by conversation thread timestamp.
     */
    public function scopeOrdered($query, $direction = 'desc')
    {
        return $query->orderBy('thread_timestamp', $direction);
    }

    /**
     * Get the campaign associated with this conversation thread.
     */
    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * Scope conversations by campaign
     */
    public function scopeByCampaign($query, $campaignId)
    {
        return $query->where('campaign_id', $campaignId);
    }

    /**
     * Get campaign context for this conversation
     */
    public function getCampaignContext()
    {
        if (!$this->campaign) {
            return null;
        }

        return [
            'campaign_id' => $this->campaign->id,
            'campaign_title' => $this->campaign->title,
            'campaign_status' => $this->campaign->status,
            'message_reference' => $this->message_reference,
        ];
    }
}