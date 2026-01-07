<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckCustomerStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
    
        $user = auth('customer')->user();

        if ($user && $user->status == 'Inactive') {

            auth('customer')->logout();
    
            return redirect()->route('login')->with('fail', 'Account has been temporarily ban. Please Contact Admin');
        }

        return $next($request);
    }
}
