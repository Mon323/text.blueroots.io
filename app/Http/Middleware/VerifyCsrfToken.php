<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        '/inbound/*',
        '/webhook/deliver',
        '/payment/coin/webhook',
        '/payment/ssl/success',
        '/plivo/webhook/*',
        '/sender-id/coin/webhook',
        '/payment/number/purchase/ssl/success',
        '/payment/sender-id/purchase/ssl/success',
        '/payment/topup/ssl/success',
        '/payment/topup/ssl/success',
        '/payment/topup/uddoktapay/success',
        '/import/template',
        '/api/webhooks/*',  // InfoBip webhooks - no CSRF needed
    ];
}
