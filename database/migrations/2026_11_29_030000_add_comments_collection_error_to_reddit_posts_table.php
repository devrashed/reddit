<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the comment collection error field and normalize the processing status.
     */
    public function up(): void
    {
        Schema::table('reddit_posts', function (Blueprint $table) {
            $table->text('comments_collection_error')->nullable();
        });

        DB::table('reddit_posts')
            ->where('comments_collection_status', 'running')
            ->update(['comments_collection_status' => 'processing']);
    }

    /**
     * Revert the status label and remove the error field.
     */
    public function down(): void
    {
        DB::table('reddit_posts')
            ->where('comments_collection_status', 'processing')
            ->update(['comments_collection_status' => 'running']);

        Schema::table('reddit_posts', function (Blueprint $table) {
            $table->dropColumn('comments_collection_error');
        });
    }
};
