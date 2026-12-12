<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_checkouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_package_id')->constrained()->restrictOnDelete();
            $table->string('provider', 32);
            $table->string('environment', 16);
            $table->string('provider_transaction_id', 64);
            $table->string('status', 32)->default('pending');
            $table->json('package_snapshot')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['provider', 'environment', 'provider_transaction_id'],
                'checkouts_provider_transaction_unique'
            );
            $table->index(['user_id', 'status'], 'checkouts_user_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_checkouts');
    }
};
