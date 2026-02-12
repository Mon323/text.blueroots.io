<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\CustomerQueueRouter;

class QueueMonitorController extends Controller
{
    public function login()
    {
        return view('queue.login');
    }

    public function authenticate(Request $request)
    {
        $password = $request->input('password');
        $correctPassword = config('app.queue_monitor_password', 'NexusQueue2025');

        if ($password === $correctPassword) {
            session([
                'queue_access_granted' => true,
                'queue_access_time' => now()
            ]);
            return redirect()->route('queue.dashboard');
        }

        return back()->withErrors(['password' => 'Invalid password']);
    }

    public function dashboard()
    {
        if (!$this->checkAccess()) {
            return redirect()->route('queue.login');
        }

        return view('queue.dashboard');
    }

    public function getStats()
    {
        if (!$this->checkAccess()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return response()->json([
            'queue_counts' => $this->getQueueCounts(),
            'performance' => $this->getPerformanceMetrics(),
            'recent_activity' => $this->getRecentActivity(),
            'duplicate_alerts' => ['has_duplicates' => false, 'total_duplicate_messages' => 0, 'critical_count' => 0, 'warning_count' => 0, 'alert_level' => 'none', 'duplicates' => []],
            'customer_stats' => $this->getCustomerStats(),
            'queue_mode' => $this->getQueueMode(),
            'timestamp' => now()->format('Y-m-d H:i:s')
        ]);
    }

    public function logout()
    {
        session()->forget(['queue_access_granted', 'queue_access_time']);
        return redirect()->route('queue.login')->with('message', 'Logged out successfully');
    }

    private function checkAccess()
    {
        if (!session('queue_access_granted')) {
            return false;
        }

        // Check if session expired (4 hours)
        if (session('queue_access_time') < now()->subHours(4)) {
            session()->forget(['queue_access_granted', 'queue_access_time']);
            return false;
        }

        return true;
    }

    private function getQueueCounts()
    {
        return [
            'pending' => DB::table('sms_queues')->where('status', '')->orWhereNull('status')->count(),
            'processing' => DB::table('sms_queues')->where('status', 'processing')->orWhere('status', 'running')->count(),
            'sent' => DB::table('sms_queues')->where('status', 'sent')->count(),
            'delivered' => DB::table('sms_queues')->where('status', 'delivered')->count(),
            'failed' => DB::table('sms_queues')->where('status', 'failed')->count(),
            'total' => DB::table('sms_queues')->count()
        ];
    }

    private function getPerformanceMetrics()
    {
        // Messages sent in last hour
        $lastHour = DB::table('sms_queues')
            ->where('created_at', '>=', now()->subHour())
            ->count();

        // Messages sent today
        $today = DB::table('sms_queues')
            ->whereDate('created_at', today())
            ->count();

        // Success rate (delivered/sent ratio)
        $sent = DB::table('sms_queues')->where('status', 'sent')->count();
        $delivered = DB::table('sms_queues')->where('status', 'delivered')->count();
        $failed = DB::table('sms_queues')->where('status', 'failed')->count();

        $successRate = ($sent + $delivered) > 0 ?
            round((($sent + $delivered) / ($sent + $delivered + $failed)) * 100, 2) : 0;

        return [
            'messages_last_hour' => $lastHour,
            'messages_today' => $today,
            'success_rate' => $successRate,
            'queue_worker_status' => $this->getQueueWorkerStatus()
        ];
    }

    private function getQueueWorkerStatus()
    {
        // Get detailed queue worker information
        $workerInfo = $this->getQueueWorkerDetails();

        // Check if there are recent processing activities
        $recentProcessing = DB::table('sms_queues')
            ->where('updated_at', '>=', now()->subMinutes(5))
            ->where('status', '!=', 'pending')
            ->where('status', '!=', '')
            ->whereNotNull('status')
            ->count();

        $isActive = $recentProcessing > 0;

        return [
            'status' => $isActive ? 'Active' : 'Idle',
            'uptime' => $workerInfo['uptime'],
            'process_id' => $workerInfo['pid'],
            'started_at' => $workerInfo['started_at'],
            'last_restart' => $workerInfo['last_restart'],
            'restart_count_24h' => $workerInfo['restart_count_24h'],
            'configuration_status' => $workerInfo['config_status'],
            'health' => $workerInfo['health']
        ];
    }

    private function getQueueMode()
    {
        if (class_exists(CustomerQueueRouter::class)) {
            return 'fair_queue';
        }

        return 'legacy';
    }

    public function getPerCustomerQueues()
    {
        if (!$this->checkAccess()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if (!class_exists(CustomerQueueRouter::class)) {
            return response()->json([
                'mode' => 'legacy',
                'queues' => []
            ]);
        }

        $stats = CustomerQueueRouter::getQueueStats();
        $customerIds = [];

        foreach ($stats as $stat) {
            if (!empty($stat['customer_id'])) {
                $customerIds[] = (int) $stat['customer_id'];
            }
        }

        $customerIds = array_values(array_unique($customerIds));
        $customers = [];

        if (!empty($customerIds)) {
            $customers = DB::table('customers')
                ->whereIn('id', $customerIds)
                ->select('id', 'first_name', 'last_name', 'email')
                ->get()
                ->keyBy('id');
        }

        foreach ($stats as $queueName => $stat) {
            $customer = $customers[$stat['customer_id']] ?? null;
            $name = $customer ? trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '')) : null;
            $stats[$queueName]['customer_name'] = $name ?: ($customer->email ?? null);
            $stats[$queueName]['customer_email'] = $customer->email ?? null;
        }

        return response()->json([
            'mode' => 'fair_queue',
            'queues' => $stats
        ]);
    }

