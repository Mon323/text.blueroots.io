<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\ConversationThread;
use App\Services\CampaignResponseService;
use App\Services\ConversationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;

class CampaignResponseController extends Controller
{
    protected $responseService;
    protected $conversationService;

    public function __construct()
    {
        $this->middleware('auth:customer');
        $this->responseService = new CampaignResponseService();
        $this->conversationService = new ConversationService();
    }

    /**
     * Display unified response dashboard across all campaigns
     */
    public function index(Request $request)
    {
        $customer = auth('customer')->user();
        
        // Get filter parameters
        $campaignId = $request->get('campaign_id');
        $dateRange = $request->get('date_range', '30'); // days
        $engagementLevel = $request->get('engagement_level');
        $keyword = $request->get('keyword');
        
        // Get customer campaigns with response data
        $campaignsQuery = Campaign::where('customer_id', $customer->id)
            ->withCount(['responses'])
            ->having('responses_count', '>', 0);
        
        if ($campaignId) {
            $campaignsQuery->where('id', $campaignId);
        }
        
        $campaigns = $campaignsQuery->orderByDesc('last_response_at')
            ->limit(10)
            ->get();
        
        // Get all campaigns for filter dropdown
        $allCampaigns = Campaign::where('customer_id', $customer->id)
            ->select('id', 'title')
            ->orderByDesc('created_at')
            ->get();
        
        // Get summary statistics
        $totalResponses = ConversationThread::where('customer_id', $customer->id)
            ->where('direction', 'inbound')
            ->when($campaignId, function($q) use ($campaignId) {
                return $q->where('campaign_id', $campaignId);
            })
            ->where('created_at', '>=', now()->subDays($dateRange))
            ->count();
        
        $unreadResponses = ConversationThread::where('customer_id', $customer->id)
            ->where('direction', 'inbound')
            ->where('is_read', false)
            ->when($campaignId, function($q) use ($campaignId) {
                return $q->where('campaign_id', $campaignId);
            })
            ->count();
        
        $avgResponseRate = Campaign::where('customer_id', $customer->id)
            ->where('response_rate', '>', 0)
            ->avg('response_rate') ?? 0;
        
        $data = [
            'campaigns' => $campaigns,
            'allCampaigns' => $allCampaigns,
            'totalResponses' => $totalResponses,
            'unreadResponses' => $unreadResponses,
            'avgResponseRate' => round($avgResponseRate, 2),
            'filters' => [
                'campaign_id' => $campaignId,
                'date_range' => $dateRange,
                'engagement_level' => $engagementLevel,
                'keyword' => $keyword,
            ]
        ];

        return view('customer.campaign.responses', $data);
    }

