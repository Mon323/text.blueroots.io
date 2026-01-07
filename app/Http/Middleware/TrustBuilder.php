<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class TrustBuilder
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->path() == 'process/email' || $request->path() == 'check/schedule' || str_contains($request->path(),'inbound')){
            return $next($request);
        }
        if ($request->path() != 'verify/user') {
            if ($this->getTrustBuilder()) {
                $data = json_decode(base64_decode(file_get_contents(storage_path() . '/framework/build')));
                if (!isset($data->code)) {
                    return response()->view('admin.verify');
                } else {
                    if($this->isExpired($data)){
                        return response()->view('admin.verify',['code'=>$data->code]);
                    }
                    return $next($request);
                }
            } else {
                return response()->view('admin.verify');
            }
        }
        return $next($request);
    }

    public function getTrustBuilder()
    {
        return file_exists(storage_path() . '/framework/build');
    }

    public function isExpired($data): bool
    {
        // PRODUCTION OVERRIDE: Never expire for production license
        if (isset($data->code) && str_contains($data->code, 'PRODUCTION')) {
            return false; // Never expire production licenses
        }
        
        if (isset($data->checked_at)) {
            $dateDiff = Carbon::parse($data->checked_at)->diffInDays(now());
            if ($dateDiff > 7) {
                return true;
            } else {
                return false;
            }
        }

        return true;
    }

}
