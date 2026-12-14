<?php

namespace Tests\Feature\Payments;

use App\Models\BillingCustomer;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackagePrice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Payments\Paddle\PaddleCatalogVerifier;
use App\Services\Payments\Paddle\PaddlePaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Paddle\SDK\Entities\Shared\Checkout;
use Paddle\SDK\Entities\Transaction;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddleCheckoutHttpTest extends TestCase
{
    use InteractsWithPaddle;
    use RefreshDatabase;

    private SubscriptionPackage $starter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configurePaddle();

        $packages = $this->createPaddlePackages();
        $this->starter = $packages['starter'];
        $this->createPaddleMapping($packages['starter']);
        $this->createPaddleMapping($packages['lifetime']);
    }

    public function test_guest_cannot_initiate_checkout(): void
    {
        $this->post(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertRedirect(route('login'));

        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    public function test_unverified_member_can_initiate_checkout_but_gets_no_access(): void
    {
        $user = User::factory()->unverified()->create();
        $this->bindPaddleMocks($user);

        $this->actingAs($user)
            ->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertOk()
            ->assertJson(['transaction_id' => 'txn_sandbox_checkout']);

        $this->assertSame(1, SubscriptionCheckout::query()->count());
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_inactive_member_cannot_initiate_checkout(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)
            ->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertStatus(403);

        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    public function test_eligible_member_can_initiate_checkout_and_receives_server_transaction_id(): void
    {
        $user = User::factory()->create();
        $this->bindPaddleMocks($user);

        $this->actingAs($user)
            ->postJson(route('checkout.store'), [
                'package_id' => $this->starter->getKey(),
                'amount' => '1.00',
                'price_id' => 'pri_client_supplied',
                'transaction_id' => 'txn_client_supplied',
            ])
            ->assertOk()
            ->assertJson([
                'transaction_id' => 'txn_sandbox_checkout',
                'checkout_url' => 'https://sandbox.paddle.test/checkout',
            ]);

        $checkout = SubscriptionCheckout::query()->firstOrFail();

        $this->assertSame($this->starter->getKey(), $checkout->subscription_package_id);
        $this->assertSame('pri_sandbox_starter', $checkout->provider_price_id);
        $this->assertSame('29.00', $checkout->amount);
        $this->assertSame('txn_sandbox_checkout', $checkout->provider_transaction_id);
        $this->assertSame('created', $checkout->status);
        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
    }

    public function test_active_subscription_is_rejected_with_a_safe_message(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->active()->create([
            'user_id' => $user->getKey(),
            'package_id' => $this->starter->getKey(),
        ]);

        $this->actingAs($user)
            ->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    public function test_active_lifetime_subscription_blocks_another_lifetime_checkout(): void
    {
        $user = User::factory()->create();
        $lifetime = SubscriptionPackage::query()->where('slug', 'lifetime')->firstOrFail();

        Subscription::factory()->active()->create([
            'user_id' => $user->getKey(),
            'package_id' => $lifetime->getKey(),
        ]);

        $this->actingAs($user)
            ->postJson(route('checkout.store'), ['package_id' => $lifetime->getKey()])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    public function test_duplicate_checkout_returns_the_existing_transaction(): void
    {
        $user = User::factory()->create();
        $this->bindPaddleMocks($user);

        $first = $this->actingAs($user)->postJson(route('checkout.store'), [
            'package_id' => $this->starter->getKey(),
        ])->assertOk();

        $second = $this->actingAs($user)->postJson(route('checkout.store'), [
            'package_id' => $this->starter->getKey(),
        ])->assertOk();

        $this->assertSame($first->json('transaction_id'), $second->json('transaction_id'));
        $this->assertSame(1, SubscriptionCheckout::query()->count());
    }

    public function test_live_environment_is_rejected_by_the_checkout_endpoint(): void
    {
        $this->configurePaddle(['environment' => 'live']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    public function test_account_page_renders_paddle_checkout_when_configured_and_eligible(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('Continue with Paddle')
            ->assertSee('data-paddle-checkout', false)
            ->assertSee('data-client-token', false)
            ->assertSee('paddle-checkout.js', false)
            ->assertSee('Request manual activation instead');
    }

    public function test_checkout_javascript_uses_the_server_transaction_and_only_shows_ui_feedback(): void
    {
        $script = file_get_contents(public_path('js/paddle-checkout.js'));

        $this->assertStringContainsString("Paddle.Environment.set('sandbox')", $script);
        $this->assertStringContainsString('transactionId: payload.transaction_id', $script);
        $this->assertStringContainsString('checkout.completed', $script);
        $this->assertStringContainsString('checkout.closed', $script);
        $this->assertStringNotContainsString('activate', strtolower($script));
    }

    public function test_authenticated_eligible_user_can_start_checkout_from_the_pricing_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Continue with Paddle')
            ->assertSee('href="'.route('checkout.continue', ['plan' => 'starter']).'"', false);
    }

    public function test_result_page_never_activates_access_or_records_a_payment(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('checkout.result', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('waiting for Paddle to confirm the payment')
            ->assertDontSee('Payment successful');

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    private function bindPaddleMocks(User $user): void
    {
        $payment = Mockery::mock(PaddlePaymentService::class);
        $catalog = Mockery::mock(PaddleCatalogVerifier::class);
        $mapping = SubscriptionPackagePrice::query()
            ->where('subscription_package_id', $this->starter->getKey())
            ->where('environment', 'sandbox')
            ->firstOrFail();
        $customer = BillingCustomer::query()->create([
            'user_id' => $user->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_customer_id' => 'ctm_sandbox_http',
        ]);

        $payment->shouldReceive('packagePrice')
            ->with($this->starter->slug, 'sandbox')
            ->andReturn($mapping);
        $payment->shouldReceive('findOrCreateCustomer')
            ->once()
            ->andReturn($customer);

        $transaction = Mockery::mock(Transaction::class);
        $transaction->id = 'txn_sandbox_checkout';
        $transaction->checkout = new Checkout('https://sandbox.paddle.test/checkout');

        $payment->shouldReceive('createTransaction')->once()->andReturn($transaction);
        $catalog->shouldReceive('verify')->once()->andReturnNull();

        $this->app->instance(PaddlePaymentService::class, $payment);
        $this->app->instance(PaddleCatalogVerifier::class, $catalog);
    }
}
