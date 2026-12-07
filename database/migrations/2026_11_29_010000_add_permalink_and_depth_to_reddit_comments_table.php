<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add normalized comment URL and nesting depth.
     */
    public function up(): void
    {
        Schema::table('reddit_comments', function (Blueprint $table) {
            $table->text('permalink')->nullable();
            $table->unsignedSmallInteger('depth')->default(0);

            $table->index(['post_id', 'depth'], 'reddit_comments_post_depth_idx');
        });
    }

    /**
     * Remove the additive comment metadata columns.
     */
    public function down(): void
    {
        Schema::table('reddit_comments', function (Blueprint $table) {
            $table->dropIndex('reddit_comments_post_depth_idx');
            $table->dropColumn(['permalink', 'depth']);
        });
    }
};
