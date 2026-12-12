<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_package_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_package_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('environment', 16);
            $table->string('product_id', 64);
            $table->string('price_id', 64);
            $table->string('billing_type', 20);
            $table->char('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['provider', 'environment', 'price_id'],
                'package_prices_provider_price_unique'
            );
            $table->index(
                ['subscription_package_id', 'environment', 'is_active'],
                'package_prices_package_environment_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_package_prices');
    }
};
