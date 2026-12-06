<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subscription_notifications', function (Blueprint $table) {
            $table->string('claim_token', 40)->nullable()->after('expiry_date');
            $table->timestamp('claimed_at')->nullable()->after('claim_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscription_notifications', function (Blueprint $table) {
            $table->dropColumn(['claim_token', 'claimed_at']);
        });
    }
};
