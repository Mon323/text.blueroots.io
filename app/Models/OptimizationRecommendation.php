<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class OptimizationRecommendation extends Model
{
    use HasFactory;

    protected $fillable = [
        'recommendation_id',
        'category',
        'type',
        'title',
        'description',
        'implementation_data',
        'expected_impact',
        'confidence',
        'status',
        'requires_approval',
        'approved_by',
        'approved_at',
        'implemented_at',
        'implementation_result',
        'actual_impact',
        'feedback_score',
        'feedback_notes'
    ];

    protected $casts = [
        'implementation_data' => 'array',
        'expected_impact' => 'array',
        'implementation_result' => 'array',
        'actual_impact' => 'array',
        'confidence' => 'float',
        'feedback_score' => 'float',
        'requires_approval' => 'boolean',
        'approved_at' => 'datetime',
        'implemented_at' => 'datetime'
    ];

    // Status constants
    const STATUS_PENDING_APPROVAL = 'pending_approval';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_IMPLEMENTED = 'implemented';
    const STATUS_FAILED = 'failed';
    const STATUS_COMPLETED = 'completed';

    // Category constants
    const CATEGORY_CRITICAL = 'critical';
    const CATEGORY_HIGH = 'high';
    const CATEGORY_MEDIUM = 'medium';
    const CATEGORY_LOW = 'low';

    // Type constants
    const TYPE_PERFORMANCE = 'performance_optimization';
    const TYPE_COST = 'cost_optimization';
    const TYPE_CAPACITY = 'capacity_planning';
    const TYPE_FAILURE_PREVENTION = 'failure_prevention';
    const TYPE_QUEUE = 'queue_optimization';
    const TYPE_RESOURCE = 'resource_allocation';

    /**
     * Get the admin who approved this recommendation
     */
    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /**
     * Scope for pending approval recommendations
     */
    public function scopePendingApproval($query)
    {
        return $query->where('status', self::STATUS_PENDING_APPROVAL);
    }

    /**
     * Scope for approved recommendations
     */
    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Scope for implemented recommendations
     */
    public function scopeImplemented($query)
    {
        return $query->whereIn('status', [self::STATUS_IMPLEMENTED, self::STATUS_COMPLETED]);
    }

    /**
     * Scope for recommendations by category
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope for recommendations by type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for high-confidence recommendations
     */
    public function scopeHighConfidence($query, float $threshold = 0.8)
    {
        return $query->where('confidence', '>=', $threshold);
    }

    /**
     * Get recommendations that require approval
     */
    public function scopeRequiringApproval($query)
    {
        return $query->where('requires_approval', true);
    }

    /**
     * Get auto-applicable recommendations
     */
    public function scopeAutoApplicable($query)
    {
        return $query->where('requires_approval', false);
    }

    /**
     * Mark recommendation as approved
     */
    public function approve(int $adminId): void
    {
        $this->update([
            'status' => self::STATUS_APPROVED,
            'approved_by' => $adminId,
            'approved_at' => now()
        ]);
    }

    /**
     * Mark recommendation as rejected
     */
    public function reject(): void
    {
        $this->update([
            'status' => self::STATUS_REJECTED
        ]);
    }

    /**
     * Mark recommendation as implemented
     */
    public function markImplemented(array $implementationResult = []): void
    {
        $this->update([
            'status' => self::STATUS_IMPLEMENTED,
            'implemented_at' => now(),
            'implementation_result' => $implementationResult
        ]);
    }

    /**
     * Mark recommendation as failed
     */
    public function markFailed(array $failureDetails = []): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'implementation_result' => $failureDetails
        ]);
    }

    /**
     * Record actual impact after implementation
     */
    public function recordActualImpact(array $actualImpact, float $feedbackScore = null, string $notes = null): void
    {
        $updateData = [
            'actual_impact' => $actualImpact,
            'status' => self::STATUS_COMPLETED
        ];

        if ($feedbackScore !== null) {
            $updateData['feedback_score'] = $feedbackScore;
        }

        if ($notes !== null) {
            $updateData['feedback_notes'] = $notes;
        }

        $this->update($updateData);
    }

    /**
     * Get the expected performance improvement
     */
    public function getExpectedPerformanceImprovement(): float
    {
        return $this->expected_impact['performance_improvement'] ?? 0.0;
    }

    /**
     * Get the expected cost savings
     */
    public function getExpectedCostSavings(): float
    {
        return $this->expected_impact['cost_savings_monthly'] ?? 0.0;
    }

    /**
     * Get the implementation effort level
     */
    public function getImplementationEffort(): string
    {
        return $this->implementation_data['effort_level'] ?? 'medium';
    }

    /**
     * Get the estimated implementation time
     */
    public function getEstimatedImplementationTime(): int
    {
        return $this->expected_impact['implementation_time'] ?? 60; // minutes
    }

    /**
     * Check if recommendation is still valid (not expired)
     */
    public function isStillValid(int $validityHours = 24): bool
    {
        return $this->created_at->addHours($validityHours)->isFuture();
    }

    /**
     * Calculate ROI if implemented
     */
    public function calculateROI(): float
    {
        $costSavings = $this->getExpectedCostSavings();
        $implementationCost = $this->implementation_data['implementation_cost'] ?? 100;
        
        if ($implementationCost <= 0) {
            return $costSavings > 0 ? 100.0 : 0.0; // Infinite ROI for zero cost
        }
        
        return ($costSavings * 12) / $implementationCost; // Annual ROI
    }

    /**
     * Get priority score for ordering recommendations
     */
    public function getPriorityScore(): float
    {
        $categoryWeights = [
            self::CATEGORY_CRITICAL => 100,
            self::CATEGORY_HIGH => 75,
            self::CATEGORY_MEDIUM => 50,
            self::CATEGORY_LOW => 25
        ];
        
        $categoryScore = $categoryWeights[$this->category] ?? 25;
        $confidenceScore = $this->confidence * 25;
        $impactScore = $this->getExpectedPerformanceImprovement() * 25;
        $roiScore = min(25, $this->calculateROI() * 2.5);
        
        return $categoryScore + $confidenceScore + $impactScore + $roiScore;
    }

    /**
     * Get human-readable category name
     */
    public function getCategoryName(): string
    {
        return ucfirst($this->category);
    }

    /**
     * Get human-readable type name
     */
    public function getTypeName(): string
    {
        return ucwords(str_replace('_', ' ', $this->type));
    }

    /**
     * Get human-readable status name
     */
    public function getStatusName(): string
    {
        return ucwords(str_replace('_', ' ', $this->status));
    }

    /**
     * Get status badge class for UI
     */
    public function getStatusBadgeClass(): string
    {
        switch ($this->status) {
            case self::STATUS_PENDING_APPROVAL:
                return 'badge-warning';
            case self::STATUS_APPROVED:
                return 'badge-info';
            case self::STATUS_IMPLEMENTED:
                return 'badge-primary';
            case self::STATUS_COMPLETED:
                return 'badge-success';
            case self::STATUS_FAILED:
                return 'badge-danger';
            case self::STATUS_REJECTED:
                return 'badge-secondary';
            default:
                return 'badge-light';
        }
    }

    /**
     * Get category badge class for UI
     */
    public function getCategoryBadgeClass(): string
    {
        switch ($this->category) {
            case self::CATEGORY_CRITICAL:
                return 'badge-danger';
            case self::CATEGORY_HIGH:
                return 'badge-warning';
            case self::CATEGORY_MEDIUM:
                return 'badge-info';
            case self::CATEGORY_LOW:
                return 'badge-secondary';
            default:
                return 'badge-light';
        }
    }

    /**
     * Check if recommendation can be auto-implemented
     */
    public function canBeAutoImplemented(): bool
    {
        return !$this->requires_approval 
            && in_array($this->category, [self::CATEGORY_LOW, self::CATEGORY_MEDIUM])
            && $this->confidence >= 0.75
            && $this->status === self::STATUS_PENDING_APPROVAL;
    }

    /**
     * Get implementation parameters
     */
    public function getImplementationParameters(): array
    {
        return $this->implementation_data['parameters'] ?? [];
    }

    /**
     * Get implementation action
     */
    public function getImplementationAction(): string
    {
        return $this->implementation_data['action'] ?? '';
    }
}