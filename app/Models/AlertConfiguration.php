<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'alert_name',
        'metric_type',
        'component',
        'warning_threshold',
        'critical_threshold',
        'notification_channels',
        'is_active',
        'check_interval',
        'escalation_delay',
        'escalation_channels',
        'description'
    ];

    protected $casts = [
        'warning_threshold' => 'decimal:2',
        'critical_threshold' => 'decimal:2',
        'notification_channels' => 'array',
        'escalation_channels' => 'array',
        'is_active' => 'boolean',
        'check_interval' => 'integer',
        'escalation_delay' => 'integer'
    ];

    /**
     * Relationship to alert history
     */
    public function alertHistory()
    {
        return $this->hasMany(AlertHistory::class);
    }

    /**
     * Scope for active alerts only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for specific metric type
     */
    public function scopeByMetricType($query, string $metricType)
    {
        return $query->where('metric_type', $metricType);
    }

    /**
     * Get active alerts for a specific metric type
     */
    public static function getActiveAlertsForMetric(string $metricType, ?string $component = null)
    {
        $query = static::active()->where('metric_type', $metricType);
        
        if ($component) {
            $query->where('component', $component);
        }

        return $query->get();
    }

    /**
     * Check if alert has email notifications enabled
     */
    public function hasEmailNotifications(): bool
    {
        return in_array('email', $this->notification_channels ?? []);
    }

    /**
     * Check if alert has SMS notifications enabled
     */
    public function hasSmsNotifications(): bool
    {
        return in_array('sms', $this->notification_channels ?? []);
    }

    /**
     * Check if alert has Slack notifications enabled
     */
    public function hasSlackNotifications(): bool
    {
        return in_array('slack', $this->notification_channels ?? []);
    }

    /**
     * Get unresolved alerts count
     */
    public function getUnresolvedAlertsCount(): int
    {
        return $this->alertHistory()
            ->whereNull('resolved_at')
            ->count();
    }
}
