<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paddle_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider_event_id', 64)->unique();
            $table->string('event_type', 80);
            $table->timestamp('occurred_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->string('status', 32)->default('received');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->text('last_error')->nullable();
            $table->longText('payload')->nullable();
            $table->timestamps();

            $table->index(['status', 'next_attempt_at'], 'webhook_events_status_attempt_index');
            $table->index('event_type', 'webhook_events_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paddle_webhook_events');
    }
};
