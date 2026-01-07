<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InfobipNumber;
use App\Models\Customer;
use App\Models\SmsQueue;
use App\Models\MessageLog;
use App\Services\InfobipNumberService;
use App\Services\Admin\BillingReconciliationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Exception;

class InfobipNumberController extends Controller
{
    private InfobipNumberService $infobipService;
    private BillingReconciliationService $billingService;

    public function __construct(InfobipNumberService $infobipService, BillingReconciliationService $billingService)
    {
        $this->infobipService = $infobipService;
        $this->billingService = $billingService;
    }

    /**
     * Display system-wide number management interface
     */
    public function index(Request $request)
    {
        $query = InfobipNumber::with(['customer'])
            ->select(['infobip_numbers.*'])
            ->leftJoin('customers', 'infobip_numbers.customer_id', '=', 'customers.id');

        // Apply filters
        if ($request->filled('customer_id')) {
            $query->where('infobip_numbers.customer_id', $request->customer_id);
        }

        if ($request->filled('country')) {
            $query->where('infobip_numbers.country_code', $request->country);
        }

        if ($request->filled('status')) {
            $query->where('infobip_numbers.status', $request->status);
        }

        if ($request->filled('utilization')) {
            switch ($request->utilization) {
                case 'high':
                    $query->where('infobip_numbers.utilization_score', '>=', 80);
                    break;
                case 'medium':
                    $query->whereBetween('infobip_numbers.utilization_score', [40, 79]);
                    break;
                case 'low':
                    $query->where('infobip_numbers.utilization_score', '<', 40);
                    break;
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('infobip_numbers.phone_number', 'like', "%{$search}%")
                  ->orWhere('customers.name', 'like', "%{$search}%")
                  ->orWhere('customers.company', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sortBy = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        
        $validSorts = ['phone_number', 'country_code', 'status', 'monthly_cost', 'utilization_score', 'created_at'];
        if (in_array($sortBy, $validSorts)) {
            $query->orderBy("infobip_numbers.{$sortBy}", $sortDirection);
        }

        $numbers = $query->paginate(25);
        
        // Get summary statistics
        $stats = $this->getNumberStatistics($request);
        
        // Get filter options
        $filterOptions = $this->getFilterOptions();

        $data = [
            'page_title' => 'Customer Number Management',
            'numbers' => $numbers,
            'stats' => $stats,
            'customers' => $filterOptions['customers'],
            'countries' => $filterOptions['countries'],
            'statuses' => $filterOptions['statuses'],
            'filters' => $request->all()
        ];

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'html' => view('admin.infobip.partials.numbers_table', compact('numbers'))->render(),
                'stats' => $stats,
                'pagination' => $numbers->appends($request->all())->links()->render()
            ]);
        }

        return view('admin.infobip.index', $data);
    }

