<?php

namespace Tests\Feature\Payments;

use App\Models\BillingCustomer;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackagePrice;
use App\Models\User;
use App\Services\Payments\Paddle\Exceptions\PaddleCheckoutException;
use App\Services\Payments\Paddle\Exceptions\PaddleConfigurationException;
use App\Services\Payments\Paddle\PaddleCatalogVerifier;
use App\Services\Payments\Paddle\PaddleCheckoutService;
use App\Services\Payments\Paddle\PaddleConfig;
use App\Services\Payments\Paddle\PaddlePaymentService;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Mockery;
use Paddle\SDK\Entities\Shared\Checkout;
use Paddle\SDK\Entities\Transaction;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddleCheckoutServiceTest extends TestCase
{
    use InteractsWithPaddle;
    use RefreshDatabase;

    private SubscriptionPackage $starter;

    private SubscriptionPackagePrice $mapping;

    private User $user;

    private BillingCustomer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configurePaddle();

        $packages = $this->createPaddlePackages();
        $this->starter = $packages['starter'];
        $this->mapping = $this->createPaddleMapping($this->starter);
        $this->user = User::factory()->create();
        $this->customer = BillingCustomer::query()->create([
            'user_id' => $this->user->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_customer_id' => 'ctm_sandbox_checkout',
        ]);
    }

    public function test_eligible_user_creates_a_local_checkout_and_paddle_transaction(): void
    {
        [$service, $payment, $catalog] = $this->serviceWithMocks();
        $catalog->shouldReceive('verify')->once();

        $result = $service->start($this->user, $this->starter);

        $this->assertSame('txn_sandbox_checkout', $result['transaction_id']);
        $this->assertSame('https://sandbox.paddle.test/checkout', $result['checkout_url']);

        $checkout = SubscriptionCheckout::query()->firstOrFail();

        $this->assertSame('created', $checkout->status);
        $this->assertSame('txn_sandbox_checkout', $checkout->provider_transaction_id);
        $this->assertSame('pri_sandbox_starter', $checkout->provider_price_id);
        $this->assertSame('pro_sandbox_starter', $checkout->provider_product_id);
        $this->assertSame('29.00', $checkout->amount);
        $this->assertSame('USD', $checkout->currency);
        $this->assertSame('https://sandbox.paddle.test/checkout', $checkout->checkout_url);
        $this->assertNotNull($checkout->idempotency_key);

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, $checkout->subscription()->count());

        $catalog->shouldHaveReceived('verify')->once();
        $payment->shouldHaveReceived('findOrCreateCustomer')->once();
        $payment->shouldHaveReceived('createTransaction')->once();
    }

    public function test_active_subscription_blocks_checkout(): void
    {
        Subscription::factory()->active()->create([
            'user_id' => $this->user->getKey(),
            'package_id' => $this->starter->getKey(),
        ]);

        [$service, $payment, $catalog] = $this->serviceWithMocks();

        $this->expectException(ValidationException::class);

        try {
            $service->start($this->user, $this->starter);
        } finally {
            $this->assertSame(0, SubscriptionCheckout::query()->count());
        }
    }

    public function test_existing_pending_checkout_is_reused_instead_of_creating_a_second_one(): void
    {
        $checkout = $this->existingCheckout();

        [$service, $payment, $catalog] = $this->serviceWithMocks();

        $result = $service->start($this->user, $this->starter);

        $this->assertSame($checkout->getKey(), $result['checkout']->getKey());
        $this->assertSame('txn_existing_checkout', $result['transaction_id']);
        $this->assertSame(1, SubscriptionCheckout::query()->count());
    }

    public function test_pending_checkout_for_another_package_blocks_checkout(): void
    {
        $lifetime = SubscriptionPackage::query()->where('slug', 'lifetime')->firstOrFail();
        $this->createPaddleMapping($lifetime);

        SubscriptionCheckout::query()->create([
            'user_id' => $this->user->getKey(),
            'subscription_package_id' => $lifetime->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_other_package',
            'idempotency_key' => 'checkout-other-package',
            'status' => 'created',
            'checkout_url' => 'https://sandbox.paddle.test/other',
            'expires_at' => now()->addMinutes(30),
        ]);

        [$service] = $this->serviceWithMocks();

        $this->expectException(ValidationException::class);

        $service->start($this->user, $this->starter);
    }

    public function test_processing_checkout_blocks_a_second_paddle_transaction(): void
    {
        $this->existingCheckout([
            'status' => 'processing',
            'provider_transaction_id' => 'local_processing',
            'checkout_url' => null,
        ]);

        [$service, $payment, $catalog] = $this->serviceWithMocks();

        $payment->shouldNotReceive('createTransaction');
        $catalog->shouldNotReceive('verify');

        $this->expectException(ValidationException::class);

        $service->start($this->user, $this->starter);
    }

    public function test_expired_checkout_is_closed_and_a_new_one_is_created(): void
    {
        $expired = $this->existingCheckout([
            'status' => 'processing',
            'provider_transaction_id' => 'local_expired',
            'checkout_url' => null,
            'expires_at' => now()->subMinute(),
        ]);

        [$service, , $catalog] = $this->serviceWithMocks();
        $catalog->shouldReceive('verify')->once();

        $service->start($this->user, $this->starter);

        $this->assertSame('expired', $expired->fresh()->status);
        $this->assertSame(2, SubscriptionCheckout::query()->count());
        $this->assertSame(1, SubscriptionCheckout::query()->where('status', 'created')->count());
    }

    public function test_catalog_verification_failure_marks_checkout_failed_and_creates_no_transaction(): void
    {
        [$service, $payment, $catalog] = $this->serviceWithMocks();

        $catalog->shouldReceive('verify')->once()->andThrow(
            new PaddleCheckoutException('The selected package could not be verified with Paddle.')
        );

        $this->expectException(PaddleCheckoutException::class);

        try {
            $service->start($this->user, $this->starter);
        } finally {
            $checkout = SubscriptionCheckout::query()->firstOrFail();
            $this->assertSame('failed', $checkout->status);
            $this->assertNotNull($checkout->failure_reason);
            $this->assertNull($checkout->subscription_id);
        }
    }

    public function test_paddle_transaction_failure_marks_checkout_failed(): void
    {
        [$service, $payment, $catalog] = $this->serviceWithMocks();

        $catalog->shouldReceive('verify')->once();
        $payment->shouldReceive('findOrCreateCustomer')->once()->andReturn($this->customer);
        $payment->shouldReceive('createTransaction')->once()->andThrow(
            new PaddleCheckoutException('Paddle did not return a checkout URL.')
        );

        $this->expectException(PaddleCheckoutException::class);

        try {
            $service->start($this->user, $this->starter);
        } finally {
            $this->assertSame('failed', SubscriptionCheckout::query()->firstOrFail()->status);
        }
    }

    public function test_live_environment_is_rejected_before_creating_a_checkout(): void
    {
        $this->configurePaddle(['environment' => 'live']);

        [$service, $payment, $catalog] = $this->serviceWithMocks();

        $this->expectException(PaddleConfigurationException::class);

        try {
            $service->start($this->user, $this->starter);
        } finally {
            $this->assertSame(0, SubscriptionCheckout::query()->count());
        }
    }

    public function test_unverified_user_can_start_a_checkout_but_gets_no_access(): void
    {
        $unverified = $this->user;
        $unverified->forceFill(['email_verified_at' => null])->save();

        [$service, $payment, $catalog] = $this->serviceWithMocks();
        $catalog->shouldReceive('verify')->once();

        $result = $service->start($unverified, $this->starter);

        $this->assertSame('txn_sandbox_checkout', $result['transaction_id']);
        $this->assertSame(0, Subscription::query()->count());
        $this->assertFalse(app(SubscriptionAccessService::class)->for($unverified)->hasAccess);
    }

    public function test_inactive_user_is_rejected_by_the_service(): void
    {
        $inactive = User::factory()->create(['is_active' => false]);

        [$service] = $this->serviceWithMocks();

        $this->expectException(ValidationException::class);

        $service->start($inactive, $this->starter);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function existingCheckout(array $overrides = []): SubscriptionCheckout
    {
        return SubscriptionCheckout::query()->create(array_merge([
            'user_id' => $this->user->getKey(),
            'subscription_package_id' => $this->starter->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_existing_checkout',
            'idempotency_key' => 'checkout-existing',
            'provider_product_id' => 'pro_sandbox_starter',
            'provider_price_id' => 'pri_sandbox_starter',
            'amount' => '29.00',
            'currency' => 'USD',
            'status' => 'created',
            'checkout_url' => 'https://sandbox.paddle.test/existing',
            'expires_at' => now()->addMinutes(30),
        ], $overrides));
    }

    /**
     * @return array{PaddleCheckoutService, Mockery\MockInterface&PaddlePaymentService, Mockery\MockInterface&PaddleCatalogVerifier}
     */
    private function serviceWithMocks(): array
    {
        $payment = Mockery::mock(PaddlePaymentService::class);
        $catalog = Mockery::mock(PaddleCatalogVerifier::class);

        $payment->shouldReceive('packagePrice')
            ->with($this->starter->slug, 'sandbox')
            ->andReturn($this->mapping)
            ->byDefault();

        $transaction = Mockery::mock(Transaction::class);
        $transaction->id = 'txn_sandbox_checkout';
        $transaction->checkout = new Checkout('https://sandbox.paddle.test/checkout');

        $payment->shouldReceive('findOrCreateCustomer')
            ->withArgs(fn (User $user): bool => $user->is($this->user))
            ->andReturn($this->customer)
            ->byDefault();

        $payment->shouldReceive('createTransaction')
            ->andReturn($transaction)
            ->byDefault();

        $service = new PaddleCheckoutService(
            app(PaddleConfig::class),
            $payment,
            $catalog,
            app(SubscriptionAccessService::class)
        );

        return [$service, $payment, $catalog];
    }
}
