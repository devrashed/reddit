<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Paddle Environment
    |--------------------------------------------------------------------------
    |
    | Sandbox is the default environment. Live must be selected explicitly.
    | Credentials and Paddle identifiers are kept separate per environment so
    | sandbox data can never silently activate live access (or the reverse).
    |
    */

    'environment' => env('PADDLE_ENV', 'sandbox'),

    'webhook_tolerance_seconds' => 5,

    // Run the event processor right after the webhook response. The scheduled `paddle:process-webhooks`
    // command is the retry safety net either way.
    'process_webhooks_after_response' => env('PADDLE_PROCESS_AFTER_RESPONSE', true),

    'environments' => [

        'sandbox' => [
            'api_key' => env('PADDLE_SANDBOX_API_KEY'),
            'client_token' => env('PADDLE_SANDBOX_CLIENT_TOKEN'),
            'webhook_secret' => env('PADDLE_SANDBOX_WEBHOOK_SECRET'),

            'products' => [
                'starter' => env('PADDLE_SANDBOX_PRODUCT_STARTER'),
                'lifetime' => env('PADDLE_SANDBOX_PRODUCT_LIFETIME'),
            ],

            'prices' => [
                'starter' => env('PADDLE_SANDBOX_PRICE_STARTER'),
                'lifetime' => env('PADDLE_SANDBOX_PRICE_LIFETIME'),
            ],
        ],

        'live' => [
            'api_key' => env('PADDLE_LIVE_API_KEY'),
            'client_token' => env('PADDLE_LIVE_CLIENT_TOKEN'),
            'webhook_secret' => env('PADDLE_LIVE_WEBHOOK_SECRET'),

            'products' => [
                'starter' => env('PADDLE_LIVE_PRODUCT_STARTER'),
                'lifetime' => env('PADDLE_LIVE_PRODUCT_LIFETIME'),
            ],

            'prices' => [
                'starter' => env('PADDLE_LIVE_PRICE_STARTER'),
                'lifetime' => env('PADDLE_LIVE_PRICE_LIFETIME'),
            ],
        ],

    ],

];
