<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->string('payment_provider', 32)->default('manual');
            $table->string('provider_environment', 16)->nullable();
            $table->string('provider_subscription_id', 64)->nullable()->unique();
            $table->string('provider_price_id', 64)->nullable();
            $table->string('provider_status', 32)->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('next_billed_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('scheduled_change_at')->nullable();
            $table->timestamp('last_provider_event_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();

            $table->index(
                ['payment_provider', 'provider_status'],
                'subscriptions_provider_status_index'
            );
            $table->index(
                ['payment_provider', 'current_period_end'],
                'subscriptions_provider_period_end_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropUnique(['provider_subscription_id']);
            $table->dropIndex('subscriptions_provider_status_index');
            $table->dropIndex('subscriptions_provider_period_end_index');
            $table->dropColumn([
                'payment_provider',
                'provider_environment',
                'provider_subscription_id',
                'provider_price_id',
                'provider_status',
                'current_period_start',
                'current_period_end',
                'next_billed_at',
                'cancel_at_period_end',
                'scheduled_change_at',
                'last_provider_event_at',
                'last_synced_at',
            ]);
        });
    }
};
