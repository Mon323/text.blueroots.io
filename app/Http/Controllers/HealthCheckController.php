<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class HealthCheckController extends Controller
{
    public function basic()
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toISOString(),
            'version' => config('app.version', '1.0.0')
        ]);
    }
    
    public function detailed()
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'queue' => $this->checkQueue(),
            'storage' => $this->checkStorage(),
            'infobip' => $this->checkInfobip()
        ];
        
        $overallStatus = collect($checks)->every(fn($check) => $check['status'] === 'ok') ? 'ok' : 'error';
        
        return response()->json([
            'status' => $overallStatus,
            'timestamp' => now()->toISOString(),
            'checks' => $checks
        ], $overallStatus === 'ok' ? 200 : 503);
    }
    
    protected function checkDatabase()
    {
        try {
            DB::connection()->getPdo();
            $result = DB::select('SELECT 1 as test');
            
            return [
                'status' => 'ok',
                'response_time' => $this->measureTime(fn() => DB::select('SELECT 1'))
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Database connection failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    protected function checkRedis()
    {
        try {
            Cache::put('health_check', 'test', 60);
            $result = Cache::get('health_check');
            
            return [
                'status' => $result === 'test' ? 'ok' : 'error',
                'response_time' => $this->measureTime(fn() => Cache::get('health_check'))
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Redis connection failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    protected function checkQueue()
    {
        try {
            $queueSize = DB::table('jobs')->count();
            $failedJobs = DB::table('failed_jobs')->count();
            
            return [
                'status' => 'ok',
                'queue_size' => $queueSize,
                'failed_jobs' => $failedJobs,
                'warning' => $queueSize > 1000 ? 'High queue size detected' : null
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Queue check failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    protected function checkStorage()
    {
        try {
            $diskFree = disk_free_space(storage_path());
            $diskTotal = disk_total_space(storage_path());
            $diskUsedPercent = round(($diskTotal - $diskFree) / $diskTotal * 100, 2);
            
            return [
                'status' => $diskUsedPercent < 90 ? 'ok' : 'warning',
                'disk_used_percent' => $diskUsedPercent,
                'disk_free_gb' => round($diskFree / 1024 / 1024 / 1024, 2),
                'warning' => $diskUsedPercent > 90 ? 'Low disk space' : null
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Storage check failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    protected function checkInfobip()
    {
        try {
            // Check if Infobip credentials are configured
            $apiKey = config('services.infobip.api_key') ?? env('INFOBIP_API_KEY');
            
            return [
                'status' => $apiKey ? 'ok' : 'warning',
                'configured' => (bool) $apiKey,
                'message' => $apiKey ? 'Infobip configured' : 'Infobip API key not configured'
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Infobip check failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    protected function measureTime(callable $callback)
    {
        $start = microtime(true);
        $callback();
        return round((microtime(true) - $start) * 1000, 2) . 'ms';
    }
}