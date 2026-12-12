<?php

namespace Tests\Feature\Payments;

use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddleCheckoutCleanupTest extends TestCase
{
    use InteractsWithPaddle;
    use RefreshDatabase;

    public function test_cleanup_expires_stale_processing_checkouts_without_deleting_history(): void
    {
        $this->configurePaddle();
        $packages = $this->createPaddlePackages();
        $user = User::factory()->create();

        $stale = $this->checkout($user, $packages['starter'], [
            'status' => 'processing',
            'provider_transaction_id' => 'local_stale',
            'expires_at' => now()->subMinute(),
        ]);
        $fresh = $this->checkout($user, $packages['starter'], [
            'status' => 'processing',
            'provider_transaction_id' => 'local_fresh',
            'expires_at' => now()->addMinutes(30),
        ]);
        $created = $this->checkout($user, $packages['starter'], [
            'status' => 'created',
            'provider_transaction_id' => 'txn_created',
            'checkout_url' => 'https://sandbox.paddle.test/created',
            'expires_at' => now()->subMinute(),
        ]);
        $failed = $this->checkout($user, $packages['starter'], [
            'status' => 'failed',
            'provider_transaction_id' => 'local_failed',
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('paddle:cleanup-checkouts')
            ->expectsOutput('Expired 1 abandoned Paddle checkout(s).')
            ->assertExitCode(0);

        $this->assertSame('expired', $stale->fresh()->status);
        $this->assertSame('Checkout expired before completion.', $stale->fresh()->failure_reason);
        $this->assertSame('processing', $fresh->fresh()->status);
        $this->assertSame('created', $created->fresh()->status);
        $this->assertSame('failed', $failed->fresh()->status);
        $this->assertSame(4, SubscriptionCheckout::query()->count());
        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function checkout(User $user, SubscriptionPackage $package, array $overrides): SubscriptionCheckout
    {
        return SubscriptionCheckout::query()->create(array_merge([
            'user_id' => $user->getKey(),
            'subscription_package_id' => $package->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'local_placeholder',
            'idempotency_key' => 'cleanup-'.uniqid(),
            'status' => 'processing',
            'expires_at' => now()->subMinute(),
        ], $overrides));
    }
}
