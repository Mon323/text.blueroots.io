<?php

namespace App\Services\Enhanced;

use App\Models\SmsQueue;
use App\Models\MessageLog;
use App\Models\SystemMetric;
use App\Services\SystemMonitoringService;
use App\Services\Admin\AlertManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PredictiveMonitoringService
{
    private SystemMonitoringService $baseMonitoring;
    private AlertManager $alertManager;
    
    // Prediction models and thresholds
    private array $predictionModels = [
        'queue_depth' => [
            'window_minutes' => 30,
            'prediction_horizon' => 60,
            'alert_threshold' => 0.8
        ],
        'error_rate' => [
            'window_minutes' => 15,
            'prediction_horizon' => 30,
            'alert_threshold' => 0.15
        ],
        'throughput' => [
            'window_minutes' => 60,
            'prediction_horizon' => 120,
            'alert_threshold' => 0.3
        ]
    ];

    public function __construct(SystemMonitoringService $baseMonitoring, AlertManager $alertManager)
    {
        $this->baseMonitoring = $baseMonitoring;
        $this->alertManager = $alertManager;
    }

    /**
     * Run comprehensive predictive analysis
     */
    public function runPredictiveAnalysis(): array
    {
        $analysis = [
            'timestamp' => now(),
            'queue_predictions' => $this->predictQueueBehavior(),
            'error_predictions' => $this->predictErrorRates(),
            'throughput_predictions' => $this->predictThroughput(),
            'capacity_recommendations' => $this->generateCapacityRecommendations(),
            'trend_analysis' => $this->analyzeTrends(),
            'anomaly_detection' => $this->detectAnomalies(),
            'performance_forecast' => $this->forecastPerformance()
        ];

        // Generate predictive alerts
        $this->generatePredictiveAlerts($analysis);
        
        // Store analysis results
        $this->storeAnalysisResults($analysis);

        return $analysis;
    }

    /**
     * Predict queue behavior using trend analysis
     */
    private function predictQueueBehavior(): array
    {
        $model = $this->predictionModels['queue_depth'];
        $windowStart = now()->subMinutes($model['window_minutes']);
        
        // Collect historical queue metrics
        $queueMetrics = SystemMetric::where('metric_name', 'queue_depth')
            ->where('created_at', '>=', $windowStart)
            ->orderBy('created_at')
            ->get()
            ->pluck('metric_value', 'created_at')
            ->toArray();

        if (count($queueMetrics) < 5) {
            return ['status' => 'insufficient_data', 'confidence' => 0];
        }

        // Calculate trend using linear regression
        $trend = $this->calculateLinearTrend($queueMetrics);
        
        // Predict future queue depth
        $currentDepth = end($queueMetrics);
        $predictedDepth = $currentDepth + ($trend['slope'] * $model['prediction_horizon']);
        
        // Calculate confidence based on R-squared
        $confidence = max(0, min(1, $trend['r_squared']));
        
        // Determine risk level
        $maxCapacity = config('queue.max_capacity', 1000);
        $utilizationPrediction = $predictedDepth / $maxCapacity;
        
        $riskLevel = 'low';
        if ($utilizationPrediction > 0.8) {
            $riskLevel = 'high';
        } elseif ($utilizationPrediction > 0.6) {
            $riskLevel = 'medium';
        }

        return [
            'current_depth' => $currentDepth,
            'predicted_depth' => max(0, round($predictedDepth)),
            'trend_slope' => $trend['slope'],
            'confidence' => $confidence,
            'risk_level' => $riskLevel,
            'utilization_prediction' => $utilizationPrediction,
            'time_to_capacity' => $this->calculateTimeToCapacity($trend, $currentDepth, $maxCapacity),
            'recommendation' => $this->getQueueRecommendation($riskLevel, $utilizationPrediction)
        ];
    }

    /**
     * Predict error rates using exponential smoothing
     */
    private function predictErrorRates(): array
    {
        $model = $this->predictionModels['error_rate'];
        $windowStart = now()->subMinutes($model['window_minutes']);
        
        // Get error rate history
        $errorRates = $this->calculateHistoricalErrorRates($windowStart);
        
        if (count($errorRates) < 3) {
            return ['status' => 'insufficient_data', 'confidence' => 0];
        }

        // Apply exponential smoothing
        $smoothingFactor = 0.3;
        $forecast = $this->exponentialSmoothing($errorRates, $smoothingFactor);
        
        // Calculate prediction confidence
        $variance = $this->calculateVariance($errorRates);
        $confidence = 1 / (1 + $variance);
        
        $currentRate = end($errorRates);
        $predictedRate = $forecast;
        
        // Determine alert level
        $alertLevel = 'none';
        if ($predictedRate > 0.1) {
            $alertLevel = 'critical';
        } elseif ($predictedRate > 0.05) {
            $alertLevel = 'warning';
        }

        return [
            'current_rate' => $currentRate,
            'predicted_rate' => $predictedRate,
            'confidence' => $confidence,
            'alert_level' => $alertLevel,
            'trend' => $predictedRate > $currentRate ? 'increasing' : 'decreasing',
            'variance' => $variance,
            'recommendation' => $this->getErrorRateRecommendation($alertLevel, $predictedRate)
        ];
    }

    /**
     * Predict throughput using seasonal decomposition
     */
    private function predictThroughput(): array
    {
        $model = $this->predictionModels['throughput'];
        $windowStart = now()->subMinutes($model['window_minutes']);
        
        // Get throughput history (messages per minute)
        $throughputData = $this->calculateThroughputHistory($windowStart);
        
        if (count($throughputData) < 10) {
            return ['status' => 'insufficient_data', 'confidence' => 0];
        }

        // Decompose into trend and seasonal components
        $decomposition = $this->seasonalDecomposition($throughputData);
        
        // Predict future throughput
        $prediction = $this->forecastThroughput($decomposition, $model['prediction_horizon']);
        
        $currentThroughput = end($throughputData);
        $predictedThroughput = $prediction['value'];
        $confidence = $prediction['confidence'];
        
        // Calculate capacity utilization
        $maxThroughput = config('system.max_throughput', 100);
        $utilizationPrediction = $predictedThroughput / $maxThroughput;
        
        return [
            'current_throughput' => $currentThroughput,
            'predicted_throughput' => $predictedThroughput,
            'confidence' => $confidence,
            'utilization_prediction' => $utilizationPrediction,
            'trend' => $decomposition['trend'],
            'seasonality' => $decomposition['seasonal'],
            'capacity_headroom' => $maxThroughput - $predictedThroughput,
            'recommendation' => $this->getThroughputRecommendation($utilizationPrediction)
        ];
    }

    /**
     * Generate capacity planning recommendations
     */
    private function generateCapacityRecommendations(): array
    {
        $currentMetrics = $this->baseMonitoring->collectMetrics();
        $historicalTrends = $this->analyzeHistoricalCapacity();
        
        return [
            'queue_capacity' => $this->recommendQueueCapacity($historicalTrends),
            'worker_scaling' => $this->recommendWorkerScaling($currentMetrics),
            'storage_planning' => $this->recommendStoragePlanning(),
            'cost_optimization' => $this->recommendCostOptimization($currentMetrics),
            'performance_tuning' => $this->recommendPerformanceTuning($currentMetrics)
        ];
    }

    /**
     * Analyze system trends over multiple time periods
     */
    private function analyzeTrends(): array
    {
        return [
            'hourly' => $this->analyzeTrendPeriod('hour', 24),
            'daily' => $this->analyzeTrendPeriod('day', 7),
            'weekly' => $this->analyzeTrendPeriod('week', 4),
            'monthly' => $this->analyzeTrendPeriod('month', 3)
        ];
    }

    /**
     * Detect anomalies using statistical methods
     */
    private function detectAnomalies(): array
    {
        $metrics = ['queue_depth', 'error_rate', 'throughput', 'response_time'];
        $anomalies = [];
        
        foreach ($metrics as $metric) {
            $anomalies[$metric] = $this->detectMetricAnomalies($metric);
        }
        
        return [
            'detected_anomalies' => $anomalies,
            'anomaly_score' => $this->calculateOverallAnomalyScore($anomalies),
            'investigation_recommendations' => $this->generateAnomalyInvestigationPlan($anomalies)
        ];
    }

    /**
     * Forecast overall system performance
     */
    private function forecastPerformance(): array
    {
        $forecastHorizons = [60, 120, 360, 720]; // 1h, 2h, 6h, 12h
        $forecasts = [];
        
        foreach ($forecastHorizons as $horizon) {
            $forecasts["{$horizon}min"] = [
                'queue_utilization' => $this->forecastQueueUtilization($horizon),
                'error_probability' => $this->forecastErrorProbability($horizon),
                'throughput_capacity' => $this->forecastThroughputCapacity($horizon),
                'resource_requirements' => $this->forecastResourceRequirements($horizon)
            ];
        }
        
        return [
            'forecasts' => $forecasts,
            'confidence_intervals' => $this->calculateConfidenceIntervals($forecasts),
            'scenario_analysis' => $this->performScenarioAnalysis()
        ];
    }

    /**
     * Generate predictive alerts based on analysis
     */
    private function generatePredictiveAlerts(array $analysis): void
    {
        // Queue depth prediction alerts
        if ($analysis['queue_predictions']['risk_level'] === 'high') {
            $this->alertManager->createAlert(
                'predictive_queue_overflow',
                'high',
                "Queue depth predicted to reach {$analysis['queue_predictions']['utilization_prediction']}% capacity in {$analysis['queue_predictions']['time_to_capacity']} minutes",
                [
                    'predicted_depth' => $analysis['queue_predictions']['predicted_depth'],
                    'confidence' => $analysis['queue_predictions']['confidence'],
                    'recommendation' => $analysis['queue_predictions']['recommendation']
                ]
            );
        }
        
        // Error rate prediction alerts
        if ($analysis['error_predictions']['alert_level'] === 'critical') {
            $this->alertManager->createAlert(
                'predictive_error_spike',
                'critical',
                "Error rate predicted to increase to {$analysis['error_predictions']['predicted_rate']}%",
                [
                    'current_rate' => $analysis['error_predictions']['current_rate'],
                    'predicted_rate' => $analysis['error_predictions']['predicted_rate'],
                    'confidence' => $analysis['error_predictions']['confidence']
                ]
            );
        }
        
        // Throughput prediction alerts
        if ($analysis['throughput_predictions']['utilization_prediction'] > 0.9) {
            $this->alertManager->createAlert(
                'predictive_capacity_limit',
                'warning',
                "Throughput predicted to reach 90% of capacity",
                [
                    'predicted_utilization' => $analysis['throughput_predictions']['utilization_prediction'],
                    'capacity_headroom' => $analysis['throughput_predictions']['capacity_headroom']
                ]
            );
        }
    }

    // Helper methods for mathematical calculations
    
    private function calculateLinearTrend(array $data): array
    {
        $n = count($data);
        $x = range(1, $n);
        $y = array_values($data);
        
        $sumX = array_sum($x);
        $sumY = array_sum($y);
        $sumXY = 0;
        $sumX2 = 0;
        
        for ($i = 0; $i < $n; $i++) {
            $sumXY += $x[$i] * $y[$i];
            $sumX2 += $x[$i] * $x[$i];
        }
        
        $slope = ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
        $intercept = ($sumY - $slope * $sumX) / $n;
        
        // Calculate R-squared
        $yMean = $sumY / $n;
        $ssRes = 0;
        $ssTot = 0;
        
        for ($i = 0; $i < $n; $i++) {
            $predicted = $slope * $x[$i] + $intercept;
            $ssRes += pow($y[$i] - $predicted, 2);
            $ssTot += pow($y[$i] - $yMean, 2);
        }
        
        $rSquared = $ssTot > 0 ? 1 - ($ssRes / $ssTot) : 0;
        
        return [
            'slope' => $slope,
            'intercept' => $intercept,
            'r_squared' => max(0, $rSquared)
        ];
    }
    
    private function exponentialSmoothing(array $data, float $alpha): float
    {
        $forecast = $data[0];
        
        for ($i = 1; $i < count($data); $i++) {
            $forecast = $alpha * $data[$i] + (1 - $alpha) * $forecast;
        }
        
        return $forecast;
    }
    
    private function calculateVariance(array $data): float
    {
        $mean = array_sum($data) / count($data);
        $variance = 0;
        
        foreach ($data as $value) {
            $variance += pow($value - $mean, 2);
        }
        
        return $variance / count($data);
    }

    private function calculateTimeToCapacity(array $trend, float $current, float $capacity): ?int
    {
        if ($trend['slope'] <= 0) {
            return null; // Not trending toward capacity
        }
        
        $remaining = $capacity - $current;
        return max(0, round($remaining / $trend['slope']));
    }

    private function getQueueRecommendation(string $riskLevel, float $utilization): string
    {
        switch ($riskLevel) {
            case 'high':
                return 'Immediate action required: Scale queue workers, implement backpressure, or defer non-critical messages';
            case 'medium':
                return 'Monitor closely: Consider scaling queue workers proactively';
            default:
                return 'System operating normally: Continue monitoring';
        }
    }

    private function getErrorRateRecommendation(string $alertLevel, float $rate): string
    {
        switch ($alertLevel) {
            case 'critical':
                return 'Investigate immediately: Check gateway connectivity, review recent deployments, examine error logs';
            case 'warning':
                return 'Monitor closely: Review error patterns and consider proactive measures';
            default:
                return 'Error rate within normal parameters';
        }
    }

    private function getThroughputRecommendation(float $utilization): string
    {
        if ($utilization > 0.9) {
            return 'Capacity planning needed: Consider horizontal scaling or performance optimization';
        } elseif ($utilization > 0.7) {
            return 'Monitor capacity: Plan for potential scaling needs';
        } else {
            return 'Sufficient capacity available';
        }
    }

    // Placeholder methods for complex analysis (would be implemented based on specific requirements)
    
    private function calculateHistoricalErrorRates(Carbon $windowStart): array
    {
        // Implementation would query message logs and calculate error rates
        return [];
    }
    
    private function calculateThroughputHistory(Carbon $windowStart): array
    {
        // Implementation would calculate messages per minute over time
        return [];
    }
    
    private function seasonalDecomposition(array $data): array
    {
        // Implementation would decompose time series into trend, seasonal, and residual components
        return ['trend' => 0, 'seasonal' => [], 'residual' => []];
    }
    
    private function forecastThroughput(array $decomposition, int $horizon): array
    {
        // Implementation would forecast based on decomposed components
        return ['value' => 0, 'confidence' => 0];
    }
    
    private function analyzeHistoricalCapacity(): array
    {
        // Implementation would analyze historical capacity patterns
        return [];
    }
    
    private function recommendQueueCapacity(array $trends): array
    {
        return ['current' => 1000, 'recommended' => 1500, 'reasoning' => 'Based on growth trends'];
    }
    
    private function recommendWorkerScaling(array $metrics): array
    {
        return ['current_workers' => 5, 'recommended_workers' => 7, 'scaling_trigger' => 'queue_depth > 500'];
    }
    
    private function recommendStoragePlanning(): array
    {
        return ['current_usage' => '75%', 'growth_rate' => '5% per month', 'action_needed' => 'Plan expansion in 3 months'];
    }
    
    private function recommendCostOptimization(array $metrics): array
    {
        return ['potential_savings' => '$500/month', 'optimization_areas' => ['queue efficiency', 'worker utilization']];
    }
    
    private function recommendPerformanceTuning(array $metrics): array
    {
        return ['recommendations' => ['Increase Redis memory', 'Optimize database queries', 'Enable response caching']];
    }
    
    private function analyzeTrendPeriod(string $period, int $periods): array
    {
        return ['trend' => 'stable', 'growth_rate' => 0.05, 'volatility' => 'low'];
    }
    
    private function detectMetricAnomalies(string $metric): array
    {
        return ['anomalies_detected' => 0, 'severity' => 'none', 'pattern' => 'normal'];
    }
    
    private function calculateOverallAnomalyScore(array $anomalies): float
    {
        return 0.1; // Low anomaly score
    }
    
    private function generateAnomalyInvestigationPlan(array $anomalies): array
    {
        return ['priority' => 'low', 'actions' => ['Continue monitoring']];
    }
    
    private function forecastQueueUtilization(int $horizon): float
    {
        return 0.6; // 60% predicted utilization
    }
    
    private function forecastErrorProbability(int $horizon): float
    {
        return 0.02; // 2% predicted error rate
    }
    
    private function forecastThroughputCapacity(int $horizon): float
    {
        return 0.75; // 75% of capacity
    }
    
    private function forecastResourceRequirements(int $horizon): array
    {
        return ['cpu' => '70%', 'memory' => '65%', 'storage' => '80%'];
    }
    
    private function calculateConfidenceIntervals(array $forecasts): array
    {
        return ['95%' => [0.8, 1.2], '99%' => [0.7, 1.3]];
    }
    
    private function performScenarioAnalysis(): array
    {
        return [
            'optimistic' => ['description' => '20% above normal', 'probability' => 0.2],
            'normal' => ['description' => 'Expected performance', 'probability' => 0.6],
            'pessimistic' => ['description' => '20% below normal', 'probability' => 0.2]
        ];
    }
    
    private function storeAnalysisResults(array $analysis): void
    {
        // Store results in cache and database for historical tracking
        Cache::put('predictive_analysis_latest', $analysis, now()->addHours(2));
        
        // Store key metrics in database
        try {
            SystemMetric::create([
                'metric_name' => 'predictive_analysis_score',
                'metric_value' => $analysis['anomaly_detection']['anomaly_score'],
                'context' => json_encode($analysis),
                'created_at' => now()
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to store predictive analysis results', ['error' => $e->getMessage()]);
        }
    }
}