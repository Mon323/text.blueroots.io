<?php

namespace App\Services\Admin;

use App\Models\InfobipNumber;
use App\Models\Customer;
use App\Models\SmsQueue;
use App\Models\MessageLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class BillingReconciliationService
{
    /**
     * Compare actual vs estimated costs for billing reconciliation
     */
    public function compareActualVsEstimated(array $options = []): array
    {
        $period = $options['period'] ?? '30d';
        $customerId = $options['customer_id'] ?? null;
        $includeDetails = $options['include_details'] ?? true;

        $days = $this->parsePeriod($period);
        $startDate = now()->subDays($days);
        $endDate = now();

        try {
            $query = SmsQueue::where('created_at', '>=', $startDate)
                ->where('created_at', '<=', $endDate);

            if ($customerId) {
                $query->where('customer_id', $customerId);
            }

            $messages = $query->get();

            $analysis = [
                'period' => [
                    'start' => $startDate->toDateString(),
                    'end' => $endDate->toDateString(),
                    'days' => $days
                ],
                'totals' => [
                    'message_count' => $messages->count(),
                    'estimated_cost' => $messages->sum('estimated_cost') ?? 0,
                    'actual_cost' => $messages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0,
                ],
                'variance' => [],
                'breakdown' => []
            ];

            // Calculate variance
            $variance = $analysis['totals']['actual_cost'] - $analysis['totals']['estimated_cost'];
            $analysis['variance'] = [
                'amount' => round($variance, 4),
                'percentage' => $analysis['totals']['estimated_cost'] > 0 ? 
                    round(($variance / $analysis['totals']['estimated_cost']) * 100, 2) : 0,
                'type' => $variance > 0 ? 'overestimated' : ($variance < 0 ? 'underestimated' : 'accurate')
            ];

            if ($includeDetails) {
                // Breakdown by customer
                $analysis['breakdown']['by_customer'] = $this->getCustomerBreakdown($messages);
                
                // Breakdown by gateway
                $analysis['breakdown']['by_gateway'] = $this->getGatewayBreakdown($messages);
                
                // Breakdown by message type
                $analysis['breakdown']['by_type'] = $this->getMessageTypeBreakdown($messages);
                
                // Daily breakdown
                $analysis['breakdown']['daily'] = $this->getDailyBreakdown($messages, $startDate, $endDate);
            }

            // Add monthly fees for numbers
            $monthlyFees = $this->calculateMonthlyFees($customerId, $days);
            $analysis['totals']['monthly_fees'] = $monthlyFees['total'];
            $analysis['totals']['grand_total'] = $analysis['totals']['actual_cost'] + $monthlyFees['total'];

            $analysis['recommendations'] = $this->generateCostRecommendations($analysis);

            return $analysis;

        } catch (Exception $e) {
            Log::error('Billing reconciliation failed', [
                'error' => $e->getMessage(),
                'options' => $options
            ]);

            throw new Exception('Failed to perform billing reconciliation: ' . $e->getMessage());
        }
    }

    /**
     * Generate automated billing reports for customers
     */
    public function generateBillingReports(array $options = []): array
    {
        $period = $options['period'] ?? '30d';
        $format = $options['format'] ?? 'array';
        $includeNumbers = $options['include_numbers'] ?? true;
        $includeUsage = $options['include_usage'] ?? true;

        try {
            $customers = Customer::whereHas('infobipNumbers')->get();
            $reports = [];

            foreach ($customers as $customer) {
                $report = $this->generateCustomerBillingReport($customer, $period, [
                    'include_numbers' => $includeNumbers,
                    'include_usage' => $includeUsage
                ]);

                $reports[$customer->id] = $report;
            }

            $summary = $this->generateBillingSummary($reports);

            return [
                'summary' => $summary,
                'customer_reports' => $reports,
                'generated_at' => now()->toISOString(),
                'period' => $period
            ];

        } catch (Exception $e) {
            Log::error('Billing reports generation failed', [
                'error' => $e->getMessage(),
                'options' => $options
            ]);

            throw new Exception('Failed to generate billing reports: ' . $e->getMessage());
        }
    }

    /**
     * Identify unusual usage patterns and spending spikes
     */
    public function identifyAnomalies(array $options = []): array
    {
        $period = $options['period'] ?? '30d';
        $threshold = $options['threshold'] ?? 2.0; // Standard deviations
        $minimumSpend = $options['minimum_spend'] ?? 10.0; // Minimum spend to consider

        try {
            $days = $this->parsePeriod($period);
            $endDate = now();
            $startDate = $endDate->copy()->subDays($days);
            
            // Get historical data for comparison (previous period)
            $historicalStartDate = $startDate->copy()->subDays($days);
            $historicalEndDate = $startDate->copy();

            $anomalies = [
                'cost_anomalies' => $this->detectCostAnomalies($startDate, $endDate, $historicalStartDate, $historicalEndDate, $threshold, $minimumSpend),
                'usage_anomalies' => $this->detectUsageAnomalies($startDate, $endDate, $historicalStartDate, $historicalEndDate, $threshold),
                'pattern_anomalies' => $this->detectPatternAnomalies($startDate, $endDate),
                'detected_at' => now()->toISOString(),
                'period' => $period,
                'threshold' => $threshold
            ];

            return $anomalies;

        } catch (Exception $e) {
            Log::error('Anomaly detection failed', [
                'error' => $e->getMessage(),
                'options' => $options
            ]);

            throw new Exception('Failed to detect anomalies: ' . $e->getMessage());
        }
    }

    /**
     * Recommend cost optimization strategies
     */
    public function optimizeCosts(array $options = []): array
    {
        $customerId = $options['customer_id'] ?? null;
        $period = $options['period'] ?? '30d';

        try {
            $days = $this->parsePeriod($period);
            $recommendations = [
                'number_optimization' => $this->analyzeNumberUtilization($customerId, $days),
                'usage_optimization' => $this->analyzeUsagePatterns($customerId, $days),
                'cost_reduction' => $this->identifyCostReductions($customerId, $days),
                'efficiency_improvements' => $this->suggestEfficiencyImprovements($customerId, $days)
            ];

            $recommendations['summary'] = $this->generateOptimizationSummary($recommendations);
            $recommendations['potential_savings'] = $this->calculatePotentialSavings($recommendations);

            return $recommendations;

        } catch (Exception $e) {
            Log::error('Cost optimization failed', [
                'error' => $e->getMessage(),
                'options' => $options
            ]);

            throw new Exception('Failed to generate cost optimization recommendations: ' . $e->getMessage());
        }
    }

    /**
     * Reconcile Infobip billing with system records
     */
    public function reconcileInfobipBilling(array $infobipInvoiceData): array
    {
        try {
            $reconciliation = [
                'invoice_data' => $infobipInvoiceData,
                'system_data' => $this->getSystemBillingData($infobipInvoiceData['period']),
                'matches' => [],
                'discrepancies' => [],
                'summary' => []
            ];

            // Match line items
            foreach ($infobipInvoiceData['line_items'] as $lineItem) {
                $match = $this->findSystemMatch($lineItem);
                
                if ($match) {
                    $reconciliation['matches'][] = [
                        'invoice_item' => $lineItem,
                        'system_match' => $match,
                        'variance' => $lineItem['amount'] - $match['amount']
                    ];
                } else {
                    $reconciliation['discrepancies'][] = [
                        'type' => 'missing_system_record',
                        'invoice_item' => $lineItem,
                        'impact' => $lineItem['amount']
                    ];
                }
            }

            // Check for system records not in invoice
            $unmatchedSystemRecords = $this->findUnmatchedSystemRecords(
                $reconciliation['system_data'], 
                $reconciliation['matches']
            );

            foreach ($unmatchedSystemRecords as $record) {
                $reconciliation['discrepancies'][] = [
                    'type' => 'missing_invoice_item',
                    'system_record' => $record,
                    'impact' => -$record['amount'] // Negative because it's missing from invoice
                ];
            }

            // Generate summary
            $reconciliation['summary'] = [
                'invoice_total' => array_sum(array_column($infobipInvoiceData['line_items'], 'amount')),
                'system_total' => array_sum(array_column($reconciliation['system_data'], 'amount')),
                'matched_items' => count($reconciliation['matches']),
                'discrepancies_count' => count($reconciliation['discrepancies']),
                'total_variance' => array_sum(array_column($reconciliation['discrepancies'], 'impact'))
            ];

            return $reconciliation;

        } catch (Exception $e) {
            Log::error('Infobip billing reconciliation failed', [
                'error' => $e->getMessage(),
                'invoice_data' => $infobipInvoiceData
            ]);

            throw new Exception('Failed to reconcile Infobip billing: ' . $e->getMessage());
        }
    }

    /**
     * Private helper methods
     */
    private function parsePeriod(string $period): int
    {
        $periods = [
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            '365d' => 365
        ];

        return $periods[$period] ?? 30;
    }

    private function getCustomerBreakdown($messages): array
    {
        return $messages->groupBy('customer_id')->map(function ($customerMessages) {
            return [
                'message_count' => $customerMessages->count(),
                'estimated_cost' => $customerMessages->sum('estimated_cost') ?? 0,
                'actual_cost' => $customerMessages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0,
                'variance' => ($customerMessages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0) - ($customerMessages->sum('estimated_cost') ?? 0)
            ];
        })->toArray();
    }

    private function getGatewayBreakdown($messages): array
    {
        return $messages->groupBy('gateway_id')->map(function ($gatewayMessages) {
            return [
                'message_count' => $gatewayMessages->count(),
                'estimated_cost' => $gatewayMessages->sum('estimated_cost') ?? 0,
                'actual_cost' => $gatewayMessages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0,
                'variance' => ($gatewayMessages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0) - ($gatewayMessages->sum('estimated_cost') ?? 0)
            ];
        })->toArray();
    }

    private function getMessageTypeBreakdown($messages): array
    {
        return $messages->groupBy('type')->map(function ($typeMessages) {
            return [
                'message_count' => $typeMessages->count(),
                'estimated_cost' => $typeMessages->sum('estimated_cost') ?? 0,
                'actual_cost' => $typeMessages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0,
                'variance' => ($typeMessages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0) - ($typeMessages->sum('estimated_cost') ?? 0)
            ];
        })->toArray();
    }

    private function getDailyBreakdown($messages, $startDate, $endDate): array
    {
        $breakdown = [];
        $current = $startDate->copy();

        while ($current <= $endDate) {
            $dayMessages = $messages->filter(function ($message) use ($current) {
                return Carbon::parse($message->created_at)->isSameDay($current);
            });

            $breakdown[$current->toDateString()] = [
                'message_count' => $dayMessages->count(),
                'estimated_cost' => $dayMessages->sum('estimated_cost') ?? 0,
                'actual_cost' => $dayMessages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0,
                'variance' => ($dayMessages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0) - ($dayMessages->sum('estimated_cost') ?? 0)
            ];

            $current->addDay();
        }

        return $breakdown;
    }

    private function calculateMonthlyFees($customerId, $days): array
    {
        $query = InfobipNumber::query();
        
        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        $numbers = $query->get();
        $monthlyFees = $numbers->sum('monthly_cost');
        $proRatedFees = ($monthlyFees / 30) * $days;

        return [
            'total' => round($proRatedFees, 4),
            'monthly_rate' => $monthlyFees,
            'number_count' => $numbers->count()
        ];
    }

    private function generateCostRecommendations(array $analysis): array
    {
        $recommendations = [];

        // High variance recommendation
        if (abs($analysis['variance']['percentage']) > 10) {
            $recommendations[] = [
                'type' => 'variance_alert',
                'priority' => 'high',
                'message' => "Cost variance of {$analysis['variance']['percentage']}% detected. Review pricing model accuracy.",
                'action' => 'Review and update cost estimation algorithms'
            ];
        }

        // Cost trend recommendation
        if (isset($analysis['breakdown']['daily'])) {
            $dailyValues = array_values($analysis['breakdown']['daily']);
            $recentCosts = array_slice($dailyValues, -7, 7); // Last 7 days
            $avgRecentCost = array_sum(array_column($recentCosts, 'actual_cost')) / count($recentCosts);
            
            if ($avgRecentCost > ($analysis['totals']['actual_cost'] / $analysis['period']['days']) * 1.2) {
                $recommendations[] = [
                    'type' => 'cost_increase',
                    'priority' => 'medium',
                    'message' => 'Recent daily costs are 20% higher than period average.',
                    'action' => 'Investigate recent usage spikes and optimize if necessary'
                ];
            }
        }

        return $recommendations;
    }

    private function generateCustomerBillingReport($customer, $period, $options): array
    {
        $days = $this->parsePeriod($period);
        $startDate = now()->subDays($days);

        // Get customer's messages for the period
        $messages = SmsQueue::where('customer_id', $customer->id)
            ->where('created_at', '>=', $startDate)
            ->get();

        // Get customer's numbers and their costs
        $numbers = InfobipNumber::where('customer_id', $customer->id)->get();

        $report = [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'company' => $customer->company,
                'email' => $customer->email
            ],
            'period' => [
                'start' => $startDate->toDateString(),
                'end' => now()->toDateString(),
                'days' => $days
            ],
            'costs' => [
                'message_costs' => $messages->whereNotNull('actual_cost')->sum('actual_cost') ?? 0,
                'monthly_fees' => ($numbers->sum('monthly_cost') / 30) * $days,
                'total' => 0
            ],
            'usage' => [
                'messages_sent' => $messages->count(),
                'sms_count' => $messages->where('type', 'sms')->count(),
                'mms_count' => $messages->where('type', 'mms')->count(),
            ]
        ];

        $report['costs']['total'] = $report['costs']['message_costs'] + $report['costs']['monthly_fees'];

        if ($options['include_numbers']) {
            $report['numbers'] = $numbers->map(function ($number) use ($days) {
                return [
                    'phone_number' => $number->phone_number,
                    'country_code' => $number->country_code,
                    'monthly_cost' => $number->monthly_cost,
                    'period_cost' => ($number->monthly_cost / 30) * $days,
                    'status' => $number->status
                ];
            });
        }

        return $report;
    }

    private function generateBillingSummary($reports): array
    {
        $totalCustomers = count($reports);
        $totalCosts = 0;
        $totalMessages = 0;

        foreach ($reports as $report) {
            $totalCosts += $report['costs']['total'];
            $totalMessages += $report['usage']['messages_sent'];
        }

        return [
            'total_customers' => $totalCustomers,
            'total_costs' => round($totalCosts, 2),
            'total_messages' => $totalMessages,
            'avg_cost_per_customer' => $totalCustomers > 0 ? round($totalCosts / $totalCustomers, 2) : 0,
            'avg_cost_per_message' => $totalMessages > 0 ? round($totalCosts / $totalMessages, 4) : 0
        ];
    }

    // Placeholder methods for anomaly detection and optimization
    private function detectCostAnomalies($startDate, $endDate, $historicalStartDate, $historicalEndDate, $threshold, $minimumSpend): array
    {
        // Implementation would analyze cost patterns and detect anomalies
        return [];
    }

    private function detectUsageAnomalies($startDate, $endDate, $historicalStartDate, $historicalEndDate, $threshold): array
    {
        // Implementation would analyze usage patterns and detect anomalies
        return [];
    }

    private function detectPatternAnomalies($startDate, $endDate): array
    {
        // Implementation would detect unusual sending patterns (time, frequency, etc.)
        return [];
    }

    private function analyzeNumberUtilization($customerId, $days): array
    {
        // Implementation would analyze number utilization and suggest optimizations
        return ['recommendations' => []];
    }

    private function analyzeUsagePatterns($customerId, $days): array
    {
        // Implementation would analyze usage patterns for optimization
        return ['recommendations' => []];
    }

    private function identifyCostReductions($customerId, $days): array
    {
        // Implementation would identify potential cost reductions
        return ['recommendations' => []];
    }

    private function suggestEfficiencyImprovements($customerId, $days): array
    {
        // Implementation would suggest efficiency improvements
        return ['recommendations' => []];
    }

    private function generateOptimizationSummary($recommendations): array
    {
        return ['total_recommendations' => 0];
    }

    private function calculatePotentialSavings($recommendations): array
    {
        return ['estimated_monthly_savings' => 0];
    }

    private function getSystemBillingData($period): array
    {
        // Implementation would get system billing data for reconciliation
        return [];
    }

    private function findSystemMatch($lineItem): ?array
    {
        // Implementation would find matching system record for invoice line item
        return null;
    }

    private function findUnmatchedSystemRecords($systemData, $matches): array
    {
        // Implementation would find system records not matched to invoice items
        return [];
    }
}