<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TestRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class TestStatusController extends Controller
{
    public function status(): JsonResponse
    {
        // Try cache first (5 minute TTL)
        $cachedStatus = Cache::get('e2e_test_last_run');

        if ($cachedStatus) {
            return $this->formatResponse($cachedStatus);
        }

        // Fallback to database
        $lastRun = TestRun::orderBy('started_at', 'desc')->first();

        if (!$lastRun) {
            return response()->json([
                'status' => 'unknown',
                'message' => 'No test runs found',
            ], 500);
        }

        $data = [
            'run_id' => $lastRun->run_id,
            'status' => $lastRun->status,
            'started_at' => $lastRun->started_at->toIso8601String(),
            'completed_at' => $lastRun->completed_at ? $lastRun->completed_at->toIso8601String() : null,
            'duration_seconds' => $lastRun->duration_seconds,
            'tests_passed' => $lastRun->tests_passed,
            'tests_failed' => $lastRun->tests_failed,
            'trigger_type' => $lastRun->trigger_type,
        ];

        // Cache for 5 minutes
        Cache::put('e2e_test_last_run', $data, now()->addMinutes(5));

        return $this->formatResponse($data);
    }

    private function formatResponse(array $data): JsonResponse
    {
        $statusCode = ($data['status'] === 'passed') ? 200 : 503;

        $response = [
            'status' => $data['status'] === 'passed' ? 'ok' : 'failing',
            'last_run' => $data,
        ];

        // Add next scheduled run time
        $response['next_scheduled_run'] = now()->addDay()->setTime(2, 0)->toIso8601String();

        return response()->json($response, $statusCode);
    }

    public function history(): JsonResponse
    {
        $runs = TestRun::orderBy('started_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn($run) => [
                'run_id' => $run->run_id,
                'status' => $run->status,
                'started_at' => $run->started_at->toIso8601String(),
                'duration_seconds' => $run->duration_seconds,
                'tests_passed' => $run->tests_passed,
                'tests_failed' => $run->tests_failed,
                'trigger_type' => $run->trigger_type,
            ]);

        return response()->json([
            'runs' => $runs,
            'total' => TestRun::count(),
        ]);
    }
}
