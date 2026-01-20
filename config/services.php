<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'infobip' => [
        'webhook_secret' => env('INFOBIP_WEBHOOK_SECRET'),
        // Throttling control for Infobip API requests (applies to both SMS v3 and MMS v2 payloads).
        // Real-world throughput is still subject to Infobip + carrier 10DLC limits.
        'sending_speed_limit_per_minute' => (int) env('INFOBIP_SENDING_SPEED_LIMIT_PER_MINUTE', 600),
    ],

    'cloudconvert' => [
        'api_key' => env('CLOUDCONVERT_API_KEY'),
        'sandbox' => env('CLOUDCONVERT_SANDBOX', false),
    ],

    'pandas' => [
        'url' => env('PANDAS_SERVICE_URL', 'http://pandas-microservice:8001'),
    ],

];
