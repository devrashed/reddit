<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paddle_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_payment_id')->constrained()->restrictOnDelete();
            $table->string('provider', 32);
            $table->string('environment', 16);
            $table->string('provider_adjustment_id', 64);
            $table->string('kind', 32);
            $table->string('status', 32);
            $table->decimal('total', 12, 2)->default(0);
            $table->char('currency', 3)->default('USD');
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['provider', 'environment', 'provider_adjustment_id'],
                'adjustments_provider_adjustment_unique'
            );
            $table->index(
                ['subscription_payment_id', 'occurred_at'],
                'adjustments_payment_occurred_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paddle_adjustments');
    }
};
