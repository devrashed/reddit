<?php

namespace Tests\Feature\Payments;

use App\Enums\SubscriptionStatus;
use App\Models\PaddleWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Payments\Paddle\PaddleWebhookProcessor;
use App\Services\Subscriptions\PaddleActivationResult;
use App\Services\Subscriptions\PaddleActivationService;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsPaddleWebhookFixtures;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddlePaymentProcessingTest extends TestCase
{
    use BuildsPaddleWebhookFixtures;
    use InteractsWithPaddle;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPaddleFixtures();
    }

    private function hasAccess(User $user): bool
    {
        return app(SubscriptionAccessService::class)->for($user->fresh())->hasAccess;
    }

    public function test_verified_payer_is_activated_immediately_and_atomically(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);

        $event = $this->pay($checkout);

        $this->assertSame('processed', $event->status);
        $this->assertNotNull($event->processed_at);
        $this->assertSame(1, $event->attempts);
        $this->assertNull($event->next_attempt_at);
        $this->assertNull($event->last_error);

        $subscription = Subscription::query()->sole();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame('paddle', $subscription->payment_provider);
        $this->assertSame('sandbox', $subscription->provider_environment);
        $this->assertSame('sub_'.$checkout->getKey(), $subscription->provider_subscription_id);
        $this->assertSame('pri_sandbox_starter', $subscription->provider_price_id);
        $this->assertSame('active', $subscription->provider_status);
        $this->assertNull($subscription->activated_by);
        $this->assertSame('Starter', $subscription->historicalPackageName());
        $this->assertTrue($subscription->current_period_end->isFuture());
        $this->assertTrue($subscription->expires_at->greaterThan($subscription->current_period_end), 'grace past the provider period');

        $payment = SubscriptionPayment::query()->sole();
        $this->assertSame($subscription->getKey(), $payment->subscription_id);
        $this->assertSame('initial', $payment->kind);
        $this->assertSame('completed', $payment->status);
        $this->assertSame('29.00', $payment->total);
        $this->assertSame('USD', $payment->currency);
        $this->assertSame($checkout->provider_transaction_id, $payment->provider_transaction_id);

        $checkout->refresh();
        $this->assertSame('completed', $checkout->status);
        $this->assertSame($subscription->getKey(), $checkout->subscription_id);
        $this->assertTrue($this->hasAccess($user));
    }

    public function test_lifetime_purchase_is_one_time_and_never_needs_subscription_events(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user, $this->lifetime);

        $this->pay($checkout);

        $subscription = Subscription::query()->sole();
        $this->assertNull($subscription->expires_at);
        $this->assertNull($subscription->provider_subscription_id);
        $this->assertNull($subscription->provider_status);
        $this->assertSame('99.00', SubscriptionPayment::query()->sole()->total);
        $this->assertTrue($this->hasAccess($user));
    }

    public function test_unverified_payer_keeps_a_paid_checkout_and_gets_no_subscription_payment_or_access(): void
    {
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);

        $event = $this->pay($checkout);

        $this->assertSame('processed', $event->status);
        $checkout->refresh();
        $this->assertSame('paid', $checkout->status);
        $this->assertNull($checkout->subscription_id);
        $this->assertNotNull($checkout->completed_at);
        $this->assertSame('sub_'.$checkout->getKey(), $checkout->payment_details['subscription_id']);
        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
        $this->assertFalse($this->hasAccess($user));
    }

    public function test_verifying_the_email_later_activates_the_same_paid_checkout(): void
    {
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);
        $this->pay($checkout);

        $this->assertSame(0, Subscription::query()->count());

        $user->markEmailAsVerified();
        event(new Verified($user));

        $checkout->refresh();
        $this->assertSame('completed', $checkout->status);
        $subscription = Subscription::query()->sole();
        $this->assertSame($subscription->getKey(), $checkout->subscription_id);
        $this->assertSame(1, SubscriptionPayment::query()->count());
        $this->assertTrue($this->hasAccess($user));

        // A second Verified event (or any repeat call) changes nothing.
        event(new Verified($user));
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
    }

    public function test_verified_event_without_a_paid_checkout_does_nothing_and_never_activates_unpaid_ones(): void
    {
        $user = $this->newPayer(verified: false);
        $unpaid = $this->newCheckout($user);

        $user->markEmailAsVerified();
        event(new Verified($user));

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame('created', $unpaid->fresh()->status);
        $this->assertFalse($this->hasAccess($user));
    }

    public function test_activation_ignores_the_email_verification_config_flag(): void
    {
        config(['auth.email_verification' => false]);

        $user = $this->newPayer(verified: false);
        $this->pay($this->newCheckout($user));

        $this->assertSame(0, Subscription::query()->count());
        $this->assertFalse($this->hasAccess($user));
    }

    public function test_the_activation_service_is_idempotent_and_reports_why_it_waits(): void
    {
        $service = app(PaddleActivationService::class);
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);

        $this->assertSame(PaddleActivationResult::NotPaid, $service->activateIfReady($checkout));

        $this->pay($checkout);
        $this->assertSame(PaddleActivationResult::AwaitingEmail, $service->activateIfReady($checkout));

        $user->markEmailAsVerified();
        $this->assertSame(PaddleActivationResult::Activated, $service->activateIfReady($checkout));
        $this->assertSame(PaddleActivationResult::AlreadyCompleted, $service->activateIfReady($checkout));
        $this->assertSame(PaddleActivationResult::AlreadyCompleted, $service->activateIfReady($checkout->fresh()));

        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
    }

    public function test_inactive_users_are_not_activated(): void
    {
        $user = $this->newPayer();
        $user->forceFill(['is_active' => false])->save();
        $checkout = $this->newCheckout($user);

        $event = $this->pay($checkout);

        $this->assertSame('needs_review', $event->status);
        $this->assertSame('user_inactive', $event->last_error);
        $this->assertSame('paid', $checkout->fresh()->status, 'the verified payment is kept');
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_duplicate_events_and_redelivery_never_double_activate(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);
        $first = $this->pay($checkout);

        // Same event processed again: not claimable.
        $this->assertNull($this->processEvent($first));

        // Paddle resends the same transaction under a new event id.
        $second = $this->pay($checkout);
        $this->assertSame('processed', $second->status);

        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
    }

    public function test_a_late_payment_on_an_expired_checkout_is_still_honoured(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user, status: 'expired');

        $this->pay($checkout);

        $this->assertSame('completed', $checkout->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
    }

    public function test_a_payment_for_a_user_with_an_active_subscription_is_held_for_review_not_duplicated(): void
    {
        $user = $this->newPayer();
        Subscription::factory()->create(['user_id' => $user->getKey(), 'status' => SubscriptionStatus::Active]);
        $checkout = $this->newCheckout($user);

        $event = $this->pay($checkout);

        $this->assertSame('needs_review', $event->status);
        $this->assertSame('conflicting_subscription', $event->last_error);
        $this->assertSame('needs_review', $checkout->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
    }

    public function test_a_pending_manual_request_also_blocks_automatic_activation(): void
    {
        $user = $this->newPayer();
        Subscription::factory()->create(['user_id' => $user->getKey(), 'status' => SubscriptionStatus::Pending]);

        $event = $this->pay($this->newCheckout($user));

        $this->assertSame('needs_review', $event->status);
        $this->assertSame(1, Subscription::query()->count());
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function inconsistentPayments(): array
    {
        return [
            'other user in custom_data' => [['custom_data.user_id' => '999999'], 'checkout_reference_mismatch'],
            'other checkout in custom_data' => [['custom_data.checkout_id' => '999999'], 'checkout_reference_mismatch'],
            'wrong checkout reference' => [['custom_data.checkout_reference' => 'tampered'], 'checkout_reference_mismatch'],
            'no custom_data' => [['custom_data' => null], 'environment_mismatch'],
            'wrong custom environment' => [['custom_data.environment' => 'live'], 'environment_mismatch'],
            'different paddle customer' => [['customer_id' => 'ctm_someone_else'], 'customer_mismatch'],
            'wrong price' => [['items' => [['price_id' => 'pri_other', 'price' => ['id' => 'pri_other'], 'quantity' => 1]]], 'price_mismatch'],
            'two items' => [['items' => [['price_id' => 'pri_sandbox_starter', 'quantity' => 1], ['price_id' => 'pri_sandbox_lifetime', 'quantity' => 1]]], 'price_mismatch'],
            'quantity two' => [['items.0.quantity' => 2], 'price_mismatch'],
            'wrong currency' => [['currency_code' => 'EUR'], 'currency_mismatch'],
            'wrong totals currency' => [['details.totals.currency_code' => 'EUR'], 'currency_mismatch'],
            'underpaid' => [['details.totals.total' => '2800', 'details.totals.subtotal' => '2800'], 'amount_mismatch'],
            'overcharged' => [['details.totals.total' => '3900', 'details.totals.subtotal' => '3900'], 'amount_mismatch'],
            'discounted' => [['details.totals.discount' => '500', 'details.totals.total' => '2400'], 'amount_mismatch'],
            'unreadable total' => [['details.totals.total' => 'abc'], 'amount_unreadable'],
            'not completed' => [['status' => 'billed'], 'transaction_not_completed'],
            'no captured payment' => [['payments.0.status' => 'error'], 'transaction_not_completed'],
            'no payment attempts' => [['payments' => []], 'transaction_not_completed'],
            'monthly without a paddle subscription' => [['subscription_id' => null], 'subscription_mismatch'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('inconsistentPayments')]
    public function test_inconsistent_payments_are_held_for_review_and_never_activate(array $overrides, string $reason): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);

        $event = $this->pay($checkout, $overrides);

        $this->assertSame('needs_review', $event->status);
        $this->assertSame($reason, $event->last_error);
        $this->assertNull($event->next_attempt_at, 'review is not retried');
        $this->assertNotNull($event->payload, 'the event is preserved for investigation');

        $checkout->refresh();
        $this->assertContains($checkout->status, ['needs_review', 'created'], 'never paid or completed');
        $this->assertNotSame('paid', $checkout->status);
        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
        $this->assertFalse($this->hasAccess($user));
    }

    public function test_a_lifetime_payment_must_not_carry_a_paddle_subscription(): void
    {
        $checkout = $this->newCheckout($this->newPayer(), $this->lifetime);

        $event = $this->pay($checkout, ['subscription_id' => 'sub_unexpected']);

        $this->assertSame('subscription_mismatch', $event->last_error);
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_the_expected_amount_comes_from_the_server_snapshot_not_the_current_package_price(): void
    {
        $checkout = $this->newCheckout($this->newPayer());
        $this->starter->forceFill(['price' => 5])->save();

        $this->pay($checkout);

        $this->assertSame('29.00', SubscriptionPayment::query()->sole()->total);
    }

    public function test_tax_exclusive_totals_are_accepted_when_the_price_itself_matches(): void
    {
        $user = $this->newPayer();

        $this->pay($this->newCheckout($user), [
            'details.totals.subtotal' => '2900',
            'details.totals.tax' => '261',
            'details.totals.total' => '3161',
        ]);

        $payment = SubscriptionPayment::query()->sole();
        $this->assertSame('29.00', $payment->subtotal);
        $this->assertSame('2.61', $payment->tax);
        $this->assertSame('31.61', $payment->total);
    }

    public function test_a_payment_without_a_matching_checkout_is_held_for_review_and_touches_nobody(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);
        $data = $this->transactionData($checkout, ['id' => 'txn_unknown_to_us']);

        $event = $this->storeEvent('transaction.completed', $data);
        $this->processEvent($event);

        $event->refresh();
        $this->assertSame('needs_review', $event->status);
        $this->assertSame('no_matching_checkout', $event->last_error);
        $this->assertSame('created', $checkout->fresh()->status);
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_a_checkout_already_in_review_is_not_paid_by_a_later_event(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user, status: 'needs_review');

        $event = $this->pay($checkout);

        $this->assertSame('needs_review', $event->status);
        $this->assertSame('checkout_already_in_review', $event->last_error);
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_unknown_and_unrelated_event_types_are_ignored(): void
    {
        $checkout = $this->newCheckout($this->newPayer());

        foreach (['transaction.created', 'transaction.paid', 'customer.updated', 'brand_new.event'] as $type) {
            $event = $this->storeEvent($type, $this->transactionData($checkout));
            $this->assertSame('ignored', $this->processEvent($event));
            $this->assertNotNull($event->fresh()->processed_at);
        }

        $this->assertSame('created', $checkout->fresh()->status);
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_a_transient_failure_rolls_back_activation_and_is_retried_with_backoff(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);
        $failures = 0;

        SubscriptionPayment::creating(function () use (&$failures): void {
            $failures++;

            throw new \RuntimeException('SQLSTATE[HY000] secret detail');
        });

        $event = $this->pay($checkout);

        $this->assertSame(1, $failures);
        $this->assertSame('received', $event->status);
        $this->assertSame(1, $event->attempts);
        $this->assertNotNull($event->next_attempt_at);
        $this->assertTrue($event->next_attempt_at->isFuture());
        $this->assertSame(\RuntimeException::class, $event->last_error, 'class name only, no message');
        $this->assertNull($event->processed_at);

        // The whole activation rolled back; the verified payment itself is kept.
        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertNull($checkout->fresh()->subscription_id);

        // Not due yet.
        $this->assertNull($this->processEvent($event));
        $this->assertSame(0, app(PaddleWebhookProcessor::class)->processDue());

        SubscriptionPayment::flushEventListeners();
        $this->travel(2)->minutes();

        $this->assertSame(1, app(PaddleWebhookProcessor::class)->processDue());

        $event->refresh();
        $this->assertSame('processed', $event->status);
        $this->assertSame(2, $event->attempts);
        $this->assertNull($event->last_error);
        $this->assertNull($event->next_attempt_at);
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
        $this->assertSame('completed', $checkout->fresh()->status);
    }

    public function test_repeated_failures_end_as_failed_and_are_preserved(): void
    {
        $checkout = $this->newCheckout($this->newPayer());

        SubscriptionPayment::creating(function (): void {
            throw new \RuntimeException('down');
        });

        $event = $this->storeEvent('transaction.completed', $this->transactionData($checkout));
        $event->forceFill(['attempts' => PaddleWebhookProcessor::MAX_ATTEMPTS - 1])->save();

        $this->processEvent($event);

        $event->refresh();
        $this->assertSame('failed', $event->status);
        $this->assertSame(PaddleWebhookProcessor::MAX_ATTEMPTS, $event->attempts);
        $this->assertNull($event->next_attempt_at);
        $this->assertNotNull($event->payload);
        $this->assertSame(1, PaddleWebhookEvent::query()->count());
    }

    public function test_a_crashed_claim_is_recovered_but_a_fresh_one_is_left_alone(): void
    {
        $checkout = $this->newCheckout($this->newPayer());
        $event = $this->storeEvent('transaction.completed', $this->transactionData($checkout));

        $event->forceFill(['status' => 'processing'])->save();
        $this->assertNull($this->processEvent($event), 'another worker is on it');

        $this->travel(11)->minutes();
        $this->assertSame('processed', $this->processEvent($event));
        $this->assertSame(1, Subscription::query()->count());
    }

    public function test_a_second_worker_cannot_process_an_event_that_is_already_being_processed(): void
    {
        $checkout = $this->newCheckout($this->newPayer());
        $event = $this->storeEvent('transaction.completed', $this->transactionData($checkout));
        $nested = 'not run';

        // While the first worker is in the middle of activating, a second one tries the same event.
        Subscription::creating(function () use ($event, &$nested): void {
            $nested = $this->processEvent(PaddleWebhookEvent::query()->findOrFail($event->getKey()));
        });

        $this->assertSame('processed', $this->processEvent($event));

        $this->assertNull($nested, 'the concurrent claim is refused');
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
        $this->assertSame(1, $event->fresh()->attempts);
    }

    public function test_processed_events_are_never_processed_again(): void
    {
        $checkout = $this->newCheckout($this->newPayer());
        $event = $this->pay($checkout);

        $this->assertSame(0, app(PaddleWebhookProcessor::class)->processDue());
        $this->assertNull($this->processEvent($event));
        $this->assertSame(1, $event->fresh()->attempts);
    }

    public function test_one_checkout_can_activate_only_one_subscription_at_the_database_level(): void
    {
        $user = $this->newPayer();
        $a = Subscription::factory()->create(['user_id' => $user->getKey()]);
        $first = $this->newCheckout($user);
        $second = $this->newCheckout($user);

        $first->forceFill(['subscription_id' => $a->getKey()])->save();
        // NULL subscription ids are unlimited.
        $this->newCheckout($user);
        $this->newCheckout($user);

        $this->expectException(QueryException::class);
        $second->forceFill(['subscription_id' => $a->getKey()])->save();
    }

    public function test_scheduled_command_processes_due_events_and_activates_verified_paid_checkouts(): void
    {
        // A paid checkout whose Verified listener never ran.
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);
        $this->pay($checkout);
        $user->forceFill(['email_verified_at' => now()])->save();

        // And an event that is waiting to be processed.
        $other = $this->newPayer();
        $otherCheckout = $this->newCheckout($other);
        $this->storeEvent('transaction.completed', $this->transactionData($otherCheckout));

        $this->artisan('paddle:process-webhooks')
            ->expectsOutputToContain('Processed 1 Paddle webhook event(s); activated 1 paid checkout(s).')
            ->assertSuccessful();

        $this->assertSame('completed', $checkout->fresh()->status);
        $this->assertSame('completed', $otherCheckout->fresh()->status);
        $this->assertSame(2, Subscription::query()->count());

        $this->artisan('paddle:process-webhooks')
            ->expectsOutputToContain('Processed 0 Paddle webhook event(s); activated 0 paid checkout(s).')
            ->assertSuccessful();
        $this->assertSame(2, Subscription::query()->count());
    }

    public function test_the_command_is_scheduled(): void
    {
        $scheduled = collect(app(Schedule::class)->events())
            ->contains(fn ($event) => str_contains((string) $event->command, 'paddle:process-webhooks'));

        $this->assertTrue($scheduled);
    }

    public function test_a_paid_user_who_verifies_through_an_email_change_is_activated(): void
    {
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);
        $this->pay($checkout);
        $this->assertSame(0, Subscription::query()->count());

        $user->forceFill([
            'pending_email' => 'new-address@example.test',
            'pending_email_token' => hash('sha256', str_repeat('a', 64)),
            'pending_email_expires_at' => now()->addMinutes(30),
        ])->save();

        $this->actingAs($user)
            ->get(route('account.email.confirm', ['token' => str_repeat('a', 64)]))
            ->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertSame('completed', $checkout->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
    }
}
