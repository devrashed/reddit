<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_checkouts', function (Blueprint $table): void {
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->string('provider_product_id', 64)->nullable();
            $table->string('provider_price_id', 64)->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('failure_reason', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_checkouts', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'idempotency_key',
                'provider_product_id',
                'provider_price_id',
                'amount',
                'currency',
                'checkout_url',
                'failure_reason',
            ]);
        });
    }
};
