<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ApiRateLimitMiddleware
{
    public function handle(Request $request, Closure $next, $maxAttempts = 60, $decayMinutes = 1)
    {
        $key = $this->resolveRequestSignature($request);
        $maxAttempts = (int) $maxAttempts;
        $decayMinutes = (int) $decayMinutes;
        
        if ($this->tooManyAttempts($key, $maxAttempts, $decayMinutes)) {
            Log::warning('Rate limit exceeded', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
                'user_id' => auth()->id(),
            ]);
            
            return response()->json([
                'error' => 'Too many requests',
                'message' => 'Rate limit exceeded. Please try again later.',
                'retry_after' => $this->getRetryAfter($key, $decayMinutes)
            ], 429);
        }
        
        $this->incrementAttempts($key, $decayMinutes);
        
        $response = $next($request);
        
        return $this->addHeaders($response, $maxAttempts, $this->calculateRemainingAttempts($key, $maxAttempts));
    }
    
    protected function resolveRequestSignature(Request $request)
    {
        $userId = auth()->id();
        if ($userId) {
            return 'user:' . $userId;
        }
        
        return 'ip:' . $request->ip();
    }
    
    protected function tooManyAttempts($key, $maxAttempts, $decayMinutes)
    {
        return Cache::get($key, 0) >= $maxAttempts;
    }
    
    protected function incrementAttempts($key, $decayMinutes)
    {
        Cache::increment($key, 1);
        
        if (Cache::get($key) === 1) {
            Cache::put($key, 1, now()->addMinutes($decayMinutes));
        }
    }
    
    protected function calculateRemainingAttempts($key, $maxAttempts)
    {
        return max(0, $maxAttempts - Cache::get($key, 0));
    }
    
    protected function getRetryAfter($key, $decayMinutes)
    {
        return Cache::get($key . ':timer', now()->addMinutes($decayMinutes))->diffInSeconds();
    }
    
    protected function addHeaders($response, $maxAttempts, $remainingAttempts)
    {
        $response->headers->add([
            'X-RateLimit-Limit' => $maxAttempts,
            'X-RateLimit-Remaining' => $remainingAttempts,
        ]);
        
        return $response;
    }
}