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

    'payment_simulator' => [
        'enabled' => env('PAYMENT_SIMULATOR_ENABLED', false),
        'test_databases' => array_filter(explode(',', env('PAYMENT_SIMULATOR_TEST_DATABASES', 'electrofix_test'))),
        'fail_generation' => env('PAYMENT_SIMULATOR_FAIL_GENERATION', false),
    ],

    'payment_qr_provider' => env('PAYMENT_QR_PROVIDER', 'pagosya_sandbox'),

    'pagosya_sandbox' => [
        'api_key' => env('PAGOSYA_SANDBOX_API_KEY'),
        'base_url' => env(
            'PAGOSYA_BASE_URL',
            'https://nbjwpakpimrqfocsxkda.supabase.co/functions/v1',
        ),
    ],

];
