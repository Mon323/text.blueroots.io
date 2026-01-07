<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SystemMonitoringService;
use App\Services\AlertManager;
use App\Models\SystemHealthMetric;
use Exception;

class EvaluateSystemAlerts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'nexus:evaluate-alerts {--collect-metrics : Also collect metrics before evaluation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluate system health metrics and trigger alerts if thresholds are exceeded';

    private SystemMonitoringService $monitoringService;
    private AlertManager $alertManager;

    public function __construct(SystemMonitoringService $monitoringService, AlertManager $alertManager)
    {
        parent::__construct();
        $this->monitoringService = $monitoringService;
        $this->alertManager = $alertManager;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $startTime = microtime(true);
        $this->info('Starting system alerts evaluation...');

        try {
            // Optionally collect fresh metrics first
            if ($this->option('collect-metrics')) {
                $this->info('Collecting current system metrics...');
                $this->collectMetrics();
            }

            // Evaluate alerts
            $this->info('Evaluating alert thresholds...');
            $alertResults = $this->alertManager->evaluateThresholds();

            // Display results
            $this->displayResults($alertResults);

            // Clean up old metrics
            $this->cleanupOldMetrics();

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $this->info("Alert evaluation completed in {$executionTime}ms");

            return Command::SUCCESS;

        } catch (Exception $e) {
            $this->error('Alert evaluation failed: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }
    }

    /**
     * Collect current system metrics
     */
    private function collectMetrics(): void
    {
        try {
            // Collect all metric types
            $metricTypes = [
                'system_health' => 'getSystemHealthMetrics',
                'resources' => 'getSystemResourceMetrics', 
                'database' => 'getDatabasePerformanceMetrics',
                'processing' => 'getMessageProcessingStats',
                'webhooks' => 'getWebhookHealthStatus',
                'api' => 'getInfobipApiMetrics'
            ];

            foreach ($metricTypes as $type => $method) {
                if (method_exists($this->monitoringService, $method)) {
                    $metrics = $this->monitoringService->$method();
                    $this->storeMetrics($type, $metrics);
                }
            }

            $this->line('✓ Metrics collected successfully');

        } catch (Exception $e) {
            $this->warn('Metric collection failed: ' . $e->getMessage());
        }
    }

    /**
     * Store metrics in database
     */
    private function storeMetrics(string $category, array $metrics): void
    {
        $timestamp = now();

        foreach ($metrics as $key => $data) {
            // Skip if not a valid metric structure
            if (!is_array($data) || !isset($data['value'])) {
                continue;
            }

            // Determine status based on thresholds
            $status = 'healthy';
            if (isset($data['threshold_critical']) && $data['value'] >= $data['threshold_critical']) {
                $status = 'critical';
            } elseif (isset($data['threshold_warning']) && $data['value'] >= $data['threshold_warning']) {
                $status = 'warning';
            }

            SystemHealthMetric::create([
                'metric_type' => $this->mapCategoryToMetricType($category, $key),
                'metric_value' => $data['value'],
                'metric_unit' => $data['unit'] ?? 'number',
                'status' => $status,
                'recorded_at' => $timestamp,
                'component' => $key,
                'metadata' => json_encode(array_except($data, ['value', 'unit'])),
                'threshold_warning' => $data['threshold_warning'] ?? null,
                'threshold_critical' => $data['threshold_critical'] ?? null
            ]);
        }
    }

    /**
     * Map category and key to metric type
     */
    private function mapCategoryToMetricType(string $category, string $key): string
    {
        $mappings = [
            'system_health' => 'system_load',
            'resources' => $this->mapResourceKey($key),
            'database' => 'database',
            'processing' => 'queue',
            'webhooks' => 'webhook',
            'api' => 'api'
        ];

        return $mappings[$category] ?? $category;
    }

    /**
     * Map resource keys to specific metric types
     */
    private function mapResourceKey(string $key): string
    {
        if (strpos($key, 'cpu') !== false) return 'cpu';
        if (strpos($key, 'memory') !== false) return 'memory';
        if (strpos($key, 'disk') !== false) return 'disk';
        return 'system_load';
    }

    /**
     * Display alert evaluation results
     */
    private function displayResults(array $alertResults): void
    {
        if (empty($alertResults)) {
            $this->info('✓ No alerts triggered - all systems healthy');
            return;
        }

        $this->warn(count($alertResults) . ' alert(s) triggered:');
        
        $criticalCount = 0;
        $warningCount = 0;

        foreach ($alertResults as $result) {
            $severity = $result['severity'];
            $icon = $severity === 'critical' ? '🚨' : '⚠️';
            
            if ($severity === 'critical') {
                $criticalCount++;
            } else {
                $warningCount++;
            }

            $this->line("{$icon} {$severity}: Alert ID {$result['alert_id']} - Value: {$result['trigger_value']} - Notifications: {$result['notifications_sent']}");
        }

        // Summary
        $this->newLine();
        if ($criticalCount > 0) {
            $this->error("🚨 {$criticalCount} critical alert(s) triggered");
        }
        if ($warningCount > 0) {
            $this->warn("⚠️ {$warningCount} warning alert(s) triggered");
        }
    }

    /**
     * Clean up old metrics to prevent database bloat
     */
    private function cleanupOldMetrics(): void
    {
        $retentionDays = config('monitoring.metrics_retention_days', 90);
        $cutoffDate = now()->subDays($retentionDays);

        $deleted = SystemHealthMetric::where('recorded_at', '<', $cutoffDate)->delete();

        if ($deleted > 0) {
            $this->line("✓ Cleaned up {$deleted} old metric records (older than {$retentionDays} days)");
        }
    }
}