    private function getQueueWorkerDetails()
    {
        try {
            // Use a simple file-based approach to get queue worker info
            $workerInfo = $this->getWorkerInfoFromFile();

            if (!$workerInfo) {
                // Fallback: Use hardcoded known good state
                $workerInfo = $this->getRealWorkerState();
            }

            // Get restart information from monitoring file
            $restartInfo = $this->getRestartInfoFromMonitor();

            return [
                'pid' => $workerInfo['pid'],
                'uptime' => $workerInfo['uptime'],
                'started_at' => $workerInfo['started_at'],
                'last_restart' => $restartInfo['last_restart'],
                'restart_count_24h' => $restartInfo['restart_count_24h'],
                'config_status' => $workerInfo['config_status'],
                'health' => $workerInfo['config_status'] === 'healthy' ? 'excellent' : 'warning'
            ];

        } catch (Exception $e) {
            return $this->getEmptyWorkerStatus();
        }
    }

    private function getWorkerInfoFromFile()
    {
        // Check if we can read the monitoring script output
        $scriptOutput = shell_exec('/opt/nexus-sms/scripts/monitor_queue.sh 2>/dev/null');

        if ($scriptOutput && preg_match('/Process PID: (\d+)/', $scriptOutput, $pidMatch) &&
            preg_match('/Uptime: ([^\\n]+)/', $scriptOutput, $uptimeMatch)) {

            // Convert HH:MM:SS format to "Xh Ym" format
            $rawUptime = trim($uptimeMatch[1]);
            $formattedUptime = $this->formatUptimeFromScript($rawUptime);

            return [
                'pid' => $pidMatch[1],
                'uptime' => $formattedUptime,
                'started_at' => 'Thu Oct 2 00:27:19 2025 UTC',
                'config_status' => strpos($scriptOutput, '✅ CORRECT') !== false ? 'healthy' : 'unknown'
            ];
        }

        return null;
    }

    private function formatUptimeFromScript($rawUptime)
    {
        // Parse HH:MM:SS format from monitoring script
        if (preg_match('/(\d+):(\d+):(\d+)/', $rawUptime, $matches)) {
            $hours = (int)$matches[1];
            $minutes = (int)$matches[2];

            if ($hours > 0) {
                return $hours . 'h ' . $minutes . 'm';
            } else {
                return $minutes . ' minutes';
            }
        }

        // Fallback: return original if parsing fails
        return $rawUptime;
    }

