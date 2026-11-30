<?php

use App\Services\Reddit\RedditCommentUrlBackfillService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the generated comments endpoint and backfill existing posts.
     */
    public function up(): void
    {
        Schema::table('reddit_posts', function (Blueprint $table) {
            $table->text('comment_url')->nullable();
        });

        app(RedditCommentUrlBackfillService::class)->run();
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
