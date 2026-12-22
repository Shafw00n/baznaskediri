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

    'whatsapp' => [
        'driver' => env('WA_DRIVER', 'fonnte'), // 'fonnte' | 'wablas'
        'enabled' => filter_var(env('WA_NOTIF_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'bulk_max_per_click' => max(1, (int) env('WA_BULK_MAX_PER_CLICK', 25)),
        'bulk_max_per_day' => max(1, (int) env('WA_BULK_MAX_PER_DAY', 100)),
        'bulk_delay_seconds' => max(0, (int) env('WA_BULK_DELAY_SECONDS', 2)),
        'bulk_cooldown_days' => max(0, (int) env('WA_BULK_COOLDOWN_DAYS', 30)),
        'bulk_hours_enabled' => filter_var(env('WA_BULK_HOURS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'bulk_start_hour' => (int) env('WA_BULK_START_HOUR', 8),
        'bulk_end_hour' => (int) env('WA_BULK_END_HOUR', 20),
    ],

    'fonnte' => [
        'url' => env('FONNTE_URL', 'https://api.fonnte.com/send'),
        'token' => env('FONNTE_TOKEN'),
        'enabled' => null,
    ],

    'wablas' => [
        'url' => env('WABLAS_URL', 'https://sby.wablas.com/api/v2/send-message'),
        'token' => env('WABLAS_TOKEN'),
        'secret_key' => env('WABLAS_SECRET_KEY'),
    ],

];
