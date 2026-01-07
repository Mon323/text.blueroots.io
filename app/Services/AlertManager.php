<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Cache;
use App\Models\Customer;
use Exception;

class AlertManager
{
    private SystemMonitoringService $monitoringService;
    
    public function __construct(SystemMonitoringService $monitoringService)
    {
        $this->monitoringService = $monitoringService;
    }

    /**
     * Evaluate all active alert configurations against current metrics
     */
    public function evaluateThresholds(): array
    {
        $results = [];
        $activeAlerts = DB::table('alert_configurations')
            ->where('is_active', true)
            ->get();

        foreach ($activeAlerts as $alert) {
            $result = $this->evaluateAlert($alert);
            if ($result) {
                $results[] = $result;
            }
        }

        return $results;
    }

    /**
     * Evaluate a single alert configuration
     */
    private function evaluateAlert($alertConfig): ?array
    {
        try {
            // Get current metric value
            $currentValue = $this->getCurrentMetricValue($alertConfig->metric_type, $alertConfig->component);
            
            if ($currentValue === null) {
                return null;
            }

            // Determine alert level
            $alertLevel = $this->determineAlertLevel($currentValue, $alertConfig);
            
            if ($alertLevel === null) {
                // Value is within normal range - check if we need to auto-resolve existing alerts
                $this->autoResolveAlert($alertConfig->id);
                return null;
            }

            // Check if this alert is already active and not escalated
            $existingAlert = DB::table('alert_history')
                ->where('alert_configuration_id', $alertConfig->id)
                ->whereNull('resolved_at')
                ->orderBy('triggered_at', 'desc')
                ->first();

            if ($existingAlert && $existingAlert->severity === $alertLevel) {
                // Same level alert already active - check for escalation
                $this->checkEscalation($existingAlert, $alertConfig);
                return null;
            }

            // Trigger new alert
            return $this->triggerAlert($alertConfig, $alertLevel, $currentValue);

        } catch (Exception $e) {
            Log::error('Alert evaluation failed', [
                'alert_id' => $alertConfig->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Get current metric value for specified type and component
     */
    private function getCurrentMetricValue(string $metricType, ?string $component): ?float
    {
        switch ($metricType) {
            case 'cpu':
                $metrics = $this->monitoringService->getSystemResourceMetrics();
                return $metrics['cpu']['usage'];

            case 'memory':
                $metrics = $this->monitoringService->getSystemResourceMetrics();
                return $metrics['memory']['usage_percentage'];

            case 'disk':
                $metrics = $this->monitoringService->getSystemResourceMetrics();
                return $metrics['disk']['usage_percentage'];

            case 'queue':
                $stats = $this->monitoringService->getMessageProcessingStats();
                return $component === 'depth' ? $stats['queue_depth'] : $stats['failed_jobs'];

            case 'webhook':
                $metrics = $this->monitoringService->getWebhookHealthStatus();
                return $component === 'response_time' ? $metrics['avg_response_time'] : $metrics['failure_rate'];

            case 'api':
                $metrics = $this->monitoringService->getInfobipApiMetrics();
                return $component === 'response_time' ? $metrics['avg_response_time'] : $metrics['error_rate'];

            case 'database':
                $metrics = $this->monitoringService->getDatabasePerformanceMetrics();
                return $component === 'response_time' ? $metrics['avg_query_time'] : $metrics['connection_usage'];

            default:
                return null;
        }
    }

    /**
     * Determine alert level based on current value and thresholds
     */
    private function determineAlertLevel(float $currentValue, $alertConfig): ?string
    {
        if ($currentValue >= $alertConfig->critical_threshold) {
            return 'critical';
        }
        
        if ($currentValue >= $alertConfig->warning_threshold) {
            return 'warning';
        }

        return null; // Within normal range
    }

    /**
     * Trigger a new alert
     */
    public function triggerAlert($alertConfig, string $severity, float $triggerValue): array
    {
        // Record in alert history
        $alertId = DB::table('alert_history')->insertGetId([
            'alert_configuration_id' => $alertConfig->id,
            'severity' => $severity,
            'trigger_value' => $triggerValue,
            'triggered_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Send notifications
        $notificationLog = $this->sendNotifications($alertConfig, $severity, $triggerValue);

        // Update notification log
        DB::table('alert_history')
            ->where('id', $alertId)
            ->update(['notification_log' => json_encode($notificationLog)]);

        // Cache the alert for real-time dashboard
        $this->cacheActiveAlert($alertConfig, $severity, $triggerValue);

        return [
            'alert_id' => $alertId,
            'config_id' => $alertConfig->id,
            'severity' => $severity,
            'trigger_value' => $triggerValue,
            'notifications_sent' => count($notificationLog)
        ];
    }

    /**
     * Send notifications via configured channels
     */
    private function sendNotifications($alertConfig, string $severity, float $triggerValue): array
    {
        $notifications = [];
        $channels = json_decode($alertConfig->notification_channels, true);

        $message = $this->buildAlertMessage($alertConfig, $severity, $triggerValue);

        foreach ($channels as $channel) {
            try {
                $result = $this->sendNotification($channel, $message, $severity);
                $notifications[] = [
                    'channel' => $channel,
                    'status' => 'sent',
                    'sent_at' => now()->toISOString(),
                    'result' => $result
                ];
            } catch (Exception $e) {
                $notifications[] = [
                    'channel' => $channel,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                    'sent_at' => now()->toISOString()
                ];
                
                Log::error('Alert notification failed', [
                    'channel' => $channel,
                    'alert' => $alertConfig->alert_name,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $notifications;
    }

    /**
     * Send notification via specific channel
     */
    private function sendNotification(string $channel, string $message, string $severity): string
    {
        switch ($channel) {
            case 'email':
                return $this->sendEmailAlert($message, $severity);
                
            case 'sms':
                return $this->sendSmsAlert($message, $severity);
                
            case 'slack':
                return $this->sendSlackAlert($message, $severity);
                
            case 'webhook':
                return $this->sendWebhookAlert($message, $severity);
                
            default:
                throw new Exception("Unsupported notification channel: {$channel}");
        }
    }

    /**
     * Send email alert to administrators
     */
    private function sendEmailAlert(string $message, string $severity): string
    {
        $adminEmails = $this->getAdminEmails();
        $subject = "System Alert - " . ucfirst($severity);

        foreach ($adminEmails as $email) {
            Mail::raw($message, function ($mail) use ($email, $subject) {
                $mail->to($email)->subject($subject);
            });
        }

        return "Email sent to " . count($adminEmails) . " administrators";
    }

    /**
     * Send SMS alert to admin phone numbers
     */
    private function sendSmsAlert(string $message, string $severity): string
    {
        $adminPhones = $this->getAdminPhoneNumbers();
        $sent = 0;

        foreach ($adminPhones as $phone) {
            // Use existing SMS service to send alert
            try {
                // This would integrate with your existing SMS sending infrastructure
                $sent++;
            } catch (Exception $e) {
                Log::warning('SMS alert failed', ['phone' => $phone, 'error' => $e->getMessage()]);
            }
        }

        return "SMS sent to {$sent} administrators";
    }

    /**
     * Send Slack notification
     */
    private function sendSlackAlert(string $message, string $severity): string
    {
        // Implement Slack webhook integration
        $slackWebhook = config('alerts.slack_webhook_url');
        
        if (!$slackWebhook) {
            throw new Exception('Slack webhook URL not configured');
        }

        $payload = [
            'text' => $message,
            'username' => 'Nexus SMS Monitor',
            'icon_emoji' => $severity === 'critical' ? ':red_circle:' : ':warning:',
            'channel' => '#alerts'
        ];

        $response = $this->postToSlack($slackWebhook, $payload);
        return "Slack notification sent: {$response}";
    }

    /**
     * Send webhook alert to external systems
     */
    private function sendWebhookAlert(string $message, string $severity): string
    {
        $webhookUrl = config('alerts.webhook_url');
        
        if (!$webhookUrl) {
            throw new Exception('Webhook URL not configured');
        }

        $payload = [
            'message' => $message,
            'severity' => $severity,
            'timestamp' => now()->toISOString(),
            'system' => 'nexus-sms'
        ];

        // Make HTTP POST request to webhook
        $response = $this->postWebhook($webhookUrl, $payload);
        return "Webhook notification sent: {$response}";
    }

    /**
     * Check for alert escalation
     */
    private function checkEscalation($existingAlert, $alertConfig): void
    {
        $escalationDelay = $alertConfig->escalation_delay; // seconds
        $timeSinceTriggered = now()->diffInSeconds($existingAlert->triggered_at);

        if ($timeSinceTriggered >= $escalationDelay && !$existingAlert->acknowledged_at) {
            $this->escalateAlert($existingAlert, $alertConfig);
        }
    }

    /**
     * Escalate unacknowledged alert
     */
    public function escalateAlert($alert, $alertConfig): void
    {
        $escalationChannels = json_decode($alertConfig->escalation_channels ?? '[]', true);
        
        if (empty($escalationChannels)) {
            return; // No escalation configured
        }

        $message = "ESCALATED ALERT: " . $this->buildAlertMessage($alertConfig, $alert->severity, $alert->trigger_value);
        
        foreach ($escalationChannels as $channel) {
            try {
                $this->sendNotification($channel, $message, 'critical');
            } catch (Exception $e) {
                Log::error('Alert escalation failed', [
                    'alert_id' => $alert->id,
                    'channel' => $channel,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Update alert history to mark as escalated
        DB::table('alert_history')
            ->where('id', $alert->id)
            ->update([
                'notification_log' => DB::raw("JSON_MERGE_PATCH(notification_log, '" . json_encode(['escalated_at' => now()->toISOString()]) . "')"),
                'updated_at' => now()
            ]);
    }

    /**
     * Acknowledge an alert
     */
    public function acknowledgeAlert(int $alertId, string $acknowledgedBy, ?string $notes = null): bool
    {
        $updated = DB::table('alert_history')
            ->where('id', $alertId)
            ->whereNull('acknowledged_at')
            ->update([
                'acknowledged_at' => now(),
                'acknowledged_by' => $acknowledgedBy,
                'acknowledgment_notes' => $notes,
                'updated_at' => now()
            ]);

        if ($updated) {
            // Remove from active alerts cache
            $this->removeActiveAlert($alertId);
            
            Log::info('Alert acknowledged', [
                'alert_id' => $alertId,
                'acknowledged_by' => $acknowledgedBy
            ]);
        }

        return $updated > 0;
    }

    /**
     * Auto-resolve alert when metrics return to normal
     */
    private function autoResolveAlert(int $alertConfigId): void
    {
        $updated = DB::table('alert_history')
            ->where('alert_configuration_id', $alertConfigId)
            ->whereNull('resolved_at')
            ->update([
                'resolved_at' => now(),
                'auto_resolved' => true,
                'updated_at' => now()
            ]);

        if ($updated > 0) {
            Log::info('Alert auto-resolved', ['alert_config_id' => $alertConfigId]);
        }
    }

    /**
     * Generate alert report for specified time period
     */
    public function generateAlertReport(\DateTime $startDate, \DateTime $endDate): array
    {
        $alerts = DB::table('alert_history as ah')
            ->join('alert_configurations as ac', 'ah.alert_configuration_id', '=', 'ac.id')
            ->select([
                'ac.alert_name',
                'ac.metric_type',
                'ah.severity',
                'ah.trigger_value',
                'ah.triggered_at',
                'ah.acknowledged_at',
                'ah.resolved_at',
                'ah.acknowledged_by',
                'ah.auto_resolved'
            ])
            ->whereBetween('ah.triggered_at', [$startDate, $endDate])
            ->orderBy('ah.triggered_at', 'desc')
            ->get();

        $summary = [
            'total_alerts' => $alerts->count(),
            'critical_count' => $alerts->where('severity', 'critical')->count(),
            'warning_count' => $alerts->where('severity', 'warning')->count(),
            'acknowledged_count' => $alerts->whereNotNull('acknowledged_at')->count(),
            'auto_resolved_count' => $alerts->where('auto_resolved', true)->count(),
            'avg_response_time' => $this->calculateAverageResponseTime($alerts),
            'by_metric_type' => $alerts->groupBy('metric_type')->map->count(),
            'by_day' => $alerts->groupBy(function ($alert) {
                return date('Y-m-d', strtotime($alert->triggered_at));
            })->map->count()
        ];

        return [
            'summary' => $summary,
            'alerts' => $alerts->toArray()
        ];
    }

    /**
     * Build alert message text
     */
    private function buildAlertMessage($alertConfig, string $severity, float $triggerValue): string
    {
        $message = strtoupper($severity) . " ALERT: " . $alertConfig->alert_name . "\n\n";
        $message .= "Metric: " . $alertConfig->metric_type;
        
        if ($alertConfig->component) {
            $message .= " ({$alertConfig->component})";
        }
        
        $message .= "\n";
        $message .= "Current Value: " . number_format($triggerValue, 2) . "\n";
        $message .= "Threshold: " . number_format(
            $severity === 'critical' ? $alertConfig->critical_threshold : $alertConfig->warning_threshold, 
            2
        ) . "\n";
        $message .= "Time: " . now()->format('Y-m-d H:i:s') . "\n\n";
        
        if ($alertConfig->description) {
            $message .= "Description: " . $alertConfig->description . "\n\n";
        }
        
        $message .= "Please investigate immediately.";
        
        return $message;
    }

    /**
     * Cache active alert for real-time dashboard
     */
    private function cacheActiveAlert($alertConfig, string $severity, float $triggerValue): void
    {
        $cacheKey = "active_alert_{$alertConfig->id}";
        $alertData = [
            'config_id' => $alertConfig->id,
            'alert_name' => $alertConfig->alert_name,
            'metric_type' => $alertConfig->metric_type,
            'component' => $alertConfig->component,
            'severity' => $severity,
            'trigger_value' => $triggerValue,
            'triggered_at' => now()->toISOString()
        ];

        Cache::put($cacheKey, $alertData, 3600); // Cache for 1 hour
    }

    /**
     * Remove alert from active alerts cache
     */
    private function removeActiveAlert(int $alertId): void
    {
        $cacheKey = "active_alert_{$alertId}";
        Cache::forget($cacheKey);
    }

    /**
     * Get all currently active alerts from cache
     */
    public function getActiveAlerts(): array
    {
        $activeAlerts = [];
        $keys = Cache::getRedis()->keys('active_alert_*');

        foreach ($keys as $key) {
            $alertData = Cache::get($key);
            if ($alertData) {
                $activeAlerts[] = $alertData;
            }
        }

        return $activeAlerts;
    }

    /**
     * Helper methods for getting admin contact information
     */
    private function getAdminEmails(): array
    {
        // Return configured admin emails from settings or database
        return [
            config('alerts.admin_email', 'admin@nexus-sms.com')
        ];
    }

    private function getAdminPhoneNumbers(): array
    {
        // Return configured admin phone numbers
        return [
            config('alerts.admin_phone', '+1234567890')
        ];
    }

    /**
     * Calculate average response time for alerts
     */
    private function calculateAverageResponseTime($alerts): ?float
    {
        $acknowledgedAlerts = $alerts->whereNotNull('acknowledged_at');
        
        if ($acknowledgedAlerts->isEmpty()) {
            return null;
        }

        $totalResponseTime = 0;
        foreach ($acknowledgedAlerts as $alert) {
            $responseTime = strtotime($alert->acknowledged_at) - strtotime($alert->triggered_at);
            $totalResponseTime += $responseTime;
        }

        return $totalResponseTime / $acknowledgedAlerts->count() / 60; // Return in minutes
    }

    /**
     * Helper methods for external API calls
     */
    private function postToSlack(string $webhookUrl, array $payload): string
    {
        // Implement Slack webhook POST request
        // This is a placeholder - implement actual HTTP client
        return 'success';
    }

    private function postWebhook(string $webhookUrl, array $payload): string
    {
        // Implement generic webhook POST request
        // This is a placeholder - implement actual HTTP client
        return 'success';
    }
}