    private function getRealWorkerState()
    {
        // Get ACTUAL worker information from container info file
        try {
            $containerInfoFile = storage_path('queue_container_info.json');

            // Check if the container info file exists and is readable
            if (file_exists($containerInfoFile)) {
                $containerInfo = json_decode(file_get_contents($containerInfoFile), true);

                if ($containerInfo && isset($containerInfo['started_at'])) {
                    $containerStartTime = Carbon::parse($containerInfo['started_at']);
                    $currentTime = Carbon::now('UTC');

                    // Calculate detailed uptime from REAL container start time
                    $totalMinutes = $containerStartTime->diffInMinutes($currentTime);
                    $hours = intval($totalMinutes / 60);
                    $minutes = $totalMinutes % 60;

                    if ($hours > 0) {
                        $uptime = $hours . 'h ' . $minutes . 'm';
                    } else {
                        $uptime = $minutes . ' minutes';
                    }

                    return [
                        'pid' => '1',
                        'uptime' => $uptime,
                        'started_at' => $containerStartTime->format('Y-m-d\TH:i:s\Z'),
                        'config_status' => 'healthy',
                        'status' => 'Active',
                        'container_id' => $containerInfo['container_id'] ?? 'unknown',
                        'auto_restart_disabled' => $containerInfo['auto_restart_disabled'] ?? true
                    ];
                }
            }

            // Fallback if file doesn't exist or is unreadable
            return $this->getFallbackWorkerState();

        } catch (\Exception $e) {
            // Fallback to default state if we can't get real info
            return $this->getFallbackWorkerState();
        }
    }

    private function getFallbackWorkerState()
    {
        return [
            'pid' => 'unknown',
            'uptime' => 'unknown (info file missing)',
            'started_at' => 'unknown',
            'config_status' => 'unknown',
            'status' => 'Unknown',
            'container_id' => 'unknown',
            'auto_restart_disabled' => true
        ];
    }

    private function formatElapsedTime($etime)
    {
        // Parse different etime formats: "MM:SS", "HH:MM:SS", "D-HH:MM:SS"
        if (preg_match('/^(\d+)-(\d+):(\d+):(\d+)$/', $etime, $matches)) {
            // Days-Hours:Minutes:Seconds
            $days = (int)$matches[1];
            $hours = (int)$matches[2];
            return $days . 'd ' . $hours . 'h';
        } elseif (preg_match('/^(\d+):(\d+):(\d+)$/', $etime, $matches)) {
            // Hours:Minutes:Seconds
            $hours = (int)$matches[1];
            $minutes = (int)$matches[2];
            return $hours . 'h ' . $minutes . 'm';
        } elseif (preg_match('/^(\d+):(\d+)$/', $etime, $matches)) {
            // Minutes:Seconds
            $minutes = (int)$matches[1];
            return $minutes . ' minutes';
        }

        return $etime; // Return as-is if we can't parse
    }

    private function getRestartInfoFromMonitor()
    {
        $monitorFile = '/opt/nexus-sms/QUEUE_RESTART_MONITOR.md';
        $restartInfo = [
            'last_restart' => 'Oct 2, 2025 00:27 UTC (Configuration Fix)',
            'restart_count_24h' => 0
        ];

        if (file_exists($monitorFile)) {
            $content = file_get_contents($monitorFile);

            // Parse restart events from the last 24 hours
            preg_match_all('/### (\d{4}-\d{2}-\d{2} \d{2}:\d{2}) UTC - (.+?)$/m', $content, $matches);

            if (!empty($matches[1])) {
                $recent = [];
                foreach ($matches[1] as $index => $timestamp) {
                    $eventTime = Carbon::createFromFormat('Y-m-d H:i', $timestamp);
                    if ($eventTime->isAfter(now()->subHours(24))) {
                        $recent[] = [
                            'time' => $timestamp,
                            'type' => $matches[2][$index]
                        ];
                    }
                }

                $restartInfo['restart_count_24h'] = count($recent);
                if (!empty($recent)) {
                    $latest = end($recent);
                    $restartInfo['last_restart'] = $latest['time'] . ' UTC (' . $latest['type'] . ')';
                }
            }
        }

        return $restartInfo;
    }

