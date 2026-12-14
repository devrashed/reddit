<?php

namespace Tests\Concerns;

use App\Models\BillingCustomer;
use App\Models\PaddleWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackagePrice;
use App\Models\User;
use App\Services\Payments\Paddle\PaddleFormat;
use App\Services\Payments\Paddle\PaddleWebhookProcessor;
use Illuminate\Support\Str;

/**
 * Paddle-shaped payloads. Field names follow the Paddle SDK notification entities
 * (Notifications\Entities\Transaction, Subscription, Adjustment).
 * Requires InteractsWithPaddle.
 */
trait BuildsPaddleWebhookFixtures
{
    protected SubscriptionPackage $starter;

    protected SubscriptionPackage $lifetime;

    protected SubscriptionPackagePrice $starterMapping;

    protected SubscriptionPackagePrice $lifetimeMapping;

    protected function setUpPaddleFixtures(): void
    {
        $this->configurePaddle();

        $packages = $this->createPaddlePackages();
        $this->starter = $packages['starter'];
        $this->lifetime = $packages['lifetime'];
        $this->starterMapping = $this->createPaddleMapping($this->starter);
        $this->lifetimeMapping = $this->createPaddleMapping($this->lifetime);
    }

    protected function newPayer(bool $verified = true): User
    {
        $user = $verified ? User::factory()->create() : User::factory()->unverified()->create();

        BillingCustomer::query()->create([
            'user_id' => $user->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_customer_id' => 'ctm_'.$user->getKey(),
        ]);

        return $user;
    }

    protected function newCheckout(User $user, ?SubscriptionPackage $package = null, string $status = 'created'): SubscriptionCheckout
    {
        $package ??= $this->starter;
        $mapping = $package->is($this->lifetime) ? $this->lifetimeMapping : $this->starterMapping;
        $key = (string) Str::uuid();

        return SubscriptionCheckout::query()->create([
            'user_id' => $user->getKey(),
            'subscription_package_id' => $package->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_'.Str::random(20),
            'idempotency_key' => $key,
            'provider_product_id' => $mapping->product_id,
            'provider_price_id' => $mapping->price_id,
            'amount' => $package->price,
            'currency' => 'USD',
            'status' => $status,
            'package_snapshot' => $package->toSnapshot(),
            'checkout_url' => 'https://checkout.example.test/'.$key,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    /**
     * Transaction data for a checkout. $overrides use dot paths (null is a real value).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function transactionData(SubscriptionCheckout $checkout, array $overrides = []): array
    {
        $snapshot = $checkout->package_snapshot;
        $monthly = $snapshot['billing_type'] === 'monthly';
        $minor = (string) PaddleFormat::expectedMinor($snapshot['price']);
        $customerId = BillingCustomer::query()->where('user_id', $checkout->user_id)->value('provider_customer_id');

        $data = [
            'id' => $checkout->provider_transaction_id,
            'status' => 'completed',
            'customer_id' => $customerId,
            'custom_data' => [
                'user_id' => (string) $checkout->user_id,
                'checkout_id' => (string) $checkout->getKey(),
                'checkout_reference' => $checkout->idempotency_key,
                'package_id' => (string) $checkout->subscription_package_id,
                'environment' => 'sandbox',
            ],
            'currency_code' => 'USD',
            'origin' => 'api',
            'subscription_id' => $monthly ? 'sub_'.$checkout->getKey() : null,
            'invoice_number' => '1000-'.$checkout->getKey(),
            'items' => [[
                'price_id' => $checkout->provider_price_id,
                'price' => ['id' => $checkout->provider_price_id],
                'quantity' => 1,
            ]],
            'details' => ['totals' => [
                'subtotal' => $minor, 'discount' => '0', 'tax' => '0', 'total' => $minor,
                'credit' => '0', 'balance' => '0', 'currency_code' => 'USD',
            ]],
            'payments' => [[
                'payment_attempt_id' => 'pay_'.$checkout->getKey(),
                'status' => 'captured',
                'amount' => $minor,
            ]],
            'billed_at' => now()->utc()->toIso8601String(),
        ];

        if ($monthly) {
            $data['billing_period'] = [
                'starts_at' => now()->utc()->toIso8601String(),
                'ends_at' => now()->utc()->addMonth()->toIso8601String(),
            ];
        }

        foreach ($overrides as $path => $value) {
            data_set($data, $path, $value);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function storeEvent(string $type, array $data, ?string $occurredAt = null, ?string $eventId = null): PaddleWebhookEvent
    {
        $occurredAt ??= now()->utc()->toIso8601String();
        $eventId ??= 'evt_'.Str::random(24);

        return PaddleWebhookEvent::query()->create([
            'provider_event_id' => $eventId,
            'event_type' => $type,
            'occurred_at' => PaddleFormat::time($occurredAt),
            'received_at' => now(),
            'status' => 'received',
            'attempts' => 0,
            'payload' => [
                'event_id' => $eventId,
                'event_type' => $type,
                'occurred_at' => $occurredAt,
                'notification_id' => 'ntf_'.Str::random(20),
                'data' => $data,
            ],
        ]);
    }

    protected function processEvent(PaddleWebhookEvent $event): ?string
    {
        return app(PaddleWebhookProcessor::class)->process($event);
    }

    /** Store + process a transaction.completed for the checkout. */
    protected function pay(SubscriptionCheckout $checkout, array $overrides = [], ?string $occurredAt = null): PaddleWebhookEvent
    {
        $event = $this->storeEvent('transaction.completed', $this->transactionData($checkout, $overrides), $occurredAt);
        $this->processEvent($event);

        return $event->refresh();
    }

    /** A verified user who has paid for Starter and been activated. */
    protected function activatedStarter(): Subscription
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);
        $this->pay($checkout);

        return Subscription::query()->where('user_id', $user->getKey())->sole();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function subscriptionData(Subscription $subscription, array $overrides = []): array
    {
        $customerId = BillingCustomer::query()->where('user_id', $subscription->user_id)->value('provider_customer_id');

        $data = [
            'id' => $subscription->provider_subscription_id,
            'status' => 'active',
            'customer_id' => $customerId,
            'address_id' => 'add_test',
            'currency_code' => 'USD',
            'next_billed_at' => now()->utc()->addMonth()->toIso8601String(),
            'collection_mode' => 'automatic',
            'billing_cycle' => ['interval' => 'month', 'frequency' => 1],
            'current_billing_period' => [
                'starts_at' => now()->utc()->toIso8601String(),
                'ends_at' => now()->utc()->addMonth()->toIso8601String(),
            ],
            'scheduled_change' => null,
            'items' => [['status' => 'active', 'quantity' => 1, 'recurring' => true, 'price' => ['id' => 'pri_sandbox_starter']]],
        ];

        foreach ($overrides as $path => $value) {
            data_set($data, $path, $value);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function adjustmentData(Subscription $subscription, string $transactionId, array $overrides = []): array
    {
        $customerId = BillingCustomer::query()->where('user_id', $subscription->user_id)->value('provider_customer_id');

        $data = [
            'id' => 'adj_'.Str::random(16),
            'action' => 'refund',
            'type' => 'full',
            'status' => 'approved',
            'transaction_id' => $transactionId,
            'subscription_id' => $subscription->provider_subscription_id,
            'customer_id' => $customerId,
            'reason' => 'Requested by customer',
            'currency_code' => 'USD',
            'items' => [],
            'totals' => ['subtotal' => '2900', 'tax' => '0', 'total' => '2900'],
        ];

        foreach ($overrides as $path => $value) {
            data_set($data, $path, $value);
        }

        return $data;
    }
}
