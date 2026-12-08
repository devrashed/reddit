<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Member data export
    |--------------------------------------------------------------------------
    |
    | Export files are written to a private disk (never "public") and can only be
    | downloaded by their owner until they expire. Expired files are deleted by
    | the member-exports:cleanup command (scheduled hourly).
    |
    */

    'export_disk' => env('MEMBER_EXPORT_DISK', 'local'),

    'export_expiry_hours' => (int) env('MEMBER_EXPORT_EXPIRY_HOURS', 24),

    // A "processing" export older than this is considered crashed and is failed by the cleanup command.
    'export_stale_minutes' => 30,

];