    /**
     * Get response data for DataTables
     */
    public function getResponses(Request $request)
    {
        if (!$request->ajax()) {
            return response()->json(['error' => 'Invalid request'], 400);
        }

        $customer = auth('customer')->user();
        
        $query = ConversationThread::where('customer_id', $customer->id)
            ->where('direction', 'inbound')
            ->with(['campaign']);
        
        // Apply filters
        if ($request->filled('campaign_id')) {
            $query->where('campaign_id', $request->campaign_id);
        }
        
        if ($request->filled('date_range')) {
            $days = (int) $request->date_range;
            $query->where('created_at', '>=', now()->subDays($days));
        }
        
        if ($request->filled('keyword')) {
            $query->where('message_text', 'LIKE', '%' . $request->keyword . '%');
        }
        
        if ($request->filled('engagement_level')) {
            switch ($request->engagement_level) {
                case 'high':
                    // Responses longer than 50 characters
                    $query->whereRaw('LENGTH(message_text) > 50');
                    break;
                case 'medium':
                    $query->whereRaw('LENGTH(message_text) BETWEEN 20 AND 50');
                    break;
                case 'low':
                    $query->whereRaw('LENGTH(message_text) < 20');
                    break;
            }
        }
        
        return datatables()->of($query)
            ->addColumn('campaign_title', function ($response) {
                if ($response->campaign) {
                    return '<span class="badge badge-primary">' . $response->campaign->title . '</span>';
                }
                return '<span class="badge badge-secondary">No Campaign</span>';
            })
            ->addColumn('phone_formatted', function ($response) {
                return '<a href="javascript:void(0)" onclick="viewConversation(\'' . $response->phone_number . '\')" class="text-primary">' . 
                       $response->phone_number . '</a>';
            })
            ->addColumn('message_preview', function ($response) {
                $preview = substr($response->message_text, 0, 80);
                if (strlen($response->message_text) > 80) {
                    $preview .= '...';
                }
                return '<span class="message-preview" data-toggle="tooltip" title="' . htmlspecialchars($response->message_text) . '">' . 
                       htmlspecialchars($preview) . '</span>';
            })
            ->addColumn('received_time', function ($response) {
                return $response->created_at->diffForHumans();
            })
            ->addColumn('status_badge', function ($response) {
                $class = $response->is_read ? 'success' : 'warning';
                $text = $response->is_read ? 'Read' : 'Unread';
                return '<span class="badge badge-' . $class . '">' . $text . '</span>';
            })
            ->addColumn('priority', function ($response) {
                $length = strlen($response->message_text);
                if ($length > 50) {
                    return '<span class="badge badge-danger">High</span>';
                } elseif ($length > 20) {
                    return '<span class="badge badge-warning">Medium</span>';
                } else {
                    return '<span class="badge badge-info">Low</span>';
                }
            })
            ->addColumn('actions', function ($response) {
                $buttons = '';
                
                // View button
                $buttons .= '<button class="btn btn-sm btn-info mr-1" onclick="viewResponse(' . $response->id . ')" title="View Details">
                    <i class="fas fa-eye"></i></button>';
                
                // Reply button
                $buttons .= '<button class="btn btn-sm btn-success mr-1" onclick="replyToResponse(\'' . $response->phone_number . '\')" title="Reply">
                    <i class="fas fa-reply"></i></button>';
                
                // Mark as read/unread
                $readAction = $response->is_read ? 'markUnread' : 'markRead';
                $readIcon = $response->is_read ? 'eye-slash' : 'check';
                $readTitle = $response->is_read ? 'Mark Unread' : 'Mark Read';
                
                $buttons .= '<button class="btn btn-sm btn-outline-secondary" onclick="' . $readAction . '(' . $response->id . ')" title="' . $readTitle . '">
                    <i class="fas fa-' . $readIcon . '"></i></button>';
                
                return $buttons;
            })
            ->addColumn('checkbox', function ($response) {
                return '<input type="checkbox" class="response-checkbox" value="' . $response->id . '">';
            })
            ->rawColumns(['campaign_title', 'phone_formatted', 'message_preview', 'status_badge', 'priority', 'actions', 'checkbox'])
            ->toJson();
    }

    /**
     * Show individual response details with context
     */
    public function show($id)
    {
        $customer = auth('customer')->user();
        
        $response = ConversationThread::where('customer_id', $customer->id)
            ->with(['campaign', 'customer'])
            ->findOrFail($id);
        
        // Get full conversation history with this number
        $conversation = $this->conversationService->getConversationHistory(
            $customer->id, 
            $response->phone_number, 
            50
        );
        
        // Get campaign context if available
        $campaignContext = $response->getCampaignContext();
        
        // Mark as read
        $response->markAsRead();
        
        return response()->json([
            'success' => true,
            'response' => $response,
            'conversation' => $conversation,
            'campaign_context' => $campaignContext,
        ]);
    }

