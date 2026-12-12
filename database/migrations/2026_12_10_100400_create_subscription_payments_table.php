<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->string('provider', 32);
            $table->string('environment', 16);
            $table->string('provider_transaction_id', 64);
            $table->string('provider_subscription_id', 64)->nullable();
            $table->string('kind', 32);
            $table->string('status', 32);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->char('currency', 3)->default('USD');
            $table->timestamp('paid_at')->nullable();
            $table->string('receipt_url', 2048)->nullable();
            $table->string('invoice_number', 120)->nullable();
            $table->timestamps();

            $table->unique(
                ['provider', 'environment', 'provider_transaction_id'],
                'payments_provider_transaction_unique'
            );
            $table->index(['subscription_id', 'paid_at'], 'payments_subscription_paid_index');
            $table->index(['provider', 'status', 'paid_at'], 'payments_provider_status_paid_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
