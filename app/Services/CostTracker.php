<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class CostTracker
{
    /**
     * Track message cost from delivery reports
     */
    public function trackMessageCost($data)
    {
        try {
            Log::info('Tracking message cost', [
                'message_id' => $data['message_id'],
                'cost' => $data['cost'],
                'currency' => $data['currency'],
                'type' => $data['message_type']
            ]);

            // Insert into cost tracking table
            DB::table('message_costs')->insert([
                'message_id' => $data['message_id'],
                'customer_id' => $data['customer_id'],
                'message_type' => $data['message_type'],
                'cost' => $data['cost'],
                'currency' => $data['currency'],
                'sms_parts' => $data['sms_parts'] ?? 1,
                'gateway_id' => $data['gateway_id'],
                'delivered_at' => $data['delivered_at'],
                'status' => $data['status'],
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Update customer balance/usage if needed
            $this->updateCustomerUsage($data['customer_id'], $data['cost'], $data['currency']);

            // Update cost statistics in cache
            $this->updateCostStatistics($data);

            Log::info('Message cost tracked successfully', [
                'message_id' => $data['message_id'],
                'cost' => $data['cost']
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to track message cost: ' . $e->getMessage(), [
                'data' => $data
            ]);
        }
    }

    /**
     * Get cost statistics for a customer
     */
    public function getCustomerCostStats($customerId, $period = '30_days')
    {
        $cacheKey = "cost_stats:customer_{$customerId}:{$period}";
        
        return Cache::remember($cacheKey, 1800, function () use ($customerId, $period) {
            $dateRange = $this->getDateRange($period);
            
            $stats = DB::table('message_costs')
                ->where('customer_id', $customerId)
                ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->selectRaw('
                    message_type,
                    currency,
                    COUNT(*) as message_count,
                    SUM(cost) as total_cost,
                    AVG(cost) as avg_cost_per_message,
                    SUM(sms_parts) as total_sms_parts
                ')
                ->groupBy('message_type', 'currency')
                ->get();

            $summary = [
                'period' => $period,
                'total_messages' => $stats->sum('message_count'),
                'total_cost' => $stats->groupBy('currency')->map->sum('total_cost'),
                'by_type' => $stats->groupBy('message_type'),
                'average_cost_per_message' => $stats->avg('avg_cost_per_message') ?? 0
            ];

            return $summary;
        });
    }

    /**
     * Get gateway cost performance statistics
     */
    public function getGatewayCostStats($gatewayId, $period = '7_days')
    {
        $cacheKey = "gateway_cost_stats:{$gatewayId}:{$period}";
        
        return Cache::remember($cacheKey, 3600, function () use ($gatewayId, $period) {
            $dateRange = $this->getDateRange($period);
            
            return DB::table('message_costs')
                ->where('gateway_id', $gatewayId)
                ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
                ->selectRaw('
                    DATE(created_at) as date,
                    message_type,
                    currency,
                    COUNT(*) as messages_sent,
                    SUM(cost) as daily_cost,
                    AVG(cost) as avg_cost_per_message,
                    COUNT(CASE WHEN status = "delivered" THEN 1 END) as delivered_count,
                    COUNT(CASE WHEN status = "failed" THEN 1 END) as failed_count
                ')
                ->groupBy('date', 'message_type', 'currency')
                ->orderBy('date', 'desc')
                ->get();
        });
    }

    /**
     * Get real-time cost dashboard data
     */
    public function getDashboardCostData()
    {
        $cacheKey = 'dashboard_cost_data';
        
        return Cache::remember($cacheKey, 300, function () {
            $today = Carbon::today();
            $thisMonth = Carbon::now()->startOfMonth();
            
            return [
                'today' => $this->getCostSummary($today, Carbon::now()),
                'this_month' => $this->getCostSummary($thisMonth, Carbon::now()),
                'top_customers' => $this->getTopCostCustomers(10),
                'cost_by_gateway' => $this->getCostByGateway('today'),
                'hourly_costs' => $this->getHourlyCosts($today)
            ];
        });
    }

    /**
     * Track estimated vs actual costs
     */
    public function trackCostVariance($messageId, $estimatedCost, $actualCost, $currency)
    {
        try {
            $variance = $actualCost - $estimatedCost;
            $variancePercent = $estimatedCost > 0 ? ($variance / $estimatedCost) * 100 : 0;

            DB::table('cost_variances')->insert([
                'message_id' => $messageId,
                'estimated_cost' => $estimatedCost,
                'actual_cost' => $actualCost,
                'variance' => $variance,
                'variance_percent' => $variancePercent,
                'currency' => $currency,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Update variance statistics
            $this->updateVarianceStats($variance, $variancePercent);

            Log::info('Cost variance tracked', [
                'message_id' => $messageId,
                'estimated' => $estimatedCost,
                'actual' => $actualCost,
                'variance' => $variance
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to track cost variance: ' . $e->getMessage());
        }
    }

    /**
     * Get cost prediction for a campaign
     */
    public function predictCampaignCost($messageCount, $messageType, $gatewayId)
    {
        // Get average costs for this gateway and message type
        $avgCost = DB::table('message_costs')
            ->where('gateway_id', $gatewayId)
            ->where('message_type', $messageType)
            ->where('created_at', '>=', now()->subDays(30))
            ->avg('cost');

        if (!$avgCost) {
            // Fallback to estimated rates
            $avgCost = $messageType === 'MMS' ? 0.03 : 0.01;
        }

        return [
            'estimated_total_cost' => $messageCount * $avgCost,
            'cost_per_message' => $avgCost,
            'message_count' => $messageCount,
            'message_type' => $messageType,
            'currency' => 'EUR' // Default currency
        ];
    }

    /**
     * Generate cost report for billing
     */
    public function generateBillingReport($customerId, $startDate, $endDate)
    {
        $costs = DB::table('message_costs')
            ->where('customer_id', $customerId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $report = [
            'customer_id' => $customerId,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'summary' => [
                'total_messages' => $costs->count(),
                'sms_count' => $costs->where('message_type', 'SMS')->count(),
                'mms_count' => $costs->where('message_type', 'MMS')->count(),
                'total_cost' => $costs->sum('cost'),
                'sms_cost' => $costs->where('message_type', 'SMS')->sum('cost'),
                'mms_cost' => $costs->where('message_type', 'MMS')->sum('cost'),
                'total_sms_parts' => $costs->sum('sms_parts'),
                'currency' => $costs->first()->currency ?? 'EUR'
            ],
            'daily_breakdown' => $costs->groupBy(function ($cost) {
                return Carbon::parse($cost->created_at)->format('Y-m-d');
            })->map(function ($dayCosts) {
                return [
                    'messages' => $dayCosts->count(),
                    'cost' => $dayCosts->sum('cost'),
                    'sms_count' => $dayCosts->where('message_type', 'SMS')->count(),
                    'mms_count' => $dayCosts->where('message_type', 'MMS')->count()
                ];
            })
        ];

        return $report;
    }

    /**
     * Monitor cost anomalies
     */
    public function detectCostAnomalies($customerId = null)
    {
        $query = DB::table('message_costs')
            ->selectRaw('
                customer_id,
                DATE(created_at) as date,
                SUM(cost) as daily_cost,
                COUNT(*) as message_count
            ')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('customer_id', 'date');

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        $dailyCosts = $query->get();

        $anomalies = [];

        foreach ($dailyCosts->groupBy('customer_id') as $customerId => $customerCosts) {
            $avgDailyCost = $customerCosts->avg('daily_cost');
            $avgMessageCount = $customerCosts->avg('message_count');

            foreach ($customerCosts as $dayCost) {
                // Flag if cost is 3x higher than average or message count is 5x higher
                if ($dayCost->daily_cost > ($avgDailyCost * 3) || 
                    $dayCost->message_count > ($avgMessageCount * 5)) {
                    
                    $anomalies[] = [
                        'customer_id' => $customerId,
                        'date' => $dayCost->date,
                        'daily_cost' => $dayCost->daily_cost,
                        'avg_daily_cost' => $avgDailyCost,
                        'message_count' => $dayCost->message_count,
                        'avg_message_count' => $avgMessageCount,
                        'anomaly_type' => $dayCost->daily_cost > ($avgDailyCost * 3) ? 'high_cost' : 'high_volume'
                    ];
                }
            }
        }

        return $anomalies;
    }

    /**
     * Protected helper methods
     */
    protected function updateCustomerUsage($customerId, $cost, $currency)
    {
        // Update customer's running balance or usage statistics
        // This would integrate with your billing system
    }

    protected function updateCostStatistics($data)
    {
        $cacheKey = 'cost_stats_' . date('Y-m-d-H');
        $stats = Cache::get($cacheKey, [
            'total_cost' => 0,
            'message_count' => 0,
            'sms_cost' => 0,
            'mms_cost' => 0
        ]);

        $stats['total_cost'] += $data['cost'];
        $stats['message_count']++;
        
        if ($data['message_type'] === 'SMS') {
            $stats['sms_cost'] += $data['cost'];
        } else {
            $stats['mms_cost'] += $data['cost'];
        }

        Cache::put($cacheKey, $stats, 3600);
    }

    protected function getDateRange($period)
    {
        switch ($period) {
            case 'today':
                return ['start' => Carbon::today(), 'end' => Carbon::now()];
            case '7_days':
                return ['start' => Carbon::now()->subDays(7), 'end' => Carbon::now()];
            case '30_days':
                return ['start' => Carbon::now()->subDays(30), 'end' => Carbon::now()];
            case 'this_month':
                return ['start' => Carbon::now()->startOfMonth(), 'end' => Carbon::now()];
            default:
                return ['start' => Carbon::now()->subDays(30), 'end' => Carbon::now()];
        }
    }

    protected function getCostSummary($startDate, $endDate)
    {
        return DB::table('message_costs')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as total_messages,
                SUM(cost) as total_cost,
                AVG(cost) as avg_cost_per_message,
                COUNT(CASE WHEN message_type = "SMS" THEN 1 END) as sms_count,
                COUNT(CASE WHEN message_type = "MMS" THEN 1 END) as mms_count
            ')
            ->first();
    }

    protected function getTopCostCustomers($limit)
    {
        return DB::table('message_costs')
            ->selectRaw('
                customer_id,
                SUM(cost) as total_cost,
                COUNT(*) as message_count
            ')
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy('customer_id')
            ->orderBy('total_cost', 'desc')
            ->limit($limit)
            ->get();
    }

    protected function getCostByGateway($period)
    {
        $dateRange = $this->getDateRange($period);
        
        return DB::table('message_costs')
            ->join('dynamic_gateways', 'message_costs.gateway_id', '=', 'dynamic_gateways.id')
            ->whereBetween('message_costs.created_at', [$dateRange['start'], $dateRange['end']])
            ->selectRaw('
                dynamic_gateways.gateway_name,
                SUM(message_costs.cost) as total_cost,
                COUNT(*) as message_count,
                AVG(message_costs.cost) as avg_cost
            ')
            ->groupBy('dynamic_gateways.id', 'dynamic_gateways.gateway_name')
            ->orderBy('total_cost', 'desc')
            ->get();
    }

    protected function getHourlyCosts($date)
    {
        return DB::table('message_costs')
            ->whereDate('created_at', $date)
            ->selectRaw('
                HOUR(created_at) as hour,
                SUM(cost) as hourly_cost,
                COUNT(*) as message_count
            ')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();
    }

    protected function updateVarianceStats($variance, $variancePercent)
    {
        $cacheKey = 'variance_stats_' . date('Y-m-d');
        $stats = Cache::get($cacheKey, [
            'total_variance' => 0,
            'variance_count' => 0,
            'high_variance_count' => 0
        ]);

        $stats['total_variance'] += abs($variance);
        $stats['variance_count']++;
        
        if (abs($variancePercent) > 20) {
            $stats['high_variance_count']++;
        }

        Cache::put($cacheKey, $stats, 86400);
    }
}