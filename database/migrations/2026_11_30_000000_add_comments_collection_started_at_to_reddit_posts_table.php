<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track when the latest comments collection attempt started.
     */
    public function up(): void
    {
        Schema::table('reddit_posts', function (Blueprint $table) {
            $table->timestamp('comments_collection_started_at')->nullable();
        });
    }

    /**
     * Remove the additive collection start timestamp.
     */
    public function down(): void
    {
        Schema::table('reddit_posts', function (Blueprint $table) {
            $table->dropColumn('comments_collection_started_at');
        });
    }
};
