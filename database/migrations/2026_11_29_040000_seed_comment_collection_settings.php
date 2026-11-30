<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seed initial database-backed comments collection settings.
     */
    public function up(): void
    {
        $now = now();

        DB::table('settings')->insertOrIgnore([
            [
                'group' => 'comments',
                'key' => 'comments.auto_enabled',
                'value' => '1',
                'type' => 'boolean',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'group' => 'comments',
                'key' => 'comments.check_interval_minutes',
                'value' => '10',
                'type' => 'integer',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'group' => 'comments',
                'key' => 'comments.wait_minutes',
                'value' => '60',
                'type' => 'integer',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Keep persisted comment settings on rollback.
     */
    public function down(): void
    {
        //
    }
};
