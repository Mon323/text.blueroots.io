<?php

namespace App\Http\Middleware;

use Closure;

class EmailVerify
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next,$guard = null)
    {
        if(config('picosms.email_verify') && !auth('customer')->user()->email_verified_at){
            auth($guard)->logout();
            return redirect()->route('login')->with('fail','Email has not verified yet. Please verify email before login');
        }

        $maintence=get_settings('maintence_mode');
        if($maintence && $maintence=='enable'){
            return redirect()->route('maintenance');
        }


        if(auth('customer')->user()->type=='staff'){

            $validate_array=['customer.chat.get.numbers','customer.chat.index','customer.chat.get.data','customer.logout'];
            $crr_route_name=\Request::route()->getName();

            if($crr_route_name=='customer.billing.index'){
                return redirect()->route('customer.chat.index');
            }

            if(!in_array($crr_route_name, $validate_array)){
                return abort('404');
            }
        }


        return $next($request);
    }
}
