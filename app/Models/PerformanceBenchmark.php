<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class PerformanceBenchmark extends Model
{
    use HasFactory;

    protected $fillable = [
        'benchmark_id',
        'overall_score',
        'category_scores',
        'metric_measurements',
        'industry_comparisons',
        'historical_comparisons',
        'benchmark_summary',
        'test_parameters',
        'environment_info',
        'notes'
    ];

    protected $casts = [
        'overall_score' => 'float',
        'category_scores' => 'array',
        'metric_measurements' => 'array',
        'industry_comparisons' => 'array',
        'historical_comparisons' => 'array',
        'benchmark_summary' => 'array',
        'test_parameters' => 'array',
        'environment_info' => 'array'
    ];

    /**
     * Get benchmarks from a specific date range
     */
    public function scopeInDateRange($query, Carbon $startDate, Carbon $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Get benchmarks with score above threshold
     */
    public function scopeWithScoreAbove($query, float $threshold)
    {
        return $query->where('overall_score', '>=', $threshold);
    }

    /**
     * Get benchmarks with score below threshold
     */
    public function scopeWithScoreBelow($query, float $threshold)
    {
        return $query->where('overall_score', '<', $threshold);
    }

    /**
     * Get recent benchmarks
     */
    public function scopeRecent($query, int $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Get benchmark grade based on overall score
     */
    public function getGradeAttribute(): string
    {
        $score = $this->overall_score;
        
        if ($score >= 90) return 'A';
        if ($score >= 80) return 'B';
        if ($score >= 70) return 'C';
        if ($score >= 60) return 'D';
        return 'F';
    }

    /**
     * Get grade badge class for UI
     */
    public function getGradeBadgeClassAttribute(): string
    {
        switch ($this->grade) {
            case 'A':
                return 'badge-success';
            case 'B':
                return 'badge-info';
            case 'C':
                return 'badge-warning';
            case 'D':
                return 'badge-orange';
            case 'F':
                return 'badge-danger';
            default:
                return 'badge-secondary';
        }
    }

    /**
     * Get category score for specific category
     */
    public function getCategoryScore(string $category): ?float
    {
        $scores = $this->category_scores;
        return isset($scores[$category]) ? $scores[$category]['overall_score'] : null;
    }

    /**
     * Get metric value for specific metric
     */
    public function getMetricValue(string $category, string $metric): ?float
    {
        $measurements = $this->metric_measurements;
        return isset($measurements[$category][$metric]) ? $measurements[$category][$metric] : null;
    }

    /**
     * Get performance trend compared to previous benchmark
     */
    public function getPerformanceTrend(): array
    {
        $previousBenchmark = static::where('created_at', '<', $this->created_at)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$previousBenchmark) {
            return [
                'trend' => 'no_data',
                'change' => 0,
                'direction' => 'neutral'
            ];
        }

        $scoreDifference = $this->overall_score - $previousBenchmark->overall_score;
        $percentageChange = $previousBenchmark->overall_score > 0 
            ? ($scoreDifference / $previousBenchmark->overall_score) * 100 
            : 0;

        $direction = 'neutral';
        if ($scoreDifference > 1) {
            $direction = 'improved';
        } elseif ($scoreDifference < -1) {
            $direction = 'declined';
        }

        return [
            'trend' => $direction,
            'change' => round($percentageChange, 2),
            'direction' => $direction,
            'score_difference' => round($scoreDifference, 2)
        ];
    }

    /**
     * Get top performing categories
     */
    public function getTopCategories(int $limit = 3): array
    {
        $scores = $this->category_scores ?? [];
        
        // Sort by overall_score in descending order
        uasort($scores, function($a, $b) {
            return ($b['overall_score'] ?? 0) <=> ($a['overall_score'] ?? 0);
        });

        return array_slice($scores, 0, $limit, true);
    }

    /**
     * Get bottom performing categories
     */
    public function getBottomCategories(int $limit = 3): array
    {
        $scores = $this->category_scores ?? [];
        
        // Sort by overall_score in ascending order
        uasort($scores, function($a, $b) {
            return ($a['overall_score'] ?? 0) <=> ($b['overall_score'] ?? 0);
        });

        return array_slice($scores, 0, $limit, true);
    }

    /**
     * Get industry comparison summary
     */
    public function getIndustryComparisonSummary(): array
    {
        $comparisons = $this->industry_comparisons ?? [];
        $summary = [
            'better_than_industry' => 0,
            'worse_than_industry' => 0,
            'competitive_position' => 'unknown'
        ];

        foreach ($comparisons as $comparison) {
            $gaps = $comparison['performance_gap'] ?? [];
            
            foreach ($gaps as $gap) {
                if ($gap['performance_assessment'] === 'better') {
                    $summary['better_than_industry']++;
                } elseif ($gap['performance_assessment'] === 'worse') {
                    $summary['worse_than_industry']++;
                }
            }
        }

        // Determine overall competitive position
        $totalComparisons = $summary['better_than_industry'] + $summary['worse_than_industry'];
        if ($totalComparisons > 0) {
            $betterRatio = $summary['better_than_industry'] / $totalComparisons;
            
            if ($betterRatio >= 0.7) {
                $summary['competitive_position'] = 'leading';
            } elseif ($betterRatio >= 0.5) {
                $summary['competitive_position'] = 'competitive';
            } else {
                $summary['competitive_position'] = 'lagging';
            }
        }

        return $summary;
    }

    /**
     * Get key strengths from benchmark summary
     */
    public function getKeyStrengths(): array
    {
        $summary = $this->benchmark_summary ?? [];
        return $summary['key_strengths'] ?? [];
    }

    /**
     * Get improvement areas from benchmark summary
     */
    public function getImprovementAreas(): array
    {
        $summary = $this->benchmark_summary ?? [];
        return $summary['improvement_areas'] ?? [];
    }

    /**
     * Get recommendations from benchmark summary
     */
    public function getRecommendations(): array
    {
        $summary = $this->benchmark_summary ?? [];
        return $summary['recommendations'] ?? [];
    }

    /**
     * Check if benchmark shows performance regression
     */
    public function hasPerformanceRegression(float $threshold = -5.0): bool
    {
        $trend = $this->getPerformanceTrend();
        return $trend['change'] <= $threshold;
    }

    /**
     * Check if benchmark shows significant improvement
     */
    public function hasSignificantImprovement(float $threshold = 5.0): bool
    {
        $trend = $this->getPerformanceTrend();
        return $trend['change'] >= $threshold;
    }

    /**
     * Get formatted created date
     */
    public function getFormattedDateAttribute(): string
    {
        return $this->created_at->format('M j, Y \a\t H:i');
    }

    /**
     * Get time since benchmark was created
     */
    public function getTimeSinceAttribute(): string
    {
        return $this->created_at->diffForHumans();
    }

    /**
     * Get benchmark duration if available
     */
    public function getBenchmarkDuration(): ?string
    {
        $testParams = $this->test_parameters ?? [];
        $duration = $testParams['duration'] ?? null;
        
        if ($duration) {
            return $duration . ' seconds';
        }
        
        return null;
    }

    /**
     * Get environment information
     */
    public function getEnvironmentSummary(): string
    {
        $env = $this->environment_info ?? [];
        
        $parts = [];
        if (isset($env['php_version'])) {
            $parts[] = "PHP {$env['php_version']}";
        }
        if (isset($env['laravel_version'])) {
            $parts[] = "Laravel {$env['laravel_version']}";
        }
        if (isset($env['server_type'])) {
            $parts[] = $env['server_type'];
        }
        
        return implode(' | ', $parts) ?: 'Unknown environment';
    }

    /**
     * Export benchmark data as array
     */
    public function exportData(): array
    {
        return [
            'benchmark_id' => $this->benchmark_id,
            'date' => $this->created_at->toISOString(),
            'overall_score' => $this->overall_score,
            'grade' => $this->grade,
            'category_scores' => $this->category_scores,
            'metric_measurements' => $this->metric_measurements,
            'industry_comparisons' => $this->industry_comparisons,
            'performance_trend' => $this->getPerformanceTrend(),
            'key_strengths' => $this->getKeyStrengths(),
            'improvement_areas' => $this->getImprovementAreas(),
            'recommendations' => $this->getRecommendations()
        ];
    }

    /**
     * Get benchmarks with similar scores (within range)
     */
    public function scopeSimilarScores($query, float $range = 5.0)
    {
        return $query->whereBetween('overall_score', [
            $this->overall_score - $range,
            $this->overall_score + $range
        ])->where('id', '!=', $this->id);
    }

    /**
     * Get average score for date range
     */
    public static function getAverageScoreForPeriod(Carbon $startDate, Carbon $endDate): float
    {
        return static::inDateRange($startDate, $endDate)->avg('overall_score') ?? 0.0;
    }

    /**
     * Get best benchmark in date range
     */
    public static function getBestInPeriod(Carbon $startDate, Carbon $endDate): ?self
    {
        return static::inDateRange($startDate, $endDate)
            ->orderBy('overall_score', 'desc')
            ->first();
    }

    /**
     * Get worst benchmark in date range
     */
    public static function getWorstInPeriod(Carbon $startDate, Carbon $endDate): ?self
    {
        return static::inDateRange($startDate, $endDate)
            ->orderBy('overall_score', 'asc')
            ->first();
    }
}