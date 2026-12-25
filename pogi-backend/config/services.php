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

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'kemenkes' => [
        'portal_url' => env('KEMENKES_PORTAL_URL', 'https://satusehat.kemkes.go.id/sdmk/login'),
    ],

    'kemenkes_api' => [
        'integration_api_key' => env('INTEGRATION_API_KEY', ''),
        'webhook_secret' => env('INTEGRATION_WEBHOOK_SECRET', ''),
        'base_url' => env('KEMENKES_API_BASE_URL', ''),
        'token_url' => env('KEMENKES_API_TOKEN_URL', ''),
        'client_id' => env('KEMENKES_CLIENT_ID', ''),
        'client_secret' => env('KEMENKES_CLIENT_SECRET', ''),
    ],

    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'generic'),
        'gateway_url' => env('WHATSAPP_GATEWAY_URL'),
        'gateway_token' => env('WHATSAPP_GATEWAY_TOKEN'),
        'openwa_session_id' => env('WHATSAPP_OPENWA_SESSION_ID', 'default'),
        'webhook_secret' => env('WHATSAPP_WEBHOOK_SECRET', ''),
    ],

    'cron' => [
        'secret' => env('CRON_SECRET'),
    ],

];
