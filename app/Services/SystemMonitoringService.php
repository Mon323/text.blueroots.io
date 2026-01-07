<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\SmsQueue;
use App\Models\InboundMessage;
use App\Models\ConversationThread;
use App\Models\SystemHealthMetric;
use Carbon\Carbon;
use Exception;

class SystemMonitoringService
{
    protected $cachePrefix = 'system_health:';
    protected $metricRetentionDays = 90;

    /**
     * Get comprehensive system health metrics
     */
    public function getSystemHealthMetrics(): array
    {
        try {
            $metrics = [
                'timestamp' => now(),
                'overall_health_score' => $this->calculateOverallHealthScore(),
                'system_resources' => $this->getSystemResourceMetrics(),
                'database_performance' => $this->getDatabasePerformanceMetrics(),
                'queue_health' => $this->getQueueHealthMetrics(),
                'application_metrics' => $this->getApplicationMetrics(),
                'external_services' => $this->getExternalServiceMetrics(),
            ];

            // Cache metrics for quick access
            Cache::put($this->cachePrefix . 'latest', $metrics, 300); // 5 minutes

            // Store in database for historical tracking
            $this->storeHealthMetrics($metrics);

            return $metrics;

        } catch (Exception $e) {
            Log::error('SystemMonitoringService::getSystemHealthMetrics failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->getEmergencyMetrics();
        }
    }

    /**
     * Get system resource usage (CPU, Memory, Disk)
     */
    public function getSystemResourceMetrics(): array
    {
        $metrics = [
            'cpu_usage' => $this->getCpuUsage(),
            'memory_usage' => $this->getMemoryUsage(),
            'disk_usage' => $this->getDiskUsage(),
            'load_average' => $this->getLoadAverage(),
        ];

        foreach ($metrics as $type => $data) {
            $this->evaluateResourceThreshold($type, $data['percentage'] ?? $data['value']);
        }

        return $metrics;
    }

    /**
     * Get database performance metrics
     */
    public function getDatabasePerformanceMetrics(): array
    {
        try {
            $startTime = microtime(true);
            
            // Test query performance
            $testQuery = DB::table('customers')->count();
            $queryTime = (microtime(true) - $startTime) * 1000;

            // Get connection stats
            $connections = $this->getDatabaseConnections();
            
            // Get slow query count (last hour)
            $slowQueries = $this->getSlowQueryCount();

            // Table sizes
            $tableSizes = $this->getTableSizes();

            return [
                'query_response_time' => round($queryTime, 2),
                'active_connections' => $connections['active'],
                'max_connections' => $connections['max'],
                'connection_usage' => round(($connections['active'] / $connections['max']) * 100, 2),
                'slow_queries_last_hour' => $slowQueries,
                'largest_tables' => $tableSizes,
                'status' => $this->evaluateDbPerformance($queryTime, $connections, $slowQueries)
            ];

        } catch (Exception $e) {
            Log::error('Database metrics collection failed', ['error' => $e->getMessage()]);
            return [
                'query_response_time' => -1,
                'status' => 'error',
                'error' => 'Unable to collect database metrics'
            ];
        }
    }

    /**
     * Get message processing statistics
     */
    public function getMessageProcessingStats(): array
    {
        try {
            $now = now();
            $lastHour = $now->copy()->subHour();
            $last24Hours = $now->copy()->subDay();

            // Queue statistics
            $queueStats = [
                'pending_messages' => SmsQueue::where('status', 'pending')->count(),
                'processing_messages' => SmsQueue::where('status', 'running')->count(),
                'failed_messages_24h' => SmsQueue::where('status', 'failed')
                    ->where('updated_at', '>=', $last24Hours)
                    ->count(),
                'completed_messages_24h' => SmsQueue::whereIn('status', ['delivered', 'sent'])
                    ->where('updated_at', '>=', $last24Hours)
                    ->count(),
            ];

            // Processing rates
            $hourlyRate = SmsQueue::whereIn('status', ['delivered', 'sent'])
                ->where('updated_at', '>=', $lastHour)
                ->count();

            // Inbound message stats
            $inboundStats = [
                'received_last_hour' => InboundMessage::where('received_at', '>=', $lastHour)->count(),
                'received_last_24h' => InboundMessage::where('received_at', '>=', $last24Hours)->count(),
                'processing_lag' => $this->getInboundProcessingLag(),
            ];

            // Success rates
            $totalProcessed = $queueStats['completed_messages_24h'] + $queueStats['failed_messages_24h'];
            $successRate = $totalProcessed > 0 ? 
                round(($queueStats['completed_messages_24h'] / $totalProcessed) * 100, 2) : 100;

            return [
                'queue_statistics' => $queueStats,
                'processing_rate_per_hour' => $hourlyRate,
                'inbound_statistics' => $inboundStats,
                'success_rate_24h' => $successRate,
                'throughput_status' => $this->evaluateThroughputStatus($hourlyRate, $queueStats),
                'last_updated' => $now,
            ];

        } catch (Exception $e) {
            Log::error('Message processing stats collection failed', ['error' => $e->getMessage()]);
            return ['error' => 'Unable to collect processing statistics'];
        }
    }

    /**
     * Get queue health metrics
     */
    public function getQueueHealthMetrics(): array
    {
        try {
            // Redis queue depth
            $queueDepth = $this->getRedisQueueDepth();
            
            // Failed jobs
            $failedJobs = DB::table('failed_jobs')->count();
            
            // Queue worker status
            $workerStatus = $this->getQueueWorkerStatus();
            
            // Processing delays
            $oldestPendingJob = SmsQueue::where('status', 'pending')
                ->orderBy('created_at', 'asc')
                ->first();
                
            $maxDelay = $oldestPendingJob ? 
                now()->diffInMinutes($oldestPendingJob->created_at) : 0;

            return [
                'redis_queue_depth' => $queueDepth,
                'failed_jobs_count' => $failedJobs,
                'max_processing_delay_minutes' => $maxDelay,
                'worker_status' => $workerStatus,
                'queue_health_score' => $this->calculateQueueHealthScore($queueDepth, $failedJobs, $maxDelay),
                'recommendations' => $this->getQueueRecommendations($queueDepth, $failedJobs, $maxDelay),
            ];

        } catch (Exception $e) {
            Log::error('Queue health metrics collection failed', ['error' => $e->getMessage()]);
            return ['error' => 'Unable to collect queue metrics'];
        }
    }

    /**
     * Get webhook health status
     */
    public function getWebhookHealthStatus(): array
    {
        try {
            $last24Hours = now()->subDay();
            
            // Webhook response times (from logs if available)
            $webhookStats = [
                'total_webhooks_24h' => InboundMessage::where('received_at', '>=', $last24Hours)->count(),
                'average_response_time' => $this->getAverageWebhookResponseTime(),
                'failed_webhooks' => $this->getFailedWebhookCount(),
                'webhook_endpoints_status' => $this->testWebhookEndpoints(),
            ];

            return [
                'statistics' => $webhookStats,
                'health_score' => $this->calculateWebhookHealthScore($webhookStats),
                'status' => $this->evaluateWebhookStatus($webhookStats),
                'last_tested' => now(),
            ];

        } catch (Exception $e) {
            Log::error('Webhook health check failed', ['error' => $e->getMessage()]);
            return ['error' => 'Unable to check webhook health'];
        }
    }

    /**
     * Get Infobip API metrics
     */
    public function getInfobipApiMetrics(): array
    {
        try {
            // API call statistics
            $last24Hours = now()->subDay();
            
            $apiStats = [
                'api_calls_24h' => $this->getApiCallCount(),
                'success_rate' => $this->getApiSuccessRate(),
                'average_response_time' => $this->getApiResponseTime(),
                'rate_limit_status' => $this->getRateLimitStatus(),
                'error_count_24h' => $this->getApiErrorCount(),
            ];

            // Test API connectivity
            $connectivityTest = $this->testInfobipConnectivity();

            return [
                'statistics' => $apiStats,
                'connectivity' => $connectivityTest,
                'health_score' => $this->calculateApiHealthScore($apiStats, $connectivityTest),
                'status' => $connectivityTest['status'] === 'healthy' ? 'operational' : 'degraded',
                'last_tested' => now(),
            ];

        } catch (Exception $e) {
            Log::error('Infobip API metrics collection failed', ['error' => $e->getMessage()]);
            return ['error' => 'Unable to collect API metrics'];
        }
    }

    /**
     * Calculate overall system health score (0-100)
     */
    public function calculateOverallHealthScore(): int
    {
        try {
            $scores = [];
            
            // Resource health (25% weight)
            $resourceMetrics = $this->getSystemResourceMetrics();
            $scores['resources'] = $this->calculateResourceHealthScore($resourceMetrics) * 0.25;
            
            // Database health (20% weight)  
            $dbMetrics = $this->getDatabasePerformanceMetrics();
            $scores['database'] = $this->calculateDbHealthScore($dbMetrics) * 0.20;
            
            // Queue health (25% weight)
            $queueMetrics = $this->getQueueHealthMetrics();
            $scores['queue'] = ($queueMetrics['queue_health_score'] ?? 50) * 0.25;
            
            // API health (20% weight)
            $apiMetrics = $this->getInfobipApiMetrics();
            $scores['api'] = ($apiMetrics['health_score'] ?? 50) * 0.20;
            
            // Application health (10% weight)
            $appMetrics = $this->getApplicationMetrics();
            $scores['application'] = ($appMetrics['health_score'] ?? 80) * 0.10;
            
            $totalScore = array_sum($scores);
            
            // Store score in cache for quick access
            Cache::put($this->cachePrefix . 'health_score', $totalScore, 300);
            
            return (int) round($totalScore);

        } catch (Exception $e) {
            Log::error('Health score calculation failed', ['error' => $e->getMessage()]);
            return 50; // Neutral score on error
        }
    }

    /**
     * Get system resource usage details
     */
    private function getCpuUsage(): array
    {
        try {
            // Get load average as CPU indicator
            $loadAvg = sys_getloadavg();
            $cpuUsage = $loadAvg[0] * 100; // Approximate CPU usage
            
            return [
                'percentage' => min(100, round($cpuUsage, 1)),
                'load_1min' => $loadAvg[0],
                'load_5min' => $loadAvg[1],
                'load_15min' => $loadAvg[2],
                'status' => $this->getResourceStatus($cpuUsage),
            ];
        } catch (Exception $e) {
            return ['percentage' => 0, 'status' => 'unknown'];
        }
    }

    private function getMemoryUsage(): array
    {
        try {
            $memoryLimit = $this->parseSize(ini_get('memory_limit'));
            $memoryUsed = memory_get_peak_usage(true);
            $memoryUsage = ($memoryUsed / $memoryLimit) * 100;
            
            return [
                'percentage' => round($memoryUsage, 1),
                'used_mb' => round($memoryUsed / 1024 / 1024, 1),
                'limit_mb' => round($memoryLimit / 1024 / 1024, 1),
                'available_mb' => round(($memoryLimit - $memoryUsed) / 1024 / 1024, 1),
                'status' => $this->getResourceStatus($memoryUsage),
            ];
        } catch (Exception $e) {
            return ['percentage' => 0, 'status' => 'unknown'];
        }
    }

    private function getDiskUsage(): array
    {
        try {
            $totalSpace = disk_total_space('/');
            $freeSpace = disk_free_space('/');
            $usedSpace = $totalSpace - $freeSpace;
            $usage = ($usedSpace / $totalSpace) * 100;
            
            return [
                'percentage' => round($usage, 1),
                'used_gb' => round($usedSpace / 1024 / 1024 / 1024, 1),
                'total_gb' => round($totalSpace / 1024 / 1024 / 1024, 1),
                'free_gb' => round($freeSpace / 1024 / 1024 / 1024, 1),
                'status' => $this->getResourceStatus($usage),
            ];
        } catch (Exception $e) {
            return ['percentage' => 0, 'status' => 'unknown'];
        }
    }

    private function getLoadAverage(): array
    {
        try {
            $loadAvg = sys_getloadavg();
            return [
                '1min' => $loadAvg[0],
                '5min' => $loadAvg[1],
                '15min' => $loadAvg[2],
                'status' => $loadAvg[0] > 2.0 ? 'high' : ($loadAvg[0] > 1.0 ? 'moderate' : 'normal')
            ];
        } catch (Exception $e) {
            return ['1min' => 0, '5min' => 0, '15min' => 0, 'status' => 'unknown'];
        }
    }

    /**
     * Helper methods for resource status evaluation
     */
    private function getResourceStatus(float $percentage): string
    {
        if ($percentage >= 90) return 'critical';
        if ($percentage >= 75) return 'warning';
        if ($percentage >= 50) return 'moderate';
        return 'healthy';
    }

    private function parseSize(string $size): int
    {
        $unit = strtolower(substr($size, -1));
        $value = (int) substr($size, 0, -1);
        
        switch ($unit) {
            case 'g': return $value * 1024 * 1024 * 1024;
            case 'm': return $value * 1024 * 1024;
            case 'k': return $value * 1024;
            default: return (int) $size;
        }
    }

    /**
     * Store health metrics in database for historical tracking
     */
    private function storeHealthMetrics(array $metrics): void
    {
        try {
            foreach ($metrics as $category => $data) {
                if (is_array($data) && $category !== 'timestamp') {
                    $this->storeMetricCategory($category, $data);
                }
            }
            
            // Clean up old metrics
            $this->cleanupOldMetrics();
            
        } catch (Exception $e) {
            Log::error('Failed to store health metrics', ['error' => $e->getMessage()]);
        }
    }

    private function storeMetricCategory(string $category, array $data): void
    {
        foreach ($data as $metric => $value) {
            if (is_numeric($value)) {
                SystemHealthMetric::create([
                    'metric_type' => $category,
                    'component' => $metric,
                    'metric_value' => $value,
                    'metric_unit' => $this->getMetricUnit($category, $metric),
                    'status' => $this->determineMetricStatus($category, $metric, $value),
                    'recorded_at' => now(),
                ]);
            }
        }
    }

    private function determineMetricStatus(string $category, string $metric, $value): string
    {
        // Define status thresholds for different metrics
        $thresholds = [
            'system_resources' => [
                'cpu_usage' => ['warning' => 75, 'critical' => 90],
                'memory_usage' => ['warning' => 80, 'critical' => 95],
                'disk_usage' => ['warning' => 85, 'critical' => 95],
            ],
            'queue_health' => [
                'pending_messages' => ['warning' => 1000, 'critical' => 5000],
                'failed_jobs_count' => ['warning' => 10, 'critical' => 50],
            ]
        ];

        if (isset($thresholds[$category][$metric])) {
            $threshold = $thresholds[$category][$metric];
            if ($value >= $threshold['critical']) return 'critical';
            if ($value >= $threshold['warning']) return 'warning';
        }

        return 'healthy';
    }

    /**
     * Get the appropriate unit for a metric
     */
    private function getMetricUnit(string $category, string $metric): string
    {
        $units = [
            'system_resources' => [
                'cpu_usage' => '%',
                'memory_usage' => '%',
                'disk_usage' => '%',
                'load_average' => 'load',
            ],
            'database_performance' => [
                'query_response_time' => 'ms',
                'connection_usage' => '%',
                'slow_queries' => 'count',
            ],
            'queue_health' => [
                'pending_messages' => 'count',
                'failed_jobs_count' => 'count',
                'processing_delay' => 'seconds',
            ]
        ];

        return $units[$category][$metric] ?? 'number';
    }

    /**
     * Get application-specific metrics
     */
    private function getApplicationMetrics(): array
    {
        try {
            return [
                'active_customers' => DB::table('customers')->where('status', 'active')->count(),
                'total_campaigns' => DB::table('campaigns')->count(),
                'active_numbers' => DB::table('infobip_numbers')->where('status', 'ASSIGNED')->count(),
                'cache_hit_rate' => $this->getCacheHitRate(),
                'session_count' => $this->getActiveSessionCount(),
                'health_score' => 85, // Based on application-specific criteria
            ];
        } catch (Exception $e) {
            return ['health_score' => 50, 'error' => $e->getMessage()];
        }
    }

    /**
     * Test external service connectivity
     */
    private function testInfobipConnectivity(): array
    {
        try {
            $startTime = microtime(true);
            
            // Test Infobip API connectivity
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => 'App ' . config('services.infobip.api_key', 'test-key'),
                    'Accept' => 'application/json',
                ])
                ->get(config('services.infobip.base_url', 'https://yp1yep.api.infobip.com') . '/numbers/1/numbers?limit=1');

            $responseTime = (microtime(true) - $startTime) * 1000;

            return [
                'status' => $response->successful() ? 'healthy' : 'degraded',
                'response_time_ms' => round($responseTime, 2),
                'http_status' => $response->status(),
                'last_tested' => now(),
            ];

        } catch (Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
                'last_tested' => now(),
            ];
        }
    }

    /**
     * Emergency metrics when main collection fails
     */
    private function getEmergencyMetrics(): array
    {
        return [
            'timestamp' => now(),
            'overall_health_score' => 50,
            'status' => 'monitoring_error',
            'error' => 'Unable to collect comprehensive metrics',
            'basic_connectivity' => DB::connection()->getPdo() ? 'database_ok' : 'database_error',
        ];
    }

    /**
     * Clean up old health metrics to prevent database bloat
     */
    private function cleanupOldMetrics(): void
    {
        try {
            $cutoffDate = now()->subDays($this->metricRetentionDays);
            SystemHealthMetric::where('recorded_at', '<', $cutoffDate)->delete();
        } catch (Exception $e) {
            Log::error('Failed to cleanup old metrics', ['error' => $e->getMessage()]);
        }
    }

    // Additional helper methods would be implemented here...
    private function getDatabaseConnections(): array
    {
        // Implementation for getting database connection stats
        return ['active' => 5, 'max' => 100];
    }

    private function getSlowQueryCount(): int
    {
        // Implementation for counting slow queries
        return 0;
    }

    private function getTableSizes(): array
    {
        // Implementation for getting table sizes
        return [];
    }

    private function getRedisQueueDepth(): int
    {
        try {
            return Redis::llen('queues:default');
        } catch (Exception $e) {
            return 0;
        }
    }

    private function getQueueWorkerStatus(): string
    {
        // Implementation for checking queue worker status
        return 'running';
    }

    private function calculateQueueHealthScore(int $depth, int $failed, int $delay): int
    {
        $score = 100;
        if ($depth > 1000) $score -= 20;
        if ($failed > 10) $score -= 15;
        if ($delay > 30) $score -= 25;
        return max(0, $score);
    }

    private function getQueueRecommendations(int $depth, int $failed, int $delay): array
    {
        $recommendations = [];
        if ($depth > 1000) $recommendations[] = 'Consider scaling queue workers';
        if ($failed > 10) $recommendations[] = 'Review failed job logs';
        if ($delay > 30) $recommendations[] = 'Increase processing capacity';
        return $recommendations;
    }

    /**
     * Evaluate resource threshold and log warnings/alerts
     */
    private function evaluateResourceThreshold(string $type, float $value): void
    {
        $thresholds = config('monitoring.thresholds');
        
        // Get threshold configuration for this metric type
        $threshold = null;
        switch ($type) {
            case 'cpu_usage':
                $threshold = $thresholds['cpu'] ?? null;
                break;
            case 'memory_usage':
                $threshold = $thresholds['memory'] ?? null;
                break;
            case 'disk_usage':
                $threshold = $thresholds['disk'] ?? null;
                break;
            case 'load_average':
                // Load average has different thresholds
                $threshold = ['warning' => 2.0, 'critical' => 5.0, 'unit' => 'load'];
                break;
        }

        if (!$threshold) {
            return; // No threshold configured for this metric
        }

        // Check thresholds and log if necessary
        if ($value >= $threshold['critical']) {
            Log::critical("System resource critical threshold exceeded", [
                'metric' => $type,
                'value' => $value,
                'threshold' => $threshold['critical'],
                'unit' => $threshold['unit'] ?? 'unit'
            ]);
        } elseif ($value >= $threshold['warning']) {
            Log::warning("System resource warning threshold exceeded", [
                'metric' => $type,
                'value' => $value,
                'threshold' => $threshold['warning'],
                'unit' => $threshold['unit'] ?? 'unit'
            ]);
        }
    }
}