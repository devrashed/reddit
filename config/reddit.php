<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pending Post Rechecking
    |--------------------------------------------------------------------------
    |
    | Bounds the number of stored pending posts re-evaluated per run. This is
    | local database work only and never calls the source platform.
    |
    */

    'pending_recheck_max_posts' => (int) env('REDDIT_PENDING_RECHECK_MAX_POSTS', 300),

    'pending_recheck_batch_size' => (int) env('REDDIT_PENDING_RECHECK_BATCH_SIZE', 100),

    /*
    |--------------------------------------------------------------------------
    | Manual JSON Import Limits
    |--------------------------------------------------------------------------
    |
    | max_characters is the server-side validation limit for the pasted JSON.
    | max_request_bytes protects the import endpoint before PHP parses a very
    | large request body. The effective limit also respects post_max_size.
    |
    */

    'import_max_characters' => (int) env('REDDIT_IMPORT_MAX_CHARACTERS', 8_000_000),

    'import_max_request_bytes' => (int) env('REDDIT_IMPORT_REQUEST_MAX_BYTES', 16_000_000),

];
