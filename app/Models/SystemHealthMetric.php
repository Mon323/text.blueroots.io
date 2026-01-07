<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemHealthMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'metric_type',
        'metric_value',
        'metric_unit',
        'status',
        'recorded_at',
        'metadata',
        'component',
        'threshold_warning',
        'threshold_critical'
    ];

    protected $casts = [
        'metric_value' => 'decimal:2',
        'threshold_warning' => 'decimal:2',
        'threshold_critical' => 'decimal:2',
        'recorded_at' => 'datetime',
        'metadata' => 'array'
    ];

    /**
     * Scope for specific metric types
     */
    public function scopeByMetricType($query, string $metricType)
    {
        return $query->where('metric_type', $metricType);
    }

    /**
     * Scope for specific status
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for recent metrics
     */
    public function scopeRecent($query, int $minutes = 60)
    {
        return $query->where('recorded_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Scope for specific component
     */
    public function scopeByComponent($query, string $component)
    {
        return $query->where('component', $component);
    }

    /**
     * Get the latest metric for a specific type and component
     */
    public static function getLatestMetric(string $metricType, ?string $component = null)
    {
        $query = static::where('metric_type', $metricType);
        
        if ($component) {
            $query->where('component', $component);
        }

        return $query->orderBy('recorded_at', 'desc')->first();
    }

    /**
     * Get metric trend data for charts
     */
    public static function getTrendData(string $metricType, int $hours = 24, ?string $component = null)
    {
        $query = static::where('metric_type', $metricType)
            ->where('recorded_at', '>=', now()->subHours($hours));

        if ($component) {
            $query->where('component', $component);
        }

        return $query->orderBy('recorded_at')
            ->get()
            ->map(function ($metric) {
                return [
                    'timestamp' => $metric->recorded_at->timestamp,
                    'value' => (float) $metric->metric_value,
                    'status' => $metric->status
                ];
            });
    }
}
