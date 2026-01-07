<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemMonitoringService;
use App\Services\AlertManager;
use App\Models\SystemHealthMetric;
use App\Models\AlertConfiguration;
use App\Models\AlertHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SystemHealthController extends Controller
{
    private SystemMonitoringService $monitoringService;
    private AlertManager $alertManager;

    public function __construct(SystemMonitoringService $monitoringService, AlertManager $alertManager)
    {
        $this->monitoringService = $monitoringService;
        $this->alertManager = $alertManager;
    }

    /**
     * Display the main system health dashboard
     */
    public function dashboard(Request $request)
    {
        $data = [
            'page_title' => 'System Health Dashboard',
            'current_metrics' => $this->getCurrentMetrics(),
            'active_alerts' => $this->getActiveAlerts(),
            'alert_stats' => AlertHistory::getAlertStats(24),
            'system_status' => $this->getSystemStatus(),
            'refresh_interval' => config('monitoring.dashboard.refresh_interval', 30)
        ];

        return view('admin.system.dashboard', $data);
    }

    /**
     * Get real-time metrics via AJAX
     */
    public function getMetrics(Request $request)
    {
        $timeRange = $request->get('range', '1h');
        $metricType = $request->get('type');

        try {
            $metrics = [
                'timestamp' => now()->toISOString(),
                'current' => $this->getCurrentMetrics(),
                'trends' => $this->getTrendData($timeRange, $metricType),
                'alerts' => $this->getActiveAlerts(),
                'system_health' => $this->monitoringService->getSystemHealthMetrics()
            ];

            return response()->json([
                'success' => true,
                'data' => $metrics
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch metrics: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Configure alert thresholds
     */
    public function configureAlerts(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'alert_name' => 'required|string|max:100',
                'metric_type' => 'required|string',
                'component' => 'nullable|string|max:50',
                'warning_threshold' => 'required|numeric|min:0',
                'critical_threshold' => 'required|numeric|min:0',
                'notification_channels' => 'required|array',
                'check_interval' => 'required|integer|min:10',
                'escalation_delay' => 'nullable|integer|min:60',
                'escalation_channels' => 'nullable|array',
                'description' => 'nullable|string'
            ]);

            try {
                AlertConfiguration::create([
                    'alert_name' => $request->alert_name,
                    'metric_type' => $request->metric_type,
                    'component' => $request->component,
                    'warning_threshold' => $request->warning_threshold,
                    'critical_threshold' => $request->critical_threshold,
                    'notification_channels' => $request->notification_channels,
                    'check_interval' => $request->check_interval,
                    'escalation_delay' => $request->escalation_delay,
                    'escalation_channels' => $request->escalation_channels,
                    'description' => $request->description,
                    'is_active' => true
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Alert configuration created successfully'
                ]);

            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'error' => 'Failed to create alert: ' . $e->getMessage()
                ], 500);
            }
        }

        $data = [
            'page_title' => 'Configure System Alerts',
            'alert_configurations' => AlertConfiguration::with('alertHistory')->get(),
            'metric_types' => $this->getAvailableMetricTypes(),
            'notification_channels' => $this->getNotificationChannels()
        ];

        return view('admin.system.configure-alerts', $data);
    }

    /**
     * Update alert configuration
     */
    public function updateAlert(Request $request, AlertConfiguration $alert)
    {
        $request->validate([
            'warning_threshold' => 'required|numeric|min:0',
            'critical_threshold' => 'required|numeric|min:0',
            'notification_channels' => 'required|array',
            'is_active' => 'boolean',
            'check_interval' => 'required|integer|min:10',
            'escalation_delay' => 'nullable|integer|min:60',
            'description' => 'nullable|string'
        ]);

        try {
            $alert->update($request->only([
                'warning_threshold', 'critical_threshold', 'notification_channels',
                'is_active', 'check_interval', 'escalation_delay', 
                'escalation_channels', 'description'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Alert configuration updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to update alert: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete alert configuration
     */
    public function deleteAlert(AlertConfiguration $alert)
    {
        try {
            $alert->delete();

            return response()->json([
                'success' => true,
                'message' => 'Alert configuration deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to delete alert: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate system health report
     */
    public function generateReport(Request $request)
    {
        $startDate = Carbon::parse($request->get('start_date', now()->subDays(7)));
        $endDate = Carbon::parse($request->get('end_date', now()));
        $format = $request->get('format', 'json');

        try {
            $report = [
                'report_period' => [
                    'start' => $startDate->toDateString(),
                    'end' => $endDate->toDateString()
                ],
                'system_summary' => $this->getSystemSummary($startDate, $endDate),
                'alert_report' => $this->alertManager->generateAlertReport($startDate, $endDate),
                'performance_trends' => $this->getPerformanceTrends($startDate, $endDate),
                'recommendations' => $this->getSystemRecommendations()
            ];

            if ($format === 'pdf') {
                return $this->generatePdfReport($report);
            } elseif ($format === 'excel') {
                return $this->generateExcelReport($report);
            }

            return response()->json([
                'success' => true,
                'data' => $report
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to generate report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get API status for external services
     */
    public function apiStatus(Request $request)
    {
        try {
            $status = [
                'timestamp' => now()->toISOString(),
                'infobip' => $this->monitoringService->getInfobipApiMetrics(),
                'webhooks' => $this->monitoringService->getWebhookHealthStatus(),
                'database' => $this->monitoringService->getDatabasePerformanceMetrics(),
                'overall_health' => $this->monitoringService->calculateOverallHealthScore()
            ];

            return response()->json([
                'success' => true,
                'data' => $status
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch API status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Acknowledge an alert
     */
    public function acknowledgeAlert(Request $request, AlertHistory $alert)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500'
        ]);

        try {
            $acknowledged = $this->alertManager->acknowledgeAlert(
                $alert->id,
                auth()->user()->name ?? 'Admin',
                $request->notes
            );

            if ($acknowledged) {
                return response()->json([
                    'success' => true,
                    'message' => 'Alert acknowledged successfully'
                ]);
            }

            return response()->json([
                'success' => false,
                'error' => 'Alert is already acknowledged or resolved'
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to acknowledge alert: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get current system metrics
     */
    private function getCurrentMetrics(): array
    {
        return Cache::remember('dashboard_current_metrics', 60, function () {
            try {
                return [
                    'resources' => $this->monitoringService->getSystemResourceMetrics(),
                    'database' => $this->monitoringService->getDatabasePerformanceMetrics(),
                    'queue' => $this->monitoringService->getMessageProcessingStats(),
                    'webhooks' => $this->monitoringService->getWebhookHealthStatus(),
                    'api' => $this->monitoringService->getInfobipApiMetrics(),
                    'health_score' => $this->monitoringService->calculateOverallHealthScore()
                ];
            } catch (\Exception $e) {
                return [
                    'health_score' => 0,
                    'error' => $e->getMessage()
                ];
            }
        });
    }

    /**
     * Get active alerts
     */
    private function getActiveAlerts(): array
    {
        return Cache::remember('dashboard_active_alerts', 30, function () {
            return AlertHistory::getActiveAlertsWithConfig()->map(function ($alert) {
                return [
                    'id' => $alert->id,
                    'name' => $alert->alertConfiguration->alert_name,
                    'severity' => $alert->severity,
                    'metric_type' => $alert->alertConfiguration->metric_type,
                    'component' => $alert->alertConfiguration->component,
                    'trigger_value' => $alert->trigger_value,
                    'triggered_at' => $alert->triggered_at->toISOString(),
                    'was_escalated' => $alert->was_escalated,
                    'description' => $alert->alertConfiguration->description
                ];
            })->toArray();
        });
    }

    /**
     * Get trend data for charts
     */
    private function getTrendData(string $timeRange, ?string $metricType = null): array
    {
        $hours = $this->parseTimeRange($timeRange);
        
        $query = SystemHealthMetric::where('recorded_at', '>=', now()->subHours($hours))
            ->orderBy('recorded_at');

        if ($metricType) {
            $query->where('metric_type', $metricType);
        }

        return $query->get()
            ->groupBy('metric_type')
            ->map(function ($metrics) {
                return $metrics->map(function ($metric) {
                    return [
                        'timestamp' => $metric->recorded_at->timestamp * 1000, // For Chart.js
                        'value' => (float) $metric->metric_value,
                        'status' => $metric->status
                    ];
                });
            })->toArray();
    }

    /**
     * Get system status overview
     */
    private function getSystemStatus(): array
    {
        $activeAlertsCount = AlertHistory::unresolved()->count();
        $criticalAlertsCount = AlertHistory::unresolved()->critical()->count();
        
        $status = 'healthy';
        if ($criticalAlertsCount > 0) {
            $status = 'critical';
        } elseif ($activeAlertsCount > 0) {
            $status = 'warning';
        }

        return [
            'overall' => $status,
            'active_alerts' => $activeAlertsCount,
            'critical_alerts' => $criticalAlertsCount,
            'health_score' => $this->monitoringService->calculateOverallHealthScore()
        ];
    }

    /**
     * Get available metric types
     */
    private function getAvailableMetricTypes(): array
    {
        return [
            'cpu' => 'CPU Usage',
            'memory' => 'Memory Usage',
            'disk' => 'Disk Usage',
            'queue' => 'Queue Performance',
            'webhook' => 'Webhook Health',
            'api' => 'API Performance',
            'database' => 'Database Performance'
        ];
    }

    /**
     * Get notification channels
     */
    private function getNotificationChannels(): array
    {
        return [
            'email' => 'Email',
            'sms' => 'SMS',
            'slack' => 'Slack',
            'webhook' => 'Webhook'
        ];
    }

    /**
     * Parse time range string to hours
     */
    private function parseTimeRange(string $range): int
    {
        $ranges = [
            '1h' => 1,
            '6h' => 6,
            '12h' => 12,
            '24h' => 24,
            '7d' => 168,
            '30d' => 720
        ];

        return $ranges[$range] ?? 24;
    }

    /**
     * Get system summary for reports
     */
    private function getSystemSummary(Carbon $startDate, Carbon $endDate): array
    {
        $metrics = SystemHealthMetric::whereBetween('recorded_at', [$startDate, $endDate])->get();
        
        return [
            'total_metrics_collected' => $metrics->count(),
            'avg_health_score' => $metrics->where('metric_type', 'system_load')->avg('metric_value') ?? 0,
            'critical_events' => $metrics->where('status', 'critical')->count(),
            'warning_events' => $metrics->where('status', 'warning')->count(),
            'uptime_percentage' => $this->calculateUptimePercentage($startDate, $endDate)
        ];
    }

    /**
     * Get performance trends for reports
     */
    private function getPerformanceTrends(Carbon $startDate, Carbon $endDate): array
    {
        return SystemHealthMetric::whereBetween('recorded_at', [$startDate, $endDate])
            ->select('metric_type', DB::raw('AVG(metric_value) as avg_value'), DB::raw('MAX(metric_value) as max_value'))
            ->groupBy('metric_type')
            ->get()
            ->keyBy('metric_type')
            ->toArray();
    }

    /**
     * Get system recommendations
     */
    private function getSystemRecommendations(): array
    {
        $recommendations = [];
        
        // Check recent critical alerts
        $criticalAlerts = AlertHistory::critical()->recent(168)->count(); // Last week
        if ($criticalAlerts > 5) {
            $recommendations[] = [
                'type' => 'critical',
                'message' => 'High number of critical alerts this week. Consider reviewing system resources.'
            ];
        }

        // Check queue performance
        $avgQueueDepth = SystemHealthMetric::where('metric_type', 'queue')
            ->where('component', 'depth')
            ->recent(24)
            ->avg('metric_value');
        
        if ($avgQueueDepth > 500) {
            $recommendations[] = [
                'type' => 'warning',
                'message' => 'Queue depth averaging high. Consider adding more queue workers.'
            ];
        }

        return $recommendations;
    }

    /**
     * Calculate system uptime percentage
     */
    private function calculateUptimePercentage(Carbon $startDate, Carbon $endDate): float
    {
        $totalHours = $startDate->diffInHours($endDate);
        $criticalHours = AlertHistory::whereBetween('triggered_at', [$startDate, $endDate])
            ->critical()
            ->sum(DB::raw('TIMESTAMPDIFF(HOUR, triggered_at, COALESCE(resolved_at, NOW()))'));

        return $totalHours > 0 ? round((($totalHours - $criticalHours) / $totalHours) * 100, 2) : 100;
    }

    /**
     * Generate PDF report (placeholder)
     */
    private function generatePdfReport(array $data)
    {
        // Implement PDF generation using libraries like TCPDF or DomPDF
        return response()->json(['message' => 'PDF generation not yet implemented']);
    }

    /**
     * Generate Excel report (placeholder)
     */
    private function generateExcelReport(array $data)
    {
        // Implement Excel generation using libraries like PhpSpreadsheet
        return response()->json(['message' => 'Excel generation not yet implemented']);
    }
}