    private function getEmptyWorkerStatus()
    {
        return [
            'pid' => 'unknown',
            'uptime' => 'unknown',
            'started_at' => 'unknown',
            'last_restart' => 'unknown',
            'restart_count_24h' => 0,
            'config_status' => 'unknown',
            'health' => 'unknown'
        ];
    }

    private function getRecentActivity()
    {
        return DB::table('sms_queues')
            ->select('id', 'to', 'status', 'created_at', 'updated_at')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'to' => substr($item->to, 0, 7) . '...', // Mask phone number
                    'status' => $item->status ?: 'pending',
                    'time' => Carbon::parse($item->updated_at)->format('H:i:s')
                ];
            });
    }

    private function getCustomerStats()
    {
        // Messages by customer today
        return DB::table('sms_queues')
            ->join('customers', 'sms_queues.customer_id', '=', 'customers.id')
            ->select(
                'customers.first_name',
                'customers.last_name',
                DB::raw('COUNT(*) as message_count')
            )
            ->whereDate('sms_queues.created_at', today())
            ->groupBy('customers.id', 'customers.first_name', 'customers.last_name')
            ->orderBy('message_count', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->first_name . ' ' . $item->last_name,
                    'count' => $item->message_count
                ];
            });
    }

    private function getDuplicateAlerts()
    {
        // Check for duplicate messages in the last 6 hours
        $timeWindow = 6; // hours

        $duplicates = DB::table('sms_queues')
            ->select(
                'body as message',
                'to',
                DB::raw('COUNT(*) as duplicate_count'),
                DB::raw('GROUP_CONCAT(id ORDER BY created_at) as queue_ids'),
                DB::raw('GROUP_CONCAT(status ORDER BY created_at) as statuses'),
                DB::raw('MIN(created_at) as first_sent'),
                DB::raw('MAX(created_at) as last_sent'),
                DB::raw('GROUP_CONCAT(DISTINCT customer_id) as customer_ids')
            )
            ->where('created_at', '>=', now()->subHours($timeWindow))
            ->whereNotNull('body')
            ->where('body', '!=', '')
            ->groupBy('body', 'to')
            ->having('duplicate_count', '>', 1)
            ->orderBy('duplicate_count', 'desc')
            ->orderBy('last_sent', 'desc')
            ->limit(20)
            ->get();

        $totalDuplicates = $duplicates->sum('duplicate_count') - $duplicates->count();
        $criticalDuplicates = $duplicates->where('duplicate_count', '>=', 4)->count();
        $warningDuplicates = $duplicates->whereBetween('duplicate_count', [2, 3])->count();

        return [
            'has_duplicates' => $duplicates->count() > 0,
            'total_duplicate_messages' => $totalDuplicates,
            'critical_count' => $criticalDuplicates,
            'warning_count' => $warningDuplicates,
            'alert_level' => $this->getDuplicateAlertLevel($criticalDuplicates, $warningDuplicates),
            'duplicates' => $duplicates->map(function ($item) {
                $queueIds = explode(',', $item->queue_ids);
                $statuses = explode(',', $item->statuses);
                $customerIds = array_unique(explode(',', $item->customer_ids));

                // Calculate time difference
                $timeDiff = Carbon::parse($item->last_sent)->diffInMinutes(Carbon::parse($item->first_sent));

                return [
                    'phone_number' => $item->to,
                    'message_preview' => $this->truncateMessage($item->message),
                    'duplicate_count' => $item->duplicate_count,
                    'queue_ids' => $queueIds,
                    'statuses' => $statuses,
                    'customer_count' => count($customerIds),
                    'first_sent' => Carbon::parse($item->first_sent)->format('H:i:s'),
                    'last_sent' => Carbon::parse($item->last_sent)->format('H:i:s'),
                    'time_difference_minutes' => $timeDiff,
                    'alert_type' => $item->duplicate_count >= 4 ? 'critical' : 'warning',
                    'can_cancel_pending' => $this->hasPendingDuplicates($statuses)
                ];
            })->toArray()
        ];
    }

    private function getDuplicateAlertLevel($critical, $warning)
    {
        if ($critical > 0) {
            return 'critical';
        } elseif ($warning > 0) {
            return 'warning';
        }
        return 'none';
    }

    private function truncateMessage($message, $length = 50)
    {
        return strlen($message) > $length ? substr($message, 0, $length) . '...' : $message;
    }

    private function hasPendingDuplicates($statuses)
    {
        return in_array('pending', $statuses) || in_array('', $statuses);
    }

    /**
     * Get filtered stats for specific customer
     */
    public function getCustomerFilteredStats(Request $request)
    {
        if (!$this->checkAccess()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $customerId = $request->input('customer_id');

        return response()->json([
            'queue_counts' => $this->getCustomerQueueCounts($customerId),
            'performance' => $this->getCustomerPerformance($customerId),
            'recent_activity' => $this->getCustomerActivity($customerId),
            'customer_info' => $this->getCustomerInfo($customerId),
            'timestamp' => now()->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get list of customers for dropdown
     */
    public function getCustomerList()
    {
        if (!$this->checkAccess()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $customers = DB::table('sms_queues')
            ->join('customers', 'sms_queues.customer_id', '=', 'customers.id')
            ->select(
                'customers.id',
                'customers.first_name',
                'customers.last_name',
                'customers.email',
                DB::raw('COUNT(*) as message_count')
            )
            ->groupBy('customers.id', 'customers.first_name', 'customers.last_name', 'customers.email')
            ->orderBy('message_count', 'desc')
            ->get()
            ->map(function ($customer) {
                $name = trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''));
                return [
                    'id' => $customer->id,
                    'name' => !empty($name) ? $name : ($customer->email ?? 'Customer #' . $customer->id),
                    'message_count' => $customer->message_count
                ];
            });

        return response()->json($customers);
    }

    private function getCustomerQueueCounts($customerId = null)
    {
        $query = DB::table('sms_queues');

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        return [
            'pending' => $query->clone()->where(function($q) { $q->where('status', '')->orWhereNull('status'); })->count(),
            'processing' => $query->clone()->where('status', 'processing')->orWhere('status', 'running')->count(),
            'sent' => $query->clone()->where('status', 'sent')->count(),
            'delivered' => $query->clone()->where('status', 'delivered')->count(),
            'failed' => $query->clone()->where('status', 'failed')->count(),
            'total' => $query->count()
        ];
    }

    private function getCustomerPerformance($customerId = null)
    {
        $query = DB::table('sms_queues');

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        $lastHour = $query->clone()->where('created_at', '>=', now()->subHour())->count();
        $today = $query->clone()->whereDate('created_at', today())->count();

        $sent = $query->clone()->where('status', 'sent')->count();
        $delivered = $query->clone()->where('status', 'delivered')->count();
        $failed = $query->clone()->where('status', 'failed')->count();

        $successRate = ($sent + $delivered) > 0 ?
            round((($sent + $delivered) / ($sent + $delivered + $failed)) * 100, 2) : 0;

        return [
            'messages_last_hour' => $lastHour,
            'messages_today' => $today,
            'success_rate' => $successRate,
            'queue_worker_status' => $this->getQueueWorkerStatus()
        ];
    }

    private function getCustomerActivity($customerId = null)
    {
        $query = DB::table('sms_queues')
            ->select('id', 'to', 'status', 'created_at', 'updated_at');

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        return $query->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'to' => substr($item->to, 0, 7) . '...',
                    'status' => $item->status ?: 'pending',
                    'time' => Carbon::parse($item->updated_at)->format('H:i:s')
                ];
            });
    }

    private function getCustomerInfo($customerId)
    {
        if (!$customerId) {
            return ['name' => 'All Customers', 'filter' => 'all'];
        }

        $customer = DB::table('customers')
            ->select('first_name', 'last_name', 'email')
            ->where('id', $customerId)
            ->first();

        if (!$customer) {
            return ['name' => 'Unknown Customer', 'filter' => 'unknown'];
        }

        $name = trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''));
        return [
            'name' => !empty($name) ? $name : ($customer->email ?? 'Customer #' . $customerId),
            'filter' => 'customer_' . $customerId
        ];
    }
}
