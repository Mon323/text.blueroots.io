<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AlertHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'alert_configuration_id',
        'severity',
        'trigger_value',
        'triggered_at',
        'acknowledged_at',
        'resolved_at',
        'acknowledged_by',
        'acknowledgment_notes',
        'notification_log',
        'auto_resolved'
    ];

    protected $casts = [
        'trigger_value' => 'decimal:2',
        'triggered_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
        'notification_log' => 'array',
        'auto_resolved' => 'boolean'
    ];

    /**
     * Relationship to alert configuration
     */
    public function alertConfiguration()
    {
        return $this->belongsTo(AlertConfiguration::class);
    }

    /**
     * Scope for unresolved alerts
     */
    public function scopeUnresolved($query)
    {
        return $query->whereNull('resolved_at');
    }

    /**
     * Scope for acknowledged alerts
     */
    public function scopeAcknowledged($query)
    {
        return $query->whereNotNull('acknowledged_at');
    }

    /**
     * Scope for critical alerts
     */
    public function scopeCritical($query)
    {
        return $query->where('severity', 'critical');
    }

    /**
     * Scope for warning alerts
     */
    public function scopeWarning($query)
    {
        return $query->where('severity', 'warning');
    }

    /**
     * Scope for recent alerts
     */
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('triggered_at', '>=', now()->subHours($hours));
    }

    /**
     * Get response time in minutes
     */
    public function getResponseTimeAttribute(): ?int
    {
        if (!$this->acknowledged_at) {
            return null;
        }

        return $this->acknowledged_at->diffInMinutes($this->triggered_at);
    }

    /**
     * Get resolution time in minutes
     */
    public function getResolutionTimeAttribute(): ?int
    {
        if (!$this->resolved_at) {
            return null;
        }

        return $this->resolved_at->diffInMinutes($this->triggered_at);
    }

    /**
     * Check if alert is still active
     */
    public function getIsActiveAttribute(): bool
    {
        return is_null($this->resolved_at);
    }

    /**
     * Check if alert was escalated
     */
    public function getWasEscalatedAttribute(): bool
    {
        $log = $this->notification_log ?? [];
        return isset($log['escalated_at']);
    }

    /**
     * Get active alerts with configuration details
     */
    public static function getActiveAlertsWithConfig()
    {
        return static::with('alertConfiguration')
            ->unresolved()
            ->orderBy('triggered_at', 'desc')
            ->get();
    }

    /**
     * Get alert statistics for dashboard
     */
    public static function getAlertStats(int $hours = 24): array
    {
        $baseQuery = static::recent($hours);

        return [
            'total' => $baseQuery->count(),
            'critical' => $baseQuery->critical()->count(),
            'warning' => $baseQuery->warning()->count(),
            'unresolved' => $baseQuery->unresolved()->count(),
            'acknowledged' => $baseQuery->acknowledged()->count(),
            'auto_resolved' => $baseQuery->where('auto_resolved', true)->count(),
            'avg_response_time' => static::getAverageResponseTime($hours)
        ];
    }

    /**
     * Get average response time for acknowledged alerts
     */
    public static function getAverageResponseTime(int $hours = 24): ?float
    {
        $alerts = static::recent($hours)
            ->acknowledged()
            ->get()
            ->filter(function ($alert) {
                return !is_null($alert->response_time);
            });

        if ($alerts->isEmpty()) {
            return null;
        }

        return $alerts->avg('response_time');
    }
}
