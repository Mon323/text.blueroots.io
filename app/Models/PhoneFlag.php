<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PhoneFlag extends Model
{
    use HasFactory;

    protected $fillable = [
        'phone_number',
        'phone_type',
        'total_attempts',
        'failed_attempts',
        'successful_deliveries',
        'last_error_code',
        'last_error_message',
        'is_blocked',
        'blocked_at',
        'blocked_reason',
        'first_detected_at',
        'last_detected_at',
    ];

    protected $casts = [
        'is_blocked' => 'boolean',
        'blocked_at' => 'datetime',
        'first_detected_at' => 'datetime',
        'last_detected_at' => 'datetime',
        'total_attempts' => 'integer',
        'failed_attempts' => 'integer',
        'successful_deliveries' => 'integer',
    ];

    /**
     * Scope: Get only blocked numbers
     */
    public function scopeBlocked($query)
    {
        return $query->where('is_blocked', true);
    }

    /**
     * Scope: Get only mobile numbers
     */
    public function scopeMobile($query)
    {
        return $query->where('phone_type', 'MOBILE');
    }

    /**
     * Scope: Get landline numbers
     */
    public function scopeLandline($query)
    {
        return $query->where('phone_type', 'LANDLINE');
    }

    /**
     * Scope: Get invalid numbers
     */
    public function scopeInvalid($query)
    {
        return $query->where('phone_type', 'INVALID');
    }

    /**
     * Check if a phone number is blocked
     */
    public static function isBlocked(string $phoneNumber): bool
    {
        $flag = self::where('phone_number', $phoneNumber)->first();
        return $flag ? $flag->is_blocked : false;
    }

    /**
     * Mark a number as landline and block it
     */
    public static function markAsLandline(
        string $phoneNumber,
        string $errorCode = null,
        string $errorMessage = null
    ): self {
        return self::updateOrCreate(
            ['phone_number' => $phoneNumber],
            [
                'phone_type' => 'LANDLINE',
                'is_blocked' => true,
                'blocked_at' => now(),
                'blocked_reason' => 'Landline detected via delivery report',
                'last_error_code' => $errorCode,
                'last_error_message' => $errorMessage,
                'first_detected_at' => now(),
                'last_detected_at' => now(),
            ]
        );
    }

    /**
     * Mark a number as invalid and block it
     */
    public static function markAsInvalid(
        string $phoneNumber,
        string $errorCode = null,
        string $errorMessage = null
    ): self {
        return self::updateOrCreate(
            ['phone_number' => $phoneNumber],
            [
                'phone_type' => 'INVALID',
                'is_blocked' => true,
                'blocked_at' => now(),
                'blocked_reason' => 'Invalid number detected via delivery report',
                'last_error_code' => $errorCode,
                'last_error_message' => $errorMessage,
                'first_detected_at' => now(),
                'last_detected_at' => now(),
            ]
        );
    }

    /**
     * Mark a number as mobile (successful delivery)
     */
    public static function markAsMobile(string $phoneNumber): self
    {
        $flag = self::firstOrNew(['phone_number' => $phoneNumber]);

        if (!$flag->exists) {
            $flag->phone_type = 'MOBILE';
            $flag->first_detected_at = now();
        }

        $flag->last_detected_at = now();
        $flag->save();

        return $flag;
    }

    /**
     * Record a delivery attempt
     */
    public function recordAttempt(bool $success, string $errorCode = null, string $errorMessage = null): void
    {
        $this->total_attempts++;

        if ($success) {
            $this->successful_deliveries++;
        } else {
            $this->failed_attempts++;
            $this->last_error_code = $errorCode;
            $this->last_error_message = $errorMessage;
        }

        $this->last_detected_at = now();
        $this->save();
    }

    /**
     * Get failure rate as percentage
     */
    public function getFailureRateAttribute(): float
    {
        if ($this->total_attempts === 0) {
            return 0.0;
        }

        return round(($this->failed_attempts / $this->total_attempts) * 100, 2);
    }

    /**
     * Get success rate as percentage
     */
    public function getSuccessRateAttribute(): float
    {
        if ($this->total_attempts === 0) {
            return 0.0;
        }

        return round(($this->successful_deliveries / $this->total_attempts) * 100, 2);
    }
}
