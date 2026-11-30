<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Comment Collection
    |--------------------------------------------------------------------------
    |
    | scope: all imported posts or qualified posts only.
    | wait_minutes: delay after import/qualification before collection starts.
    |
    */

    'scope' => env('REDDIT_COMMENTS_SCOPE', 'all'),

    /*
    |--------------------------------------------------------------------------
    | Comment Provider
    |--------------------------------------------------------------------------
    |
    | Any class implementing App\Contracts\RedditCommentProvider can be used.
    | Swap the provider by changing this configuration value.
    |
    */

    'provider' => env('REDDIT_COMMENTS_PROVIDER', 'App\\Services\\Reddit\\RedditOAuthCommentProvider'),

    'batch_size' => (int) env('REDDIT_COMMENTS_BATCH_SIZE', 25),

    'max_attempts' => (int) env('REDDIT_COMMENTS_MAX_ATTEMPTS', 3),

    'lock_seconds' => (int) env('REDDIT_COMMENTS_LOCK_SECONDS', 600),

    'job_timeout' => (int) env('REDDIT_COMMENTS_JOB_TIMEOUT', 120),

    'unique_for' => (int) env('REDDIT_COMMENTS_UNIQUE_FOR', 3600),

    'backoff' => [60, 300, 900],

    'rate_limit_per_minute' => (int) env('REDDIT_COMMENTS_RATE_LIMIT', 30),

    'http_timeout' => (int) env('REDDIT_COMMENTS_HTTP_TIMEOUT', 20),

    'http_connect_timeout' => (int) env('REDDIT_COMMENTS_CONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Approved Reddit API Provider
    |--------------------------------------------------------------------------
    |
    | Uses Reddit's OAuth API. Set credentials only when the application has
    | approved API access. Direct .json scraping endpoints are not used.
    |
    */

    'reddit_oauth' => [
        'client_id' => env('REDDIT_CLIENT_ID'),
        'client_secret' => env('REDDIT_CLIENT_SECRET'),
        'user_agent' => env('REDDIT_USER_AGENT', 'RedditBusinessLab/1.0'),
        'token_url' => env('REDDIT_TOKEN_URL', 'https://www.reddit.com/api/v1/access_token'),
        'api_base_url' => env('REDDIT_API_BASE_URL', 'https://oauth.reddit.com'),
        'limit' => (int) env('REDDIT_COMMENTS_LIMIT', 100),
        'depth' => (int) env('REDDIT_COMMENTS_DEPTH', 10),
        'sort' => env('REDDIT_COMMENTS_SORT', 'top'),
    ],

];
