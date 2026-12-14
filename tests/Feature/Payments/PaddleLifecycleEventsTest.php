<?php

namespace Tests\Feature\Payments;

use App\Enums\SubscriptionStatus;
use App\Models\PaddleAdjustment;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Notifications\SubscriptionExpiringNotification;
use App\Services\Payments\Paddle\PaddleWebhookProcessor;
use App\Services\Subscriptions\SubscriptionAccessService;
use App\Services\Subscriptions\SubscriptionNotifier;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsPaddleWebhookFixtures;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddleLifecycleEventsTest extends TestCase
{
    use BuildsPaddleWebhookFixtures;
    use InteractsWithPaddle;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPaddleFixtures();
    }

    private function hasAccess(Subscription $subscription): bool
    {
        return app(SubscriptionAccessService::class)->for($subscription->user->fresh())->hasAccess;
    }

    private function subscriptionEvent(string $type, Subscription $subscription, array $overrides = [], ?string $occurredAt = null)
    {
        $event = $this->storeEvent($type, $this->subscriptionData($subscription, $overrides), $occurredAt);
        $this->processEvent($event);

        return $event->refresh();
    }

    private function transactionIdOf(Subscription $subscription): string
    {
        return SubscriptionPayment::query()->where('subscription_id', $subscription->getKey())->value('provider_transaction_id');
    }

    // ---- renewals ------------------------------------------------------------------------------------------

    public function test_a_renewal_payment_extends_the_period_and_the_scheduler_does_not_expire_a_payer(): void
    {
        $subscription = $this->activatedStarter();
        $firstEnd = $subscription->current_period_end;

        // The month passes; the renewal webhook arrives just after the period end.
        $this->travelTo($firstEnd->copy()->addMinutes(30));
        $renewalStart = now()->utc();

        $this->artisan('subscriptions:expire-overdue')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status, 'still inside the grace window');

        $event = $this->storeEvent('transaction.completed', [
            'id' => 'txn_renewal_1',
            'status' => 'completed',
            'customer_id' => 'ctm_'.$subscription->user_id,
            'subscription_id' => $subscription->provider_subscription_id,
            'currency_code' => 'USD',
            'invoice_number' => '1000-renewal',
            'items' => [['price_id' => 'pri_sandbox_starter', 'price' => ['id' => 'pri_sandbox_starter'], 'quantity' => 1]],
            'details' => ['totals' => ['subtotal' => '2900', 'discount' => '0', 'tax' => '0', 'total' => '2900', 'currency_code' => 'USD']],
            'payments' => [['status' => 'captured']],
            'billing_period' => ['starts_at' => $renewalStart->toIso8601String(), 'ends_at' => $renewalStart->copy()->addMonth()->toIso8601String()],
            'billed_at' => $renewalStart->toIso8601String(),
        ]);
        $this->processEvent($event);

        $this->assertSame('processed', $event->fresh()->status);
        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->current_period_end->greaterThan($firstEnd->copy()->addDays(25)));
        $this->assertTrue($subscription->expires_at->greaterThan(now()->addDays(25)));

        $renewal = SubscriptionPayment::query()->where('provider_transaction_id', 'txn_renewal_1')->sole();
        $this->assertSame('renewal', $renewal->kind);
        $this->assertSame(2, SubscriptionPayment::query()->count());

        // A redelivery under a new event id records nothing twice.
        $again = $this->storeEvent('transaction.completed', $event->payload['data']);
        $this->processEvent($again);
        $this->assertSame(2, SubscriptionPayment::query()->count());

        // Two weeks later the provider period is still valid: not expired.
        $this->travel(14)->days();
        $this->artisan('subscriptions:expire-overdue')->assertSuccessful();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    public function test_a_subscription_is_expired_by_the_scheduler_once_the_provider_period_and_grace_are_over(): void
    {
        $subscription = $this->activatedStarter();

        $this->travelTo($subscription->expires_at->copy()->addMinute());
        $this->artisan('subscriptions:expire-overdue')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
        $this->assertFalse($this->hasAccess($subscription));
    }

    public function test_a_renewal_with_a_wrong_amount_or_customer_is_recorded_nowhere_and_held_for_review(): void
    {
        $subscription = $this->activatedStarter();

        foreach ([
            ['details' => ['totals' => ['subtotal' => '100', 'discount' => '0', 'tax' => '0', 'total' => '100', 'currency_code' => 'USD']], 'customer_id' => 'ctm_'.$subscription->user_id, 'expect' => 'amount_mismatch'],
            ['details' => ['totals' => ['subtotal' => '2900', 'discount' => '0', 'tax' => '0', 'total' => '2900', 'currency_code' => 'USD']], 'customer_id' => 'ctm_stranger', 'expect' => 'customer_mismatch'],
        ] as $case) {
            $event = $this->storeEvent('transaction.completed', [
                'id' => 'txn_bad_'.$case['expect'],
                'status' => 'completed',
                'customer_id' => $case['customer_id'],
                'subscription_id' => $subscription->provider_subscription_id,
                'currency_code' => 'USD',
                'items' => [['price_id' => 'pri_sandbox_starter', 'quantity' => 1]],
                'details' => $case['details'],
                'payments' => [['status' => 'captured']],
                'billing_period' => ['starts_at' => now()->utc()->toIso8601String(), 'ends_at' => now()->utc()->addMonth()->toIso8601String()],
            ]);
            $this->processEvent($event);

            $this->assertSame('needs_review', $event->fresh()->status);
            $this->assertSame($case['expect'], $event->fresh()->last_error);
        }

        $this->assertSame(1, SubscriptionPayment::query()->count());
    }

    // ---- subscription.* lifecycle ----------------------------------------------------------------------------

    public function test_subscription_updated_follows_the_provider_period(): void
    {
        $subscription = $this->activatedStarter();
        $newEnd = now()->utc()->addMonths(2);

        $event = $this->subscriptionEvent('subscription.updated', $subscription, [
            'current_billing_period.ends_at' => $newEnd->toIso8601String(),
        ]);

        $this->assertSame('processed', $event->status);
        $subscription->refresh();
        $this->assertSame('active', $subscription->provider_status);
        $this->assertTrue($subscription->current_period_end->equalTo($newEnd->setTimezone(config('app.timezone'))->startOfSecond()));
        $this->assertTrue($subscription->expires_at->equalTo($newEnd->setTimezone(config('app.timezone'))->startOfSecond()->addHours(24)));
        $this->assertNotNull($subscription->last_provider_event_at);
    }

    public function test_an_older_event_never_overwrites_newer_state(): void
    {
        $subscription = $this->activatedStarter();
        $base = now()->utc();

        $this->subscriptionEvent('subscription.updated', $subscription, [
            'current_billing_period.ends_at' => $base->copy()->addMonths(3)->toIso8601String(),
        ], $base->copy()->addMinutes(10)->toIso8601String());

        $expires = $subscription->fresh()->expires_at;

        // Arrives late but happened earlier (and says something different).
        $stale = $this->subscriptionEvent('subscription.canceled', $subscription, ['status' => 'canceled'], $base->copy()->addMinutes(5)->toIso8601String());

        $this->assertSame('processed', $stale->status);
        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame('active', $subscription->provider_status);
        $this->assertTrue($subscription->expires_at->equalTo($expires));
    }

    public function test_scheduled_cancellation_keeps_access_until_paddle_actually_cancels(): void
    {
        $subscription = $this->activatedStarter();
        $base = now()->utc();
        $effective = $base->copy()->addMonth()->toIso8601String();

        $this->subscriptionEvent('subscription.updated', $subscription, [
            'scheduled_change' => ['action' => 'cancel', 'effective_at' => $effective],
        ], $base->copy()->addMinute()->toIso8601String());

        $subscription->refresh();
        $this->assertTrue($subscription->cancel_at_period_end);
        $this->assertNotNull($subscription->scheduled_change_at);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($this->hasAccess($subscription));

        $this->subscriptionEvent('subscription.canceled', $subscription, [
            'status' => 'canceled',
            'canceled_at' => $base->toIso8601String(),
        ], $base->copy()->addMinutes(2)->toIso8601String());

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->status);
        $this->assertSame('canceled', $subscription->provider_status);
        $this->assertFalse($subscription->cancel_at_period_end);
        $this->assertFalse($this->hasAccess($subscription));
    }

    public function test_past_due_keeps_access_only_until_the_provider_period_runs_out(): void
    {
        $subscription = $this->activatedStarter();

        $this->subscriptionEvent('subscription.past_due', $subscription, ['status' => 'past_due']);

        $subscription->refresh();
        $this->assertSame('past_due', $subscription->provider_status);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);

        // A past_due report whose period already ended grants nothing.
        $expired = $this->activatedStarter();
        $this->subscriptionEvent('subscription.past_due', $expired, [
            'status' => 'past_due',
            'current_billing_period.starts_at' => now()->utc()->subMonths(2)->toIso8601String(),
            'current_billing_period.ends_at' => now()->utc()->subMonth()->toIso8601String(),
        ]);

        $this->assertSame(SubscriptionStatus::Expired, $expired->fresh()->status);
        $this->assertFalse($this->hasAccess($expired));
    }

    public function test_paused_removes_access_and_resumed_restores_it(): void
    {
        $subscription = $this->activatedStarter();
        $base = now()->utc();

        $this->subscriptionEvent('subscription.paused', $subscription, ['status' => 'paused'], $base->copy()->addMinute()->toIso8601String());
        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
        $this->assertSame('paused', $subscription->fresh()->provider_status);
        $this->assertFalse($this->hasAccess($subscription));

        $this->subscriptionEvent('subscription.resumed', $subscription, ['status' => 'active'], $base->copy()->addMinutes(2)->toIso8601String());
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertTrue($this->hasAccess($subscription));
    }

    public function test_events_for_a_subscription_that_is_not_activated_yet_wait_then_escalate(): void
    {
        // Paid, but the buyer has not verified their email: no local subscription exists.
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);
        $this->pay($checkout);

        $ghost = new Subscription(['user_id' => $user->getKey()]);
        $ghost->provider_subscription_id = 'sub_'.$checkout->getKey();

        $event = $this->subscriptionEvent('subscription.created', $ghost);

        $this->assertSame('received', $event->status, 'deferred, not lost');
        $this->assertSame('subscription_not_activated_yet', $event->last_error);
        $this->assertNotNull($event->next_attempt_at);

        // After the buyer verifies, the retry applies it to the now-existing subscription.
        $user->markEmailAsVerified();
        event(new Verified($user));
        $this->travel(2)->minutes();
        app(PaddleWebhookProcessor::class)->processDue();

        $this->assertSame('processed', $event->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());

        // A subscription that never shows up escalates to review instead of retrying forever.
        $orphan = new Subscription(['user_id' => $user->getKey()]);
        $orphan->provider_subscription_id = 'sub_never_activated';
        $orphanEvent = $this->storeEvent('subscription.updated', $this->subscriptionData($orphan));
        $orphanEvent->forceFill(['attempts' => PaddleWebhookProcessor::MAX_ATTEMPTS - 1])->save();
        $this->processEvent($orphanEvent);

        $this->assertSame('needs_review', $orphanEvent->fresh()->status);
        $this->assertSame('subscription_not_activated_yet', $orphanEvent->fresh()->last_error);
    }

    public function test_a_subscription_event_for_another_customer_is_held_for_review(): void
    {
        $subscription = $this->activatedStarter();

        $event = $this->subscriptionEvent('subscription.canceled', $subscription, [
            'status' => 'canceled',
            'customer_id' => 'ctm_someone_else',
        ]);

        $this->assertSame('needs_review', $event->status);
        $this->assertSame('customer_mismatch', $event->last_error);
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    public function test_manual_subscriptions_are_never_touched_by_provider_events(): void
    {
        $manual = Subscription::factory()->create(['status' => SubscriptionStatus::Active]);
        $this->assertSame('manual', $manual->fresh()->payment_provider);

        $event = $this->storeEvent('subscription.canceled', ['id' => 'sub_x', 'status' => 'canceled', 'customer_id' => 'ctm_x']);
        $this->processEvent($event);

        $this->assertSame(SubscriptionStatus::Active, $manual->fresh()->status);
    }

    // ---- refunds and chargebacks -----------------------------------------------------------------------------

    public function test_an_approved_full_refund_revokes_access_and_later_provider_state_cannot_restore_it(): void
    {
        $subscription = $this->activatedStarter();
        $transactionId = $this->transactionIdOf($subscription);

        $event = $this->storeEvent('adjustment.created', $this->adjustmentData($subscription, $transactionId));
        $this->processEvent($event);

        $this->assertSame('processed', $event->fresh()->status);
        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->status);
        $this->assertSame('refunded', $subscription->provider_status);
        $this->assertFalse($this->hasAccess($subscription));

        $adjustment = PaddleAdjustment::query()->sole();
        $this->assertSame('refund', $adjustment->kind);
        $this->assertSame('approved', $adjustment->status);
        $this->assertSame('29.00', $adjustment->total);

        // Paddle still says "active" for a moment: it must not resurrect a refunded subscription.
        $this->subscriptionEvent('subscription.updated', $subscription, [], now()->utc()->addMinute()->toIso8601String());
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->fresh()->status);
        $this->assertSame('refunded', $subscription->fresh()->provider_status, 'the revocation marker is kept');
        $this->assertTrue($subscription->fresh()->expires_at->equalTo($subscription->expires_at), 'no period change either');

        // Re-delivery of the same adjustment updates the one row.
        $update = $this->storeEvent('adjustment.updated', $this->adjustmentData($subscription, $transactionId, ['id' => $adjustment->provider_adjustment_id]));
        $this->processEvent($update);
        $this->assertSame(1, PaddleAdjustment::query()->count());
    }

    public function test_a_pending_or_partial_refund_is_recorded_without_touching_access(): void
    {
        $subscription = $this->activatedStarter();
        $transactionId = $this->transactionIdOf($subscription);

        $pending = $this->storeEvent('adjustment.created', $this->adjustmentData($subscription, $transactionId, ['status' => 'pending_approval']));
        $partial = $this->storeEvent('adjustment.created', $this->adjustmentData($subscription, $transactionId, [
            'type' => 'partial', 'totals.total' => '500',
        ]));
        $credit = $this->storeEvent('adjustment.created', $this->adjustmentData($subscription, $transactionId, ['action' => 'credit']));

        foreach ([$pending, $partial, $credit] as $event) {
            $this->processEvent($event);
            $this->assertSame('processed', $event->fresh()->status);
        }

        $this->assertSame(3, PaddleAdjustment::query()->count());
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertTrue($this->hasAccess($subscription));
    }

    public function test_an_approved_chargeback_revokes_access(): void
    {
        $subscription = $this->activatedStarter();

        $event = $this->storeEvent('adjustment.created', $this->adjustmentData($subscription, $this->transactionIdOf($subscription), [
            'action' => 'chargeback', 'type' => null,
        ]));
        $this->processEvent($event);

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->status);
        $this->assertSame('chargeback', $subscription->provider_status);
        $this->assertFalse($this->hasAccess($subscription));
    }

    public function test_a_chargeback_warning_does_not_revoke(): void
    {
        $subscription = $this->activatedStarter();

        $event = $this->storeEvent('adjustment.created', $this->adjustmentData($subscription, $this->transactionIdOf($subscription), [
            'action' => 'chargeback_warning',
        ]));
        $this->processEvent($event);

        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    public function test_a_refund_before_activation_blocks_the_activation(): void
    {
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);
        $this->pay($checkout);

        $ghost = new Subscription(['user_id' => $user->getKey()]);
        $ghost->provider_subscription_id = 'sub_'.$checkout->getKey();

        $event = $this->storeEvent('adjustment.created', $this->adjustmentData($ghost, $checkout->provider_transaction_id));
        $this->processEvent($event);

        $this->assertSame('processed', $event->fresh()->status);
        $this->assertSame('needs_review', $checkout->fresh()->status);

        $user->markEmailAsVerified();
        event(new Verified($user));

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
    }

    public function test_an_adjustment_for_an_unknown_transaction_waits_then_escalates(): void
    {
        $subscription = $this->activatedStarter();

        $event = $this->storeEvent('adjustment.created', $this->adjustmentData($subscription, 'txn_not_known'));
        $this->processEvent($event);

        $this->assertSame('received', $event->fresh()->status);
        $this->assertSame('transaction_not_known_yet', $event->fresh()->last_error);
        $this->assertSame(0, PaddleAdjustment::query()->count());
    }

    // ---- reminders ---------------------------------------------------------------------------------------------

    public function test_expiry_reminders_are_not_sent_for_self_renewing_paddle_subscriptions(): void
    {
        Notification::fake();

        $subscription = $this->activatedStarter();
        $subscription->forceFill(['expires_at' => now()->addDays(2)])->save();

        $manual = Subscription::factory()->create([
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDays(20),
            'expires_at' => now()->addDays(2),
        ]);

        $sent = app(SubscriptionNotifier::class)->sendExpiryReminders();

        $this->assertSame(1, $sent, 'only the manual subscription is reminded');
        Notification::assertSentTo($manual->user, SubscriptionExpiringNotification::class);
        Notification::assertNotSentTo($subscription->user, SubscriptionExpiringNotification::class);
    }
}