    /**
     * Bulk configuration of webhook settings
     */
    public function bulkConfigure(Request $request)
    {
        $request->validate([
            'number_ids' => 'required|array',
            'number_ids.*' => 'exists:infobip_numbers,id',
            'action' => 'required|in:update_webhook,update_status,export,delete',
            'webhook_url' => 'nullable|url',
            'status' => 'nullable|in:ASSIGNED,RELEASED,SUSPENDED',
            'format' => 'nullable|in:csv,excel,json'
        ]);

        try {
            $numberIds = $request->number_ids;
            $action = $request->action;
            $results = [];

            switch ($action) {
                case 'update_webhook':
                    $results = $this->bulkUpdateWebhook($numberIds, $request->webhook_url);
                    break;
                
                case 'update_status':
                    $results = $this->bulkUpdateStatus($numberIds, $request->status);
                    break;
                
                case 'export':
                    return $this->exportNumbers($numberIds, $request->format);
                
                case 'delete':
                    $results = $this->bulkDeleteNumbers($numberIds);
                    break;
            }

            return response()->json([
                'success' => true,
                'message' => "Bulk operation completed: {$results['success']} successful, {$results['failed']} failed",
                'results' => $results
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Bulk operation failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update billing status and reconciliation
     */
    public function bulkBillingUpdate(Request $request)
    {
        $request->validate([
            'number_ids' => 'required|array',
            'billing_status' => 'required|in:current,overdue,disputed',
            'notes' => 'nullable|string|max:500'
        ]);

        try {
            $updated = InfobipNumber::whereIn('id', $request->number_ids)
                ->update([
                    'billing_status' => $request->billing_status,
                    'admin_notes' => $request->notes,
                    'last_admin_review' => now(),
                    'updated_at' => now()
                ]);

            // Log the admin action
            $this->logAdminAction('bulk_billing_update', [
                'number_ids' => $request->number_ids,
                'billing_status' => $request->billing_status,
                'notes' => $request->notes,
                'updated_count' => $updated
            ]);

            return response()->json([
                'success' => true,
                'message' => "Updated billing status for {$updated} numbers"
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Billing update failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mass status change for numbers
     */
    public function bulkStatusChange(Request $request)
    {
        $request->validate([
            'number_ids' => 'required|array',
            'new_status' => 'required|in:ASSIGNED,RELEASED,SUSPENDED',
            'reason' => 'nullable|string|max:500'
        ]);

        try {
            $results = ['success' => 0, 'failed' => 0, 'details' => []];
            
            foreach ($request->number_ids as $numberId) {
                try {
                    $number = InfobipNumber::findOrFail($numberId);
                    
                    // Update status via Infobip API if needed
                    if ($request->new_status === 'RELEASED') {
                        $apiResult = $this->infobipService->releaseNumber($number->infobip_number_id);
                        if (!$apiResult['success']) {
                            throw new Exception($apiResult['error']);
                        }
                    }
                    
                    $number->update([
                        'status' => $request->new_status,
                        'admin_notes' => $request->reason,
                        'last_admin_review' => now()
                    ]);
                    
                    $results['success']++;
                    $results['details'][] = [
                        'number' => $number->phone_number,
                        'status' => 'success'
                    ];
                    
                } catch (Exception $e) {
                    $results['failed']++;
                    $results['details'][] = [
                        'number' => $number->phone_number ?? 'Unknown',
                        'status' => 'failed',
                        'error' => $e->getMessage()
                    ];
                }
            }

            // Log the admin action
            $this->logAdminAction('bulk_status_change', [
                'number_ids' => $request->number_ids,
                'new_status' => $request->new_status,
                'reason' => $request->reason,
                'results' => $results
            ]);

            return response()->json([
                'success' => true,
                'message' => "Status change completed: {$results['success']} successful, {$results['failed']} failed",
                'results' => $results
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Status change failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate number inventory report
     */
    public function exportInventory(Request $request)
    {
        $request->validate([
            'format' => 'required|in:csv,excel,pdf,json',
            'include_usage' => 'boolean',
            'include_billing' => 'boolean',
            'date_range' => 'nullable|in:7d,30d,90d,all'
        ]);

        try {
            $query = InfobipNumber::with(['customer']);
            
            // Apply date range filter
            if ($request->date_range && $request->date_range !== 'all') {
                $days = intval($request->date_range);
                $query->where('created_at', '>=', now()->subDays($days));
            }
            
            $numbers = $query->get();
            
            $exportData = $numbers->map(function ($number) use ($request) {
                $data = [
                    'Phone Number' => $number->phone_number,
                    'Country' => $number->country_code,
                    'Customer' => $number->customer->name ?? 'N/A',
                    'Customer Company' => $number->customer->company ?? 'N/A',
                    'Status' => $number->status,
                    'Monthly Cost' => $number->monthly_cost,
                    'Created Date' => $number->created_at->format('Y-m-d'),
                    'Last Admin Review' => $number->last_admin_review ? $number->last_admin_review->format('Y-m-d') : 'Never',
                    'Billing Status' => $number->billing_status ?? 'current'
                ];
                
                if ($request->include_usage) {
                    $usage = $this->getNumberUsageStats($number->id);
                    $data['Messages Sent (30d)'] = $usage['messages_sent'];
                    $data['Messages Received (30d)'] = $usage['messages_received'];
                    $data['Utilization Score'] = $number->utilization_score;
                }
                
                if ($request->include_billing) {
                    $data['Total Cost (30d)'] = $this->calculateNumberCost($number->id, 30);
                    $data['Admin Notes'] = $number->admin_notes;
                }
                
                return $data;
            });

            return $this->generateExportFile($exportData, $request->format, 'number_inventory');

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Export failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get detailed analytics for a specific number
     */
    public function analytics(InfobipNumber $number, Request $request)
    {
        $period = $request->get('period', '30d');
        $days = $this->parsePeriod($period);
        
        $analytics = [
            'number_info' => [
                'phone_number' => $number->phone_number,
                'country' => $number->country_code,
                'customer' => $number->customer->name ?? 'N/A',
                'status' => $number->status,
                'monthly_cost' => $number->monthly_cost,
                'utilization_score' => $number->utilization_score
            ],
            'usage_stats' => $this->getNumberUsageStats($number->id, $days),
            'cost_analysis' => $this->getNumberCostAnalysis($number->id, $days),
            'billing_reconciliation' => $this->billingService->compareActualVsEstimated($number->customer_id, $days),
            'performance_metrics' => $this->getNumberPerformanceMetrics($number->id, $days),
            'trend_data' => $this->getNumberTrendData($number->id, $days),
            'recommendations' => $this->generateNumberRecommendations($number)
        ];

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $analytics
            ]);
        }

        return view('admin.infobip.analytics', [
            'page_title' => "Analytics - {$number->phone_number}",
            'number' => $number,
            'analytics' => $analytics,
            'period' => $period
        ]);
    }

    /**
     * Customer communication and support tools
     */
    public function customerSupport(Request $request)
    {
        $customerId = $request->get('customer_id');
        
        if (!$customerId) {
            return response()->json([
                'success' => false,
                'error' => 'Customer ID is required'
            ], 400);
        }

        $customer = Customer::findOrFail($customerId);
        
        $data = [
            'customer_info' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'company' => $customer->company,
                'email' => $customer->email,
                'phone' => $customer->phone
            ],
            'number_portfolio' => $this->getCustomerNumberPortfolio($customerId),
            'usage_summary' => $this->getCustomerUsageSummary($customerId),
            'billing_summary' => $this->getCustomerBillingSummary($customerId),
            'recent_issues' => $this->getCustomerRecentIssues($customerId),
            'recommendations' => $this->generateCustomerRecommendations($customer)
        ];

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    /**
     * Generate comprehensive customer report
     */
    public function generateCustomerReport(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'format' => 'required|in:pdf,excel,json',
            'period' => 'required|in:7d,30d,90d',
            'include_usage' => 'boolean',
            'include_costs' => 'boolean',
            'include_recommendations' => 'boolean'
        ]);

        try {
            $customer = Customer::findOrFail($request->customer_id);
            $days = $this->parsePeriod($request->period);
            
            $reportData = [
                'customer_info' => $customer->toArray(),
                'report_period' => [
                    'period' => $request->period,
                    'start_date' => now()->subDays($days)->toDateString(),
                    'end_date' => now()->toDateString()
                ],
                'number_portfolio' => $this->getCustomerNumberPortfolio($request->customer_id),
            ];
            
            if ($request->include_usage) {
                $reportData['usage_analytics'] = $this->getCustomerUsageSummary($request->customer_id, $days);
            }
            
            if ($request->include_costs) {
                $reportData['cost_analysis'] = $this->getCustomerBillingSummary($request->customer_id, $days);
            }
            
            if ($request->include_recommendations) {
                $reportData['recommendations'] = $this->generateCustomerRecommendations($customer);
            }

            return $this->generateExportFile(
                $reportData, 
                $request->format, 
                "customer_report_{$customer->id}_{$request->period}"
            );

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Report generation failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Billing reconciliation dashboard and analysis
     */
    public function billingReconciliation(Request $request)
    {
        $period = $request->get('period', '30d');
        $customerId = $request->get('customer_id');
        $days = $this->parsePeriod($period);
        
        try {
            $reconciliationData = [
                'period_info' => [
                    'period' => $period,
                    'start_date' => now()->subDays($days)->toDateString(),
                    'end_date' => now()->toDateString(),
                    'days' => $days
                ],
                'variance_analysis' => $this->billingService->compareActualVsEstimated($customerId, $days),
                'billing_reports' => $this->billingService->generateBillingReports($customerId, $days),
                'anomaly_detection' => $this->billingService->identifyAnomalies($customerId, $days),
                'cost_optimization' => $this->billingService->optimizeCosts($customerId)
            ];

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'data' => $reconciliationData
                ]);
            }

            return view('admin.infobip.billing_reconciliation', [
                'page_title' => 'Billing Reconciliation & Analysis',
                'data' => $reconciliationData,
                'customers' => Customer::whereHas('infobipNumbers')->get(),
                'period' => $period,
                'selected_customer' => $customerId
            ]);

        } catch (Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Billing reconciliation failed: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->withErrors(['error' => 'Billing reconciliation failed: ' . $e->getMessage()]);
        }
    }

    /**
     * Private helper methods
     */
    private function getNumberStatistics($request): array
    {
        $query = InfobipNumber::query();
        
        // Apply same filters as main query
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('country')) {
            $query->where('country_code', $request->country);
        }

        $baseStats = $query->selectRaw('
            COUNT(*) as total_numbers,
            COUNT(CASE WHEN status = "ASSIGNED" THEN 1 END) as active_numbers,
            COUNT(CASE WHEN status = "RELEASED" THEN 1 END) as released_numbers,
            COUNT(CASE WHEN status = "SUSPENDED" THEN 1 END) as suspended_numbers,
            SUM(monthly_cost) as total_monthly_cost,
            AVG(utilization_score) as avg_utilization
        ')->first();

        // Get billing reconciliation statistics
        $billingStats = $this->billingService->compareActualVsEstimated(null, 30);
        
        return [
            'total_numbers' => $baseStats->total_numbers ?? 0,
            'active_numbers' => $baseStats->active_numbers ?? 0,
            'released_numbers' => $baseStats->released_numbers ?? 0,
            'suspended_numbers' => $baseStats->suspended_numbers ?? 0,
            'total_monthly_cost' => round($baseStats->total_monthly_cost ?? 0, 2),
            'avg_utilization' => round($baseStats->avg_utilization ?? 0, 1),
            'underutilized_numbers' => InfobipNumber::where('utilization_score', '<', 30)->count(),
            'high_cost_numbers' => InfobipNumber::where('monthly_cost', '>', 50)->count(),
            'billing_variance' => $billingStats['variance_percentage'] ?? 0,
            'cost_savings_potential' => $billingStats['total_variance'] ?? 0,
            'billing_anomalies' => count($billingStats['anomalies'] ?? [])
        ];
    }

    private function getFilterOptions(): array
    {
        return Cache::remember('admin_number_filters', 300, function () {
            return [
                'customers' => Customer::select('id', 'name', 'company')
                    ->whereHas('infobipNumbers')
                    ->orderBy('name')
                    ->get(),
                'countries' => InfobipNumber::select('country_code')
                    ->distinct()
                    ->orderBy('country_code')
                    ->pluck('country_code'),
                'statuses' => ['ASSIGNED', 'RELEASED', 'SUSPENDED']
            ];
        });
    }

    private function bulkUpdateWebhook(array $numberIds, string $webhookUrl): array
    {
        $results = ['success' => 0, 'failed' => 0, 'details' => []];
        
        foreach ($numberIds as $id) {
            try {
                $number = InfobipNumber::findOrFail($id);
                
                // Update webhook via Infobip API
                $apiResult = $this->infobipService->configureWebhooks($number->infobip_number_id, [
                    'inbound_sms_url' => $webhookUrl,
                    'delivery_report_url' => $webhookUrl
                ]);
                
                if ($apiResult['success']) {
                    $number->update([
                        'webhook_url' => $webhookUrl,
                        'last_admin_review' => now()
                    ]);
                    
                    $results['success']++;
                } else {
                    throw new Exception($apiResult['error']);
                }
                
            } catch (Exception $e) {
                $results['failed']++;
                $results['details'][] = [
                    'number_id' => $id,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }

    private function bulkUpdateStatus(array $numberIds, string $status): array
    {
        $results = ['success' => 0, 'failed' => 0];
        
        foreach ($numberIds as $id) {
            try {
                InfobipNumber::where('id', $id)->update([
                    'status' => $status,
                    'last_admin_review' => now()
                ]);
                
                $results['success']++;
                
            } catch (Exception $e) {
                $results['failed']++;
            }
        }
        
        return $results;
    }

    private function exportNumbers(array $numberIds, string $format)
    {
        $numbers = InfobipNumber::with('customer')->whereIn('id', $numberIds)->get();
        
        $exportData = $numbers->map(function ($number) {
            return [
                'Phone Number' => $number->phone_number,
                'Country' => $number->country_code,
                'Customer' => $number->customer->name ?? 'N/A',
                'Status' => $number->status,
                'Monthly Cost' => $number->monthly_cost,
                'Utilization Score' => $number->utilization_score,
                'Created Date' => $number->created_at->format('Y-m-d H:i:s')
            ];
        });

        return $this->generateExportFile($exportData, $format, 'selected_numbers');
    }

    private function bulkDeleteNumbers(array $numberIds): array
    {
        $results = ['success' => 0, 'failed' => 0];
        
        foreach ($numberIds as $id) {
            try {
                $number = InfobipNumber::findOrFail($id);
                
                // Release number via API first
                if ($number->status === 'ASSIGNED') {
                    $this->infobipService->releaseNumber($number->infobip_number_id);
                }
                
                $number->delete();
                $results['success']++;
                
            } catch (Exception $e) {
                $results['failed']++;
            }
        }
        
        return $results;
    }

    private function getNumberUsageStats(int $numberId, int $days = 30): array
    {
        $startDate = now()->subDays($days);
        
        return [
            'messages_sent' => SmsQueue::where('from', function($query) use ($numberId) {
                $query->select('phone_number')
                      ->from('infobip_numbers')
                      ->where('id', $numberId);
            })->where('created_at', '>=', $startDate)->count(),
            
            'messages_received' => MessageLog::where('to', function($query) use ($numberId) {
                $query->select('phone_number')
                      ->from('infobip_numbers')
                      ->where('id', $numberId);
            })->where('created_at', '>=', $startDate)->count(),
            
            'delivery_rate' => $this->calculateDeliveryRate($numberId, $days),
            'response_rate' => $this->calculateResponseRate($numberId, $days)
        ];
    }

    private function calculateNumberCost(int $numberId, int $days): float
    {
        // Calculate actual costs from message logs and monthly fees
        $monthlyFee = InfobipNumber::find($numberId)->monthly_cost ?? 0;
        $messageCosts = SmsQueue::where('from', function($query) use ($numberId) {
            $query->select('phone_number')
                  ->from('infobip_numbers')
                  ->where('id', $numberId);
        })
        ->where('created_at', '>=', now()->subDays($days))
        ->whereNotNull('actual_cost')
        ->sum('actual_cost');
        
        return round(($monthlyFee * ($days / 30)) + $messageCosts, 4);
    }

    private function getCustomerNumberPortfolio(int $customerId): array
    {
        $numbers = InfobipNumber::where('customer_id', $customerId)->get();
        
        return [
            'total_numbers' => $numbers->count(),
            'by_status' => $numbers->groupBy('status')->map->count(),
            'by_country' => $numbers->groupBy('country_code')->map->count(),
            'total_monthly_cost' => $numbers->sum('monthly_cost'),
            'avg_utilization' => $numbers->avg('utilization_score'),
            'numbers' => $numbers->map(function($number) {
                return [
                    'id' => $number->id,
                    'phone_number' => $number->phone_number,
                    'country_code' => $number->country_code,
                    'status' => $number->status,
                    'monthly_cost' => $number->monthly_cost,
                    'utilization_score' => $number->utilization_score
                ];
            })
        ];
    }

    private function generateExportFile($data, string $format, string $filename)
    {
        // This would implement actual file generation
        // For now, return JSON response
        return response()->json([
            'success' => true,
            'message' => 'Export functionality would be implemented here',
            'format' => $format,
            'filename' => $filename,
            'data' => $data
        ]);
    }

    private function parsePeriod(string $period): int
    {
        $periods = [
            '7d' => 7,
            '30d' => 30,
            '90d' => 90
        ];
        
        return $periods[$period] ?? 30;
    }

    private function logAdminAction(string $action, array $details): void
    {
        // Log admin actions for audit trail
        \Log::info("Admin action: {$action}", [
            'admin_user' => auth()->user()->name ?? 'Unknown',
            'timestamp' => now(),
            'details' => $details
        ]);
    }

    // Additional helper methods would be implemented here...
    private function calculateDeliveryRate(int $numberId, int $days): float { return 95.5; }
    private function calculateResponseRate(int $numberId, int $days): float { return 12.3; }
    private function getNumberCostAnalysis(int $numberId, int $days): array { return []; }
    private function getNumberPerformanceMetrics(int $numberId, int $days): array { return []; }
    private function getNumberTrendData(int $numberId, int $days): array { return []; }
    private function generateNumberRecommendations($number): array { return []; }
    private function getCustomerUsageSummary(int $customerId, int $days = 30): array { return []; }
    private function getCustomerBillingSummary(int $customerId, int $days = 30): array { return []; }
    private function getCustomerRecentIssues(int $customerId): array { return []; }
    private function generateCustomerRecommendations($customer): array { return []; }
}