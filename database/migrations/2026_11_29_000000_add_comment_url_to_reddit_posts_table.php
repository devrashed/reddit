<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legacy comment_url column kept for database compatibility.
     */
    public function up(): void
    {
        Schema::table('reddit_posts', function (Blueprint $table) {
            $table->text('comment_url')->nullable();
        });
    }

    /**
     * Remove only the generated comments endpoint.
     */
    public function down(): void
    {
        Schema::table('reddit_posts', function (Blueprint $table) {
            $table->dropColumn('comment_url');
        });
    }
};
