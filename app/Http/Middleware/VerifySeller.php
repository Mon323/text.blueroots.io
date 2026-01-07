<?php

namespace App\Http\Middleware;

use App\Models\BecameReseller;
use Closure;
use Illuminate\Http\Request;

class VerifySeller
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $customer=auth('customer')->user();
        $verification=BecameReseller::where('customer_id', $customer->id)->orderByDesc('created_at')->first();
        if($customer->type=='normal' || $customer->type=='master_reseller_customer' || $customer->type=='reseller_customer'){
            return $next($request);
        }

        if(!isset($verification->status) || $verification->status =='rejected' || $verification->status =='pending'){
            return redirect()->route('customer.became.seller')->withErrors(['failed'=>'Your account is not verified, Please verify first']);
        }
        return $next($request);
    }
}
