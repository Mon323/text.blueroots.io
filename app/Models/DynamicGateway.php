<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DynamicGateway extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_id',
        'gateway_prefill_id',
        'name',
        'weblink',
        'message_key',
        'to_mobile_key',
        'from_mobile_key',
        'mms_mobile_key',
        'voice_sms_lang_key',
        'voice_sms_voice_key',
        'headers',
        'inputs',
        'others',
        'daily_limit',
        'monthly_limit',
        'minute_limit',
        'send_limit',
        'start_time',
        'end_time',
        'offdays',
        'status',
        'updated_from_gateway_prefill',
        'prefixes',
        'global_prefix'
    ];

    protected $casts = [
        'prefixes' => 'array',
        'global_prefix' => 'boolean',
        'headers' => 'array',
        'others' => 'array',
        'inputs' => 'array',
        'offdays' => 'array'
    ];

    public function prefill(){
        return $this->belongsTo(GatewayPrefill::class, 'gateway_prefill_id', 'id')->withDefault();
    }

    /**
     * Check if this gateway can handle a specific phone number prefix
     */
    public function canHandlePrefix($phoneNumber)
    {
        // If global prefix is enabled, handle all numbers
        if ($this->global_prefix) {
            return true;
        }

        // If no specific prefixes configured, don't handle any
        if (empty($this->prefixes)) {
            return false;
        }

        // Check if phone number starts with any of the configured prefixes
        foreach ($this->prefixes as $prefix) {
            if (isset($prefix['code']) && str_starts_with($phoneNumber, $prefix['code'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get formatted prefix list for display
     */
    public function getFormattedPrefixes()
    {
        if ($this->global_prefix) {
            return 'Global/All Countries';
        }

        if (empty($this->prefixes)) {
            return 'No prefixes configured';
        }

        $formatted = [];
        foreach ($this->prefixes as $prefix) {
            if (isset($prefix['country']) && isset($prefix['code'])) {
                $formatted[] = $prefix['country'] . ' (' . $prefix['code'] . ')';
            }
        }

        return implode(', ', $formatted);
    }
}
