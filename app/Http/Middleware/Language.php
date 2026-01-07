<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cookie;

class Language
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Get locale from cookie or default to system setting/English
        if (Cookie::has('user_locale')) {
            $locale = Cookie::get('user_locale');
        } else {
            // Use system language setting or default to English
            $locale = isset(json_decode(get_settings('local_setting'))->language) 
                ? json_decode(get_settings('local_setting'))->language 
                : 'en';
            
            // Set cookie for future requests
            Cookie::queue(Cookie::make('user_locale', $locale, 1440));
        }

        if (!Session::has('locale')) {
            Session::put('locale', $locale);
        }
        App::setLocale(session('locale'));

        return $next($request);
    }
}