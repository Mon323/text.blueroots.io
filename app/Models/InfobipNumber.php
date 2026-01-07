<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class InfobipNumber extends Model
{
    protected $fillable = [
        'customer_id',
        'infobip_number_id',
        'phone_number',
        'country_code',
        'number_type',
        'capabilities',
        'monthly_cost',
        'setup_cost',
        'currency',
        'purchase_date',
        'status',
        'inbound_webhook_url',
        'configuration',
        'last_sync_at',
        'notes',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'configuration' => 'array',
        'monthly_cost' => 'decimal:4',
        'setup_cost' => 'decimal:4',
        'purchase_date' => 'datetime',
        'last_sync_at' => 'datetime',
    ];

    protected $dates = [
        'purchase_date',
        'last_sync_at',
        'created_at',
        'updated_at',
    ];

    /**
     * Get the customer that owns this phone number.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get inbound messages for this number.
     */
    public function inboundMessages()
    {
        return $this->hasMany(InboundMessage::class, 'to_number', 'phone_number')
                   ->where('customer_id', $this->customer_id);
    }

    /**
     * Get outbound messages for this number.
     */
    public function outboundMessages()
    {
        return $this->hasMany(SmsQueue::class, 'from', 'phone_number')
                   ->where('user_id', $this->customer_id);
    }

    /**
     * Get conversation threads for this number.
     */
    public function conversations()
    {
        return $this->hasMany(ConversationThread::class, 'phone_number', 'phone_number')
                   ->where('customer_id', $this->customer_id);
    }

    /**
     * Check if number is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if number supports SMS.
     */
    public function supportsSms(): bool
    {
        return in_array('SMS', $this->capabilities ?? []);
    }

    /**
     * Check if number supports MMS.
     */
    public function supportsMms(): bool
    {
        return in_array('MMS', $this->capabilities ?? []);
    }

    /**
     * Check if number supports Voice.
     */
    public function supportsVoice(): bool
    {
        return in_array('VOICE', $this->capabilities ?? []);
    }

    /**
     * Get formatted phone number.
     */
    public function getFormattedNumberAttribute(): string
    {
        $number = $this->phone_number;
        if (strlen($number) === 11 && substr($number, 0, 1) === '1') {
            // US number formatting
            return sprintf(
                '+1 (%s) %s-%s',
                substr($number, 1, 3),
                substr($number, 4, 3),
                substr($number, 7, 4)
            );
        }
        
        return '+' . $number;
    }

    /**
     * Get total cost (setup + monthly).
     */
    public function getTotalCostAttribute(): float
    {
        return ($this->setup_cost ?? 0) + ($this->monthly_cost ?? 0);
    }

    /**
     * Check if number needs sync with Infobip.
     */
    public function needsSync(): bool
    {
        if (!$this->last_sync_at) {
            return true;
        }

        return $this->last_sync_at->diffInHours(now()) > 24;
    }

    /**
     * Mark number as synced.
     */
    public function markAsSynced(): void
    {
        $this->update(['last_sync_at' => now()]);
    }

    /**
     * Activate the number.
     */
    public function activate(): void
    {
        $this->update(['status' => 'active']);
    }

    /**
     * Suspend the number.
     */
    public function suspend(): void
    {
        $this->update(['status' => 'suspended']);
    }

    /**
     * Release the number.
     */
    public function release(): void
    {
        $this->update(['status' => 'released']);
    }

    /**
     * Set webhook URL for inbound messages.
     */
    public function setWebhookUrl(string $url): void
    {
        $this->update(['inbound_webhook_url' => $url]);
    }

    /**
     * Scope for active numbers.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for numbers by customer.
     */
    public function scopeForCustomer($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    /**
     * Scope for numbers by country.
     */
    public function scopeByCountry($query, $countryCode)
    {
        return $query->where('country_code', strtoupper($countryCode));
    }

    /**
     * Scope for numbers by type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('number_type', $type);
    }

    /**
     * Scope for numbers with specific capability.
     */
    public function scopeWithCapability($query, $capability)
    {
        return $query->whereJsonContains('capabilities', strtoupper($capability));
    }

    /**
     * Scope for numbers needing sync.
     */
    public function scopeNeedsSync($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('last_sync_at')
              ->orWhere('last_sync_at', '<', Carbon::now()->subHours(24));
        });
    }
}