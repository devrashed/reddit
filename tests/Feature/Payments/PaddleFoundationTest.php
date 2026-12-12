<?php

namespace Tests\Feature\Payments;

use App\Enums\SubscriptionBillingType;
use App\Enums\SubscriptionStatus;
use App\Models\BillingCustomer;
use App\Models\PaddleAdjustment;
use App\Models\PaddleWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackagePrice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Payments\Paddle\Exceptions\PaddleConfigurationException;
use App\Services\Payments\Paddle\PaddleClientFactory;
use App\Services\Payments\Paddle\PaddleConfig;
use App\Services\Payments\Paddle\PaddlePaymentService;
use Database\Seeders\PaddlePackagePriceSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Paddle\SDK\Client;
use Paddle\SDK\Environment;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaddleFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sandbox_is_the_default_environment(): void
    {
        $this->configurePaddle();

        $this->assertSame('sandbox', app(PaddleConfig::class)->environment());
        $this->assertSame('sandbox', app(PaddlePaymentService::class)->environment());
    }

    public function test_client_factory_builds_sandbox_and_live_clients_separately(): void
    {
        $this->configurePaddle();

        $sandbox = app(PaddleClientFactory::class)->make();

        $this->assertInstanceOf(Client::class, $sandbox);
        $this->assertSame(Environment::SANDBOX, $sandbox->options->environment);

        $live = app(PaddleClientFactory::class)->make('live');

        $this->assertInstanceOf(Client::class, $live);
        $this->assertSame(Environment::PRODUCTION, $live->options->environment);
    }

    public function test_environment_credentials_and_product_mappings_do_not_cross_over(): void
    {
        $this->configurePaddle();

        $config = app(PaddleConfig::class);

        $sandbox = $config->credentials('sandbox');
        $live = $config->credentials('live');

        $this->assertSame('sandbox-api-key', $sandbox['api_key']);
        $this->assertSame('live-api-key', $live['api_key']);
        $this->assertNotSame($sandbox['prices']['starter'], $live['prices']['starter']);
        $this->assertNotSame($sandbox['products']['starter'], $live['products']['starter']);
    }

    public function test_invalid_environment_fails_closed(): void
    {
        $this->configurePaddle(['environment' => 'staging']);

        $this->expectException(PaddleConfigurationException::class);

        app(PaddleConfig::class)->assertValid();
    }

    #[DataProvider('activeCredentials')]
    public function test_missing_active_credentials_fail_closed(string $credential): void
    {
        $this->configurePaddle(['environments.sandbox.'.$credential => '']);

        $this->expectException(PaddleConfigurationException::class);

        app(PaddleConfig::class)->assertValid();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function activeCredentials(): array
    {
        return [
            'api key' => ['api_key'],
            'client token' => ['client_token'],
            'webhook secret' => ['webhook_secret'],
        ];
    }

    public function test_missing_product_or_price_mapping_fails_closed(): void
    {
        $this->configurePaddle(['environments.sandbox.prices.lifetime' => '']);

        $this->expectException(PaddleConfigurationException::class);

        app(PaddleConfig::class)->assertValid();
    }

    public function test_invalid_paddle_identifier_prefix_fails_closed(): void
    {
        $this->configurePaddle(['environments.sandbox.prices.starter' => 'price_wrong']);

        $this->expectException(PaddleConfigurationException::class);

        app(PaddleConfig::class)->assertValid();
    }

    public function test_live_environment_does_not_fall_back_to_sandbox_credentials(): void
    {
        $this->configurePaddle([
            'environment' => 'live',
            'environments.live.api_key' => '',
        ]);

        $this->expectException(PaddleConfigurationException::class);

        app(PaddleClientFactory::class)->make();
    }

    public function test_inactive_environment_is_not_required_while_sandbox_is_active(): void
    {
        $this->configurePaddle([
            'environments.live.api_key' => '',
            'environments.live.client_token' => '',
            'environments.live.webhook_secret' => '',
        ]);

        app(PaddleConfig::class)->assertValid();
        $this->addToAssertionCount(1);

        $this->expectException(PaddleConfigurationException::class);
        app(PaddleConfig::class)->assertValid('live');
    }

    public function test_price_mapping_seeder_creates_environment_aware_rows(): void
    {
        $this->configurePaddle();
        $this->createPackages();

        $this->seed(PaddlePackagePriceSeeder::class);

        $this->assertDatabaseCount('subscription_package_prices', 4);

        $sandboxStarter = SubscriptionPackagePrice::query()
            ->where('environment', 'sandbox')
            ->where('subscription_package_id', SubscriptionPackage::query()->where('slug', 'starter')->value('id'))
            ->firstOrFail();
        $liveStarter = SubscriptionPackagePrice::query()
            ->where('environment', 'live')
            ->where('subscription_package_id', SubscriptionPackage::query()->where('slug', 'starter')->value('id'))
            ->firstOrFail();

        $this->assertSame('pri_sandbox_starter', $sandboxStarter->price_id);
        $this->assertSame('pri_live_starter', $liveStarter->price_id);
        $this->assertNotSame($sandboxStarter->product_id, $liveStarter->product_id);
    }

    public function test_payment_service_resolves_package_price_for_the_active_environment(): void
    {
        $this->configurePaddle();
        $this->createPackages();
        $this->seed(PaddlePackagePriceSeeder::class);

        $sandbox = app(PaddlePaymentService::class)->packagePrice('starter');
        $this->assertSame('pri_sandbox_starter', $sandbox->price_id);
        $this->assertSame('paddle', $sandbox->provider);
        $this->assertSame('sandbox', $sandbox->environment);

        $this->configurePaddle(['environment' => 'live']);

        $live = app(PaddlePaymentService::class)->packagePrice('starter');
        $this->assertSame('pri_live_starter', $live->price_id);
        $this->assertSame('live', $live->environment);
    }

    public function test_missing_package_price_mapping_fails_closed(): void
    {
        $this->configurePaddle();
        $this->createPackages();

        $this->expectException(PaddleConfigurationException::class);

        app(PaddlePaymentService::class)->packagePrice('starter');
    }

    public function test_ambiguous_active_package_price_mapping_fails_closed(): void
    {
        $this->configurePaddle();
        $package = SubscriptionPackage::factory()->create(['slug' => 'starter']);

        foreach (['pri_sandbox_first', 'pri_sandbox_second'] as $priceId) {
            SubscriptionPackagePrice::query()->create([
                'subscription_package_id' => $package->getKey(),
                'provider' => 'paddle',
                'environment' => 'sandbox',
                'product_id' => 'pro_sandbox_starter',
                'price_id' => $priceId,
                'billing_type' => SubscriptionBillingType::Monthly,
                'currency' => 'USD',
                'is_active' => true,
            ]);
        }

        $this->expectException(PaddleConfigurationException::class);

        app(PaddlePaymentService::class)->packagePrice('starter');
    }

    public function test_billing_customer_relationships_and_uniqueness(): void
    {
        $user = User::factory()->create();

        $customer = BillingCustomer::query()->create([
            'user_id' => $user->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_customer_id' => 'ctm_sandbox_customer',
        ]);

        $this->assertTrue($customer->user->is($user));
        $this->assertTrue($user->billingCustomers->contains($customer));

        $this->expectException(QueryException::class);

        BillingCustomer::query()->create([
            'user_id' => User::factory()->create()->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_customer_id' => 'ctm_sandbox_customer',
        ]);
    }

    public function test_package_price_relationships_and_uniqueness(): void
    {
        $package = SubscriptionPackage::factory()->create();

        $price = SubscriptionPackagePrice::query()->create([
            'subscription_package_id' => $package->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'product_id' => 'pro_sandbox_starter',
            'price_id' => 'pri_sandbox_starter',
            'billing_type' => SubscriptionBillingType::Monthly,
            'currency' => 'USD',
            'is_active' => true,
        ]);

        $this->assertTrue($price->package->is($package));
        $this->assertTrue($package->prices->contains($price));
        $this->assertTrue($price->is_active);
        $this->assertSame(SubscriptionBillingType::Monthly, $price->billing_type);
        $this->assertCount(1, SubscriptionPackagePrice::query()->active()->forEnvironment('sandbox')->get());

        $this->expectException(QueryException::class);

        SubscriptionPackagePrice::query()->create([
            'subscription_package_id' => SubscriptionPackage::factory()->create()->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'product_id' => 'pro_other',
            'price_id' => 'pri_sandbox_starter',
            'billing_type' => SubscriptionBillingType::Monthly,
            'currency' => 'USD',
            'is_active' => true,
        ]);
    }

    public function test_subscription_provider_fields_default_to_manual_and_cast_safely(): void
    {
        $subscription = Subscription::factory()->create();

        $subscription = $subscription->fresh();

        $this->assertSame('manual', $subscription->payment_provider);
        $this->assertNull($subscription->provider_subscription_id);
        $this->assertFalse($subscription->cancel_at_period_end);

        $subscription->forceFill([
            'payment_provider' => 'paddle',
            'provider_environment' => 'sandbox',
            'provider_subscription_id' => 'sub_sandbox_123',
            'provider_status' => 'active',
            'current_period_start' => now()->subDay(),
            'current_period_end' => now()->addDays(29),
            'next_billed_at' => now()->addDays(29),
            'cancel_at_period_end' => true,
            'scheduled_change_at' => now()->addDays(5),
        ])->save();

        $subscription->refresh();

        $this->assertSame('paddle', $subscription->payment_provider);
        $this->assertSame('sandbox', $subscription->provider_environment);
        $this->assertSame('active', $subscription->provider_status);
        $this->assertTrue($subscription->cancel_at_period_end);
        $this->assertNotNull($subscription->current_period_end);
        $this->assertNotNull($subscription->scheduled_change_at);
    }

    public function test_subscription_checkout_relationships_and_uniqueness(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create();
        $subscription = Subscription::factory()->create([
            'user_id' => $user->getKey(),
            'package_id' => $package->getKey(),
        ]);

        $checkout = SubscriptionCheckout::query()->create([
            'user_id' => $user->getKey(),
            'subscription_package_id' => $package->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_sandbox_checkout',
            'status' => 'pending',
            'package_snapshot' => $package->toSnapshot(),
            'expires_at' => now()->addMinutes(30),
            'subscription_id' => $subscription->getKey(),
        ]);

        $this->assertTrue($checkout->user->is($user));
        $this->assertTrue($checkout->package->is($package));
        $this->assertTrue($checkout->subscription->is($subscription));
        $this->assertTrue($subscription->checkouts->contains($checkout));
        $this->assertSame($package->name, $checkout->package_snapshot['package_name']);

        $this->expectException(QueryException::class);

        SubscriptionCheckout::query()->create([
            'user_id' => User::factory()->create()->getKey(),
            'subscription_package_id' => SubscriptionPackage::factory()->create()->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_sandbox_checkout',
            'status' => 'pending',
        ]);
    }

    public function test_subscription_payment_relationships_amounts_and_uniqueness(): void
    {
        $subscription = Subscription::factory()->create();

        $payment = SubscriptionPayment::query()->create([
            'subscription_id' => $subscription->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_sandbox_payment',
            'provider_subscription_id' => 'sub_sandbox_payment',
            'kind' => 'initial',
            'status' => 'completed',
            'subtotal' => '29.00',
            'tax' => '2.32',
            'discount' => '0.00',
            'total' => '31.32',
            'currency' => 'USD',
            'paid_at' => now(),
        ]);

        $this->assertTrue($payment->subscription->is($subscription));
        $this->assertTrue($subscription->payments->contains($payment));
        $this->assertSame('29.00', $payment->subtotal);
        $this->assertSame('31.32', $payment->total);
        $this->assertSame('USD', $payment->currency);

        $adjustment = PaddleAdjustment::query()->create([
            'subscription_payment_id' => $payment->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_adjustment_id' => 'adj_sandbox_payment',
            'kind' => 'refund',
            'status' => 'approved',
            'total' => '31.32',
            'currency' => 'USD',
            'occurred_at' => now(),
        ]);

        $this->assertTrue($adjustment->payment->is($payment));
        $this->assertTrue($payment->adjustments->contains($adjustment));

        $this->expectException(QueryException::class);

        SubscriptionPayment::query()->create([
            'subscription_id' => Subscription::factory()->create()->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_sandbox_payment',
            'kind' => 'initial',
            'status' => 'completed',
            'total' => '29.00',
            'currency' => 'USD',
        ]);
    }

    public function test_webhook_event_payload_is_cast_and_event_id_is_unique(): void
    {
        $event = PaddleWebhookEvent::query()->create([
            'provider_event_id' => 'evt_sandbox_123',
            'event_type' => 'transaction.completed',
            'occurred_at' => now(),
            'status' => 'received',
            'payload' => ['event_id' => 'evt_sandbox_123', 'data' => ['id' => 'txn_123']],
        ]);

        $this->assertSame('evt_sandbox_123', $event->provider_event_id);
        $this->assertIsArray($event->payload);
        $this->assertSame('txn_123', $event->payload['data']['id']);

        $this->expectException(QueryException::class);

        PaddleWebhookEvent::query()->create([
            'provider_event_id' => 'evt_sandbox_123',
            'event_type' => 'transaction.completed',
            'status' => 'received',
        ]);
    }

    public function test_payment_history_prevents_subscription_deletion(): void
    {
        $subscription = Subscription::factory()->create();

        SubscriptionPayment::query()->create([
            'subscription_id' => $subscription->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_retention',
            'kind' => 'initial',
            'status' => 'completed',
            'total' => '29.00',
            'currency' => 'USD',
        ]);

        $this->expectException(QueryException::class);

        $subscription->delete();
    }

    public function test_existing_manual_subscription_records_remain_compatible(): void
    {
        $package = SubscriptionPackage::factory()->create([
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
        ]);

        $subscription = Subscription::factory()->active()->create([
            'package_id' => $package->getKey(),
        ]);

        $this->assertSame('manual', $subscription->fresh()->payment_provider);
        $this->assertNull($subscription->provider_subscription_id);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertNotNull($subscription->expires_at);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function configurePaddle(array $overrides = []): void
    {
        $config = [
            'environment' => 'sandbox',
            'webhook_tolerance_seconds' => 5,
            'environments' => [
                'sandbox' => [
                    'api_key' => 'sandbox-api-key',
                    'client_token' => 'sandbox-client-token',
                    'webhook_secret' => 'sandbox-webhook-secret',
                    'products' => [
                        'starter' => 'pro_sandbox_starter',
                        'lifetime' => 'pro_sandbox_lifetime',
                    ],
                    'prices' => [
                        'starter' => 'pri_sandbox_starter',
                        'lifetime' => 'pri_sandbox_lifetime',
                    ],
                ],
                'live' => [
                    'api_key' => 'live-api-key',
                    'client_token' => 'live-client-token',
                    'webhook_secret' => 'live-webhook-secret',
                    'products' => [
                        'starter' => 'pro_live_starter',
                        'lifetime' => 'pro_live_lifetime',
                    ],
                    'prices' => [
                        'starter' => 'pri_live_starter',
                        'lifetime' => 'pri_live_lifetime',
                    ],
                ],
            ],
        ];

        foreach ($overrides as $key => $value) {
            data_set($config, $key, $value);
        }

        config(['paddle' => $config]);
    }

    private function createPackages(): void
    {
        SubscriptionPackage::factory()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price' => 29,
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
        ]);

        SubscriptionPackage::factory()->lifetime()->create([
            'name' => 'Lifetime',
            'slug' => 'lifetime',
            'price' => 99,
        ]);
    }
}
