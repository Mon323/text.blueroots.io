<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class ErrorLoggingMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        
        // Log errors with context
        if ($response->getStatusCode() >= 400) {
            $context = [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'status_code' => $response->getStatusCode(),
                'user_id' => Auth::id(),
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip(),
                'request_data' => $request->except(['password', 'password_confirmation', '_token']),
                'timestamp' => now()->toISOString()
            ];
            
            if ($response->getStatusCode() >= 500) {
                Log::error("HTTP {$response->getStatusCode()} Error", $context);
            } elseif ($response->getStatusCode() >= 400) {
                Log::warning("HTTP {$response->getStatusCode()} Client Error", $context);
            }
        }
        
        return $response;
    }
}