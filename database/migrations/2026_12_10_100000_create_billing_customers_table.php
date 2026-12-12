<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_customers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32);
            $table->string('environment', 16);
            $table->string('provider_customer_id', 64);
            $table->timestamps();

            $table->unique(
                ['provider', 'environment', 'provider_customer_id'],
                'billing_customers_provider_customer_unique'
            );
            $table->unique(
                ['user_id', 'provider', 'environment'],
                'billing_customers_user_provider_environment_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_customers');
    }
};
