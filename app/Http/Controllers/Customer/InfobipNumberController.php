<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\InfobipNumber;
use App\Services\InfobipNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class InfobipNumberController extends Controller
{
    protected $infobipService;

    public function __construct()
    {
        $this->middleware('auth:customer');
        $this->infobipService = new InfobipNumberService();
    }

    /**
     * Display customer's owned Infobip numbers with analytics
     */
    public function index()
    {
        $customer = auth('customer')->user();
        $numbers = InfobipNumber::where('customer_id', $customer->id)
            ->with(['usageStats'])
            ->orderBy('created_at', 'desc')
            ->get();

        $data = [
            'numbers' => $numbers,
            'totalNumbers' => $numbers->count(),
            'activeNumbers' => $numbers->where('status', 'ASSIGNED')->count(),
            'monthlycost' => $numbers->sum('monthly_cost'),
            'currency' => $numbers->first()->currency ?? 'EUR',
        ];

        return view('customer.infobip.index', $data);
    }

    /**
     * Get customer numbers data for DataTables
     */
    public function getNumbers()
    {
        if (!request()->ajax()) {
            return response()->json(['error' => 'Invalid request'], 400);
        }

        $customer = auth('customer')->user();
        $numbers = InfobipNumber::where('customer_id', $customer->id)
            ->select(['id', 'number', 'country', 'type', 'capabilities', 'monthly_cost', 'currency', 'status', 'created_at', 'configuration']);

        return datatables()->of($numbers)
            ->addColumn('capabilities_formatted', function ($number) {
                $capabilities = json_decode($number->capabilities, true) ?? [];
                $badges = '';
                foreach ($capabilities as $capability) {
                    $badges .= '<span class="badge badge-success capability-badge mr-1">' . $capability . '</span>';
                }
                return $badges ?: '<span class="badge badge-secondary">None</span>';
            })
            ->addColumn('cost_formatted', function ($number) {
                return '€' . number_format($number->monthly_cost, 2) . '/month';
            })
            ->addColumn('status_badge', function ($number) {
                $class = $number->status === 'ASSIGNED' ? 'success' : 'warning';
                return '<span class="badge badge-' . $class . '">' . $number->status . '</span>';
            })
            ->addColumn('purchased_date', function ($number) {
                return $number->created_at->format('d-m-Y');
            })
            ->addColumn('usage_stats', function ($number) {
                // Get last 30 days usage from conversation threads
                $usage = DB::table('conversation_threads')
                    ->where('customer_id', $number->customer_id)
                    ->where('created_at', '>=', now()->subDays(30))
                    ->count();
                
                return $usage . ' messages';
            })
            ->addColumn('action', function ($number) {
                $configBtn = '<button class="btn btn-sm btn-info mr-1" data-id="' . $number->id . '" 
                    onclick="configureNumber(' . $number->id . ')" title="Configure">
                    <i class="fa fa-cog"></i></button>';
                
                $analyticsBtn = '<button class="btn btn-sm btn-success mr-1" data-id="' . $number->id . '" 
                    onclick="viewAnalytics(' . $number->id . ')" title="Analytics">
                    <i class="fa fa-chart-bar"></i></button>';
                
                $releaseBtn = '<button class="btn btn-sm btn-danger" data-id="' . $number->id . '" 
                    data-number="' . $number->number . '" onclick="releaseNumber(' . $number->id . ')" title="Release">
                    <i class="fa fa-times"></i></button>';

                return $configBtn . $analyticsBtn . $releaseBtn;
            })
            ->rawColumns(['capabilities_formatted', 'status_badge', 'action'])
            ->toJson();
    }

    /**
     * Browse available Infobip numbers for purchase
     */
    public function browse()
    {
        $countries = [
            'US' => 'United States',
            'CA' => 'Canada',
            'GB' => 'United Kingdom',
            'DE' => 'Germany',
            'FR' => 'France',
            'AU' => 'Australia',
        ];

        return view('customer.infobip.browse', [
            'countries' => $countries,
            'capabilities' => ['SMS', 'MMS', 'VOICE'],
            'types' => ['MOBILE' => 'Mobile', 'LANDLINE' => 'Landline', 'TOLL_FREE' => 'Toll Free']
        ]);
    }

    /**
     * Get available numbers via AJAX
     */
    public function getAvailableNumbers(Request $request)
    {
        $request->validate([
            'country' => 'required|string|size:2',
            'type' => 'required|string|in:MOBILE,LANDLINE,TOLL_FREE',
            'capabilities' => 'array',
            'capabilities.*' => 'string|in:SMS,MMS,VOICE',
        ]);

        try {
            $country = strtoupper($request->country);
            $type = $request->type;
            $capabilities = $request->capabilities ?? ['SMS'];
            
            $numbers = $this->infobipService->getAvailableNumbers($country, $type, $capabilities, 50);
            
            return response()->json([
                'success' => true,
                'data' => $numbers,
                'message' => 'Numbers retrieved successfully'
            ]);

        } catch (Exception $e) {
            Log::error('Failed to get available numbers', [
                'error' => $e->getMessage(),
                'customer_id' => auth('customer')->id(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve numbers: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Purchase workflow - show purchase confirmation page
     */
    public function purchase()
    {
        return view('customer.infobip.purchase');
    }

    /**
     * Process number purchase
     */
    public function purchaseNumber(Request $request)
    {
        $request->validate([
            'number_id' => 'required|string',
            'number' => 'required|string',
            'country' => 'required|string|size:2',
            'type' => 'required|string',
            'capabilities' => 'required|array',
            'monthly_cost' => 'required|numeric|min:0',
            'setup_cost' => 'numeric|min:0',
        ]);

        DB::beginTransaction();
        
        try {
            $customer = auth('customer')->user();
            
            // Check if customer already owns this number
            $existingNumber = InfobipNumber::where('customer_id', $customer->id)
                ->where('number', $request->number)
                ->first();
                
            if ($existingNumber) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already own this number'
                ], 400);
            }

            // Purchase number via Infobip API
            $purchaseResult = $this->infobipService->purchaseNumber(
                $request->number_id,
                $customer->id,
                ['webhooks' => config('app.url') . '/api/webhooks/infobip']
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Number purchased successfully!',
                'data' => $purchaseResult
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            
            Log::error('Number purchase failed', [
                'error' => $e->getMessage(),
                'customer_id' => auth('customer')->id(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Purchase failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Configure number settings
     */
    public function configure(Request $request, $id)
    {
        $request->validate([
            'webhook_url' => 'nullable|url',
            'auto_reply' => 'boolean',
            'forward_to' => 'nullable|string',
        ]);

        try {
            $customer = auth('customer')->user();
            $number = InfobipNumber::where('customer_id', $customer->id)->findOrFail($id);
            
            $configuration = json_decode($number->configuration, true) ?? [];
            
            // Update configuration
            if ($request->has('webhook_url')) {
                $configuration['webhook_url'] = $request->webhook_url;
            }
            
            if ($request->has('auto_reply')) {
                $configuration['auto_reply'] = $request->boolean('auto_reply');
            }
            
            if ($request->has('forward_to')) {
                $configuration['forward_to'] = $request->forward_to;
            }
            
            $number->configuration = json_encode($configuration);
            $number->save();

            // Configure webhooks via Infobip API if needed
            if ($request->has('webhook_url')) {
                $this->infobipService->configureWebhooks($number->number_id, [
                    'url' => $request->webhook_url,
                    'events' => ['DELIVERED', 'FAILED', 'INBOUND']
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Number configuration updated successfully'
            ]);

        } catch (Exception $e) {
            Log::error('Number configuration failed', [
                'error' => $e->getMessage(),
                'customer_id' => auth('customer')->id(),
                'number_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Configuration failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get number analytics
     */
    public function analytics($id)
    {
        try {
            $customer = auth('customer')->user();
            $number = InfobipNumber::where('customer_id', $customer->id)->findOrFail($id);
            
            // Get usage statistics for last 30 days
            $analytics = $this->infobipService->getNumberUsageStats($number->number, 30);
            
            return response()->json([
                'success' => true,
                'data' => $analytics
            ]);

        } catch (Exception $e) {
            Log::error('Analytics retrieval failed', [
                'error' => $e->getMessage(),
                'customer_id' => auth('customer')->id(),
                'number_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve analytics'
            ], 500);
        }
    }

    /**
     * Release/cancel number
     */
    public function release(Request $request, $id)
    {
        DB::beginTransaction();
        
        try {
            $customer = auth('customer')->user();
            $number = InfobipNumber::where('customer_id', $customer->id)->findOrFail($id);
            
            // Release number via Infobip API
            $this->infobipService->releaseNumber($number->number_id);
            
            // Update local record
            $number->status = 'RELEASED';
            $number->released_at = now();
            $number->save();
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Number released successfully'
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            
            Log::error('Number release failed', [
                'error' => $e->getMessage(),
                'customer_id' => auth('customer')->id(),
                'number_id' => $id
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Release failed: ' . $e->getMessage()
            ], 500);
        }
    }
}