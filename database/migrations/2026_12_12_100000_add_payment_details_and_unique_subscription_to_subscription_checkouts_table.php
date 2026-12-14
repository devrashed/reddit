<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_checkouts', function (Blueprint $table): void {
            // Verified Paddle payment facts kept on the checkout between "paid" and "activated"
            // (Design B'): transaction/subscription/customer ids, minor-unit totals, billing period.
            $table->json('payment_details')->nullable();

            // One checkout activates one subscription. Multiple NULLs stay allowed (MySQL/MariaDB/SQLite).
            $table->unique('subscription_id', 'checkouts_subscription_unique');
        });
    }

    public function down(): void
    {
        // Rolling back drops payment_details; a checkout that is paid but not yet activated would lose
        // the facts needed to activate it (they would have to be rebuilt from its webhook event).
        // On MySQL/MariaDB the unique index replaces the foreign key's own index, and a foreign key may not
        // lose its last index. Give it a plain index first, then drop the unique one.
        if (! Schema::hasIndex('subscription_checkouts', 'checkouts_subscription_id_index')) {
            Schema::table('subscription_checkouts', function (Blueprint $table): void {
                $table->index('subscription_id', 'checkouts_subscription_id_index');
            });
        }

        Schema::table('subscription_checkouts', function (Blueprint $table): void {
            $table->dropUnique('checkouts_subscription_unique');
            $table->dropColumn('payment_details');
        });
    }
};
