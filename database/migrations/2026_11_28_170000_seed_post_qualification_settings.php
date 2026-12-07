<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seed the initial database-backed qualification defaults.
     */
    public function up(): void
    {
        $now = now();

        DB::table('settings')->insertOrIgnore([
            [
                'group' => 'qualification',
                'key' => 'qualification.min_upvotes',
                'value' => '5',
                'type' => 'integer',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'group' => 'qualification',
                'key' => 'qualification.min_comments',
                'value' => '5',
                'type' => 'integer',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Keep persisted qualification settings on rollback.
     */
    public function down(): void
    {
        //
    }
};