    /**
     * Handle bulk operations on responses
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:mark_read,mark_unread,assign_staff,export',
            'response_ids' => 'required|array',
            'response_ids.*' => 'integer|exists:conversation_threads,id',
            'staff_id' => 'nullable|integer',
        ]);

        $customer = auth('customer')->user();
        $responseIds = $request->response_ids;
        
        try {
            $query = ConversationThread::where('customer_id', $customer->id)
                ->whereIn('id', $responseIds);
            
            switch ($request->action) {
                case 'mark_read':
                    $affected = $query->update(['is_read' => true]);
                    $message = "Marked {$affected} responses as read";
                    break;
                    
                case 'mark_unread':
                    $affected = $query->update(['is_read' => false]);
                    $message = "Marked {$affected} responses as unread";
                    break;
                    
                case 'assign_staff':
                    // This would require a staff assignment table/field
                    $message = "Staff assignment feature coming soon";
                    break;
                    
                case 'export':
                    return $this->exportResponses($responseIds);
                    
                default:
                    throw new Exception('Invalid action');
            }
            
            return response()->json([
                'success' => true,
                'message' => $message
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bulk action failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export responses to CSV
     */
    public function export(Request $request)
    {
        $customer = auth('customer')->user();
        
        $query = ConversationThread::where('customer_id', $customer->id)
            ->where('direction', 'inbound')
            ->with(['campaign']);
        
        // Apply same filters as the main view
        if ($request->filled('campaign_id')) {
            $query->where('campaign_id', $request->campaign_id);
        }
        
        if ($request->filled('date_range')) {
            $days = (int) $request->date_range;
            $query->where('created_at', '>=', now()->subDays($days));
        }
        
        $responses = $query->orderByDesc('created_at')->get();
        
        $csvData = [];
        $csvData[] = ['Campaign', 'Phone Number', 'Message', 'Received At', 'Status', 'Priority'];
        
        foreach ($responses as $response) {
            $csvData[] = [
                $response->campaign ? $response->campaign->title : 'No Campaign',
                $response->phone_number,
                $response->message_text,
                $response->created_at->format('Y-m-d H:i:s'),
                $response->is_read ? 'Read' : 'Unread',
                strlen($response->message_text) > 50 ? 'High' : (strlen($response->message_text) > 20 ? 'Medium' : 'Low')
            ];
        }
        
        $filename = 'campaign_responses_' . date('Y-m-d_H-i-s') . '.csv';
        
        $handle = fopen('php://output', 'w');
        
        return response()->stream(function() use ($csvData, $handle) {
            foreach ($csvData as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Get analytics for campaign responses
     */
    public function analytics(Request $request)
    {
        $customer = auth('customer')->user();
        $campaignId = $request->get('campaign_id');
        
        try {
            if ($campaignId) {
                // Single campaign analytics
                $campaign = Campaign::where('customer_id', $customer->id)->findOrFail($campaignId);
                $report = $this->responseService->generateResponseReport($campaignId);
            } else {
                // Overall response analytics
                $topCampaigns = $this->responseService->getTopPerformingCampaigns($customer->id);
                
                $report = [
                    'overview' => $topCampaigns,
                    'total_responses' => ConversationThread::where('customer_id', $customer->id)
                        ->where('direction', 'inbound')
                        ->count(),
                    'unread_count' => ConversationThread::where('customer_id', $customer->id)
                        ->where('direction', 'inbound')
                        ->where('is_read', false)
                        ->count(),
                ];
            }
            
            return response()->json([
                'success' => true,
                'data' => $report
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Analytics failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reply to a response (send outbound message)
     */
    public function reply(Request $request)
    {
        $request->validate([
            'phone_number' => 'required|string',
            'message' => 'required|string|max:1600',
            'media_files' => 'nullable|array',
        ]);

        $customer = auth('customer')->user();
        
        try {
            $result = $this->conversationService->sendReply(
                $customer->id,
                $request->phone_number,
                $request->message,
                $request->media_files ?? []
            );
            
            return response()->json([
                'success' => true,
                'message' => 'Reply sent successfully',
                'data' => $result
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Reply failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark response as read
     */
    public function markRead($id)
    {
        $customer = auth('customer')->user();
        
        $response = ConversationThread::where('customer_id', $customer->id)->findOrFail($id);
        $response->markAsRead();
        
        return response()->json([
            'success' => true,
            'message' => 'Marked as read'
        ]);
    }

    /**
     * Mark response as unread
     */
    public function markUnread($id)
    {
        $customer = auth('customer')->user();
        
        $response = ConversationThread::where('customer_id', $customer->id)->findOrFail($id);
        $response->markAsUnread();
        
        return response()->json([
            'success' => true,
            'message' => 'Marked as unread'
        ]);
    }
}