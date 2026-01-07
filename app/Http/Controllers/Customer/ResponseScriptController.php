<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ResponseGroup;
use App\Models\ResponseScript;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResponseScriptController extends Controller
{
    /**
     * Display the response scripts management page.
     */
    public function index(Request $request)
    {
        $customer = Auth::guard('customer')->user();

        // Get all groups with response counts
        $groups = ResponseGroup::where('customer_id', $customer->id)
            ->withCount('responses')
            ->ordered()
            ->get();

        // Get selected group or default to "All"
        $selectedGroupId = $request->get('group_id', 'all');

        // Get responses based on selected group
        $responsesQuery = ResponseScript::where('customer_id', $customer->id)
            ->with('group');

        if ($selectedGroupId !== 'all') {
            $responsesQuery->where('response_group_id', $selectedGroupId);
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $responsesQuery->search($request->search);
        }

        $responses = $responsesQuery->ordered()->paginate(15);

        // Total response count
        $totalResponses = ResponseScript::where('customer_id', $customer->id)->count();

        return view('customer.response_scripts.index', compact(
            'groups',
            'responses',
            'selectedGroupId',
            'totalResponses'
        ));
    }

    // ================== GROUP MANAGEMENT ==================

    /**
     * Store a new response group.
     */
    public function storeGroup(Request $request)
    {
        $customer = Auth::guard('customer')->user();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'color' => 'nullable|string|max:20',
            'icon' => 'nullable|string|max:50',
        ]);

        $validated['customer_id'] = $customer->id;
        $validated['sort_order'] = ResponseGroup::where('customer_id', $customer->id)->max('sort_order') + 1;

        $group = ResponseGroup::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Group created successfully',
            'group' => $group
        ]);
    }

    /**
     * Update a response group.
     */
    public function updateGroup(Request $request, ResponseGroup $group)
    {
        $customer = Auth::guard('customer')->user();

        // Check ownership
        if ($group->customer_id !== $customer->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'color' => 'nullable|string|max:20',
            'icon' => 'nullable|string|max:50',
        ]);

        $group->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Group updated successfully',
            'group' => $group
        ]);
    }

    /**
     * Delete a response group.
     */
    public function destroyGroup(ResponseGroup $group)
    {
        $customer = Auth::guard('customer')->user();

        // Check ownership
        if ($group->customer_id !== $customer->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        // Check if group has responses
        $responseCount = $group->responses()->count();
        if ($responseCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete group with {$responseCount} responses. Please reassign or delete the responses first."
            ], 400);
        }

        $group->delete();

        return response()->json([
            'success' => true,
            'message' => 'Group deleted successfully'
        ]);
    }

    // ================== RESPONSE MANAGEMENT ==================

    /**
     * Store a new response script.
     */
    public function store(Request $request)
    {
        $customer = Auth::guard('customer')->user();

        $validated = $request->validate([
            'response_group_id' => 'nullable|exists:response_groups,id',
            'title' => 'required|string|max:150',
            'content' => 'required|string',
            'shortcut' => 'nullable|string|max:50',
        ]);

        $validated['customer_id'] = $customer->id;
        $validated['sort_order'] = ResponseScript::where('customer_id', $customer->id)->max('sort_order') + 1;
        $validated['variables_support'] = $request->has('variables_support') ? true : false;

        $response = ResponseScript::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Response created successfully',
            'response' => $response->load('group')
        ]);
    }

    /**
     * Update a response script.
     */
    public function update(Request $request, ResponseScript $response)
    {
        $customer = Auth::guard('customer')->user();

        // Check ownership
        if ($response->customer_id !== $customer->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'response_group_id' => 'nullable|exists:response_groups,id',
            'title' => 'required|string|max:150',
            'content' => 'required|string',
            'shortcut' => 'nullable|string|max:50',
        ]);

        $validated['variables_support'] = $request->has('variables_support') ? true : false;

        $response->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Response updated successfully',
            'response' => $response->load('group')
        ]);
    }

    /**
     * Delete a response script.
     */
    public function destroy(ResponseScript $response)
    {
        $customer = Auth::guard('customer')->user();

        // Check ownership
        if ($response->customer_id !== $customer->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $response->delete();

        return response()->json([
            'success' => true,
            'message' => 'Response deleted successfully'
        ]);
    }

    /**
     * Get a single response for editing.
     */
    public function show(ResponseScript $response)
    {
        $customer = Auth::guard('customer')->user();

        // Check ownership
        if ($response->customer_id !== $customer->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'response' => $response->load('group')
        ]);
    }

    /**
     * Get a single group for editing.
     */
    public function showGroup(ResponseGroup $group)
    {
        $customer = Auth::guard('customer')->user();

        // Check ownership
        if ($group->customer_id !== $customer->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'group' => $group
        ]);
    }
}
