<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    'google' => [
        'client_id' => trim((string) env('GOOGLE_CLIENT_ID')) ?: null,
        'client_secret' => trim((string) env('GOOGLE_CLIENT_SECRET')) ?: null,
        'redirect' => trim((string) env('GOOGLE_REDIRECT_URI')) ?: '/auth/google/callback',
        'maps_api_key' => trim((string) env('GOOGLE_MAPS_API_KEY')) ?: null,
        'maps_map_id' => trim((string) env('GOOGLE_MAPS_MAP_ID')) ?: 'DEMO_MAP_ID',
    ],

    'otp' => [
        'enabled' => filter_var(env('OTP_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'firebase' => [
        'project_id' => trim((string) env('FIREBASE_PROJECT_ID')) ?: null,
        'credentials' => trim((string) env('FIREBASE_CREDENTIALS')) ?: null,
        'vapid_key' => trim((string) env('FIREBASE_VAPID_KEY')) ?: null,
    ],

];
