<?php

namespace App\Services\Payments\Paddle;

use App\Enums\SubscriptionStatus;
use App\Models\BillingCustomer;
use App\Models\PaddleAdjustment;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPayment;
use App\Services\Subscriptions\PaddleActivationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * subscription.* and adjustment.* events. Field names follow the Paddle SDK notification entities
 * (Notifications\Entities\Subscription / Adjustment). Every subscription.* event carries the full
 * subscription, so one routine applies them all; older events never overwrite newer state.
 */
class PaddleLifecycleEventHandler
{
    public function __construct(private readonly PaddleConfig $config) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleSubscription(array $payload, CarbonImmutable $occurredAt): PaddleWebhookOutcome
    {
        $data = $payload['data'] ?? null;
        $providerId = is_array($data) ? ($data['id'] ?? null) : null;
        $status = is_array($data) ? ($data['status'] ?? null) : null;

        if (! is_string($providerId) || $providerId === '' || ! is_string($status)) {
            return PaddleWebhookOutcome::review('payload_unreadable');
        }

        return DB::transaction(function () use ($data, $providerId, $status, $occurredAt): PaddleWebhookOutcome {
            $subscription = Subscription::query()
                ->where('payment_provider', 'paddle')
                ->where('provider_subscription_id', $providerId)
                ->lockForUpdate()
                ->first();

            if ($subscription === null) {
                // Normal while the buyer has paid but not verified their email: nothing is activated yet.
                return PaddleWebhookOutcome::defer('subscription_not_activated_yet');
            }

            $environment = $this->config->environment();
            $customer = BillingCustomer::query()
                ->where('user_id', $subscription->user_id)
                ->where('provider', 'paddle')
                ->where('environment', $environment)
                ->first();

            if ($subscription->provider_environment !== $environment
                || $customer === null
                || ($data['customer_id'] ?? null) !== $customer->provider_customer_id) {
                return PaddleWebhookOutcome::review('customer_mismatch');
            }

            if (in_array($subscription->provider_status, PaddleTransactionEventHandler::REVOKED_STATUSES, true)) {
                return PaddleWebhookOutcome::processed(); // revoked for a refund/chargeback; Paddle state cannot undo that
            }

            // Strictly older than what we already applied (second precision: the column has no fraction).
            if ($subscription->last_provider_event_at !== null
                && $occurredAt->startOfSecond()->lt($subscription->last_provider_event_at)) {
                return PaddleWebhookOutcome::processed();
            }

            $this->applySubscriptionState($subscription, $data, $status, $occurredAt);

            return PaddleWebhookOutcome::processed();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applySubscriptionState(Subscription $subscription, array $data, string $status, CarbonImmutable $occurredAt): void
    {
        $attributes = [
            'provider_status' => $status,
            'last_provider_event_at' => $occurredAt,
            'last_synced_at' => now(),
            'next_billed_at' => PaddleFormat::time($data['next_billed_at'] ?? null),
        ];

        $priceId = $data['items'][0]['price']['id'] ?? null;

        if (is_string($priceId) && $priceId !== '') {
            $attributes['provider_price_id'] = $priceId;
        }

        $periodEnd = PaddleFormat::time($data['current_billing_period']['ends_at'] ?? null);

        if ($periodEnd !== null) {
            $attributes['current_period_start'] = PaddleFormat::time($data['current_billing_period']['starts_at'] ?? null);
            $attributes['current_period_end'] = $periodEnd;
        }

        $change = is_array($data['scheduled_change'] ?? null) ? $data['scheduled_change'] : null;
        $attributes['cancel_at_period_end'] = ($change['action'] ?? null) === 'cancel';
        $attributes['scheduled_change_at'] = PaddleFormat::time($change['effective_at'] ?? null);

        $local = $subscription->status;
        $canChange = in_array($local, [SubscriptionStatus::Active, SubscriptionStatus::Expired], true);

        if (in_array($status, ['active', 'trialing', 'past_due'], true)) {
            // Access follows the provider period (+ grace). past_due keeps it only until that period runs out.
            if ($periodEnd !== null) {
                $expiresAt = $periodEnd->addHours(PaddleActivationService::PERIOD_GRACE_HOURS);
                $attributes['expires_at'] = $expiresAt;

                if ($canChange) {
                    $attributes['status'] = $expiresAt->isFuture() ? SubscriptionStatus::Active : SubscriptionStatus::Expired;
                }
            }
        } elseif ($status === 'canceled') {
            $attributes['cancel_at_period_end'] = false;

            if ($canChange) {
                $attributes['status'] = SubscriptionStatus::Cancelled;
            }
        } elseif ($canChange) {
            // paused / inactive: no access until Paddle says active again.
            $attributes['status'] = SubscriptionStatus::Expired;
        }

        $subscription->forceFill($attributes)->save();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleAdjustment(array $payload, CarbonImmutable $occurredAt): PaddleWebhookOutcome
    {
        $data = $payload['data'] ?? null;
        $adjustmentId = is_array($data) ? ($data['id'] ?? null) : null;
        $transactionId = is_array($data) ? ($data['transaction_id'] ?? null) : null;
        $action = is_array($data) ? ($data['action'] ?? null) : null;
        $status = is_array($data) ? ($data['status'] ?? null) : null;
        $total = is_array($data) ? PaddleFormat::minor($data['totals']['total'] ?? null) : null;

        if (! is_string($adjustmentId) || ! is_string($transactionId) || ! is_string($action) || ! is_string($status) || $total === null) {
            return PaddleWebhookOutcome::review('payload_unreadable');
        }

        $environment = $this->config->environment();

        return DB::transaction(function () use ($data, $adjustmentId, $transactionId, $action, $status, $total, $occurredAt, $environment): PaddleWebhookOutcome {
            $payment = SubscriptionPayment::query()
                ->where('provider', 'paddle')
                ->where('environment', $environment)
                ->where('provider_transaction_id', $transactionId)
                ->lockForUpdate()
                ->first();

            $revokes = $status === 'approved' && ($action === 'chargeback' || ($action === 'refund' && $this->isFull($data, $total, $payment)));

            if ($payment === null) {
                return $this->adjustmentWithoutPayment($transactionId, $environment, $revokes);
            }

            PaddleAdjustment::query()->updateOrCreate(
                ['provider' => 'paddle', 'environment' => $environment, 'provider_adjustment_id' => $adjustmentId],
                [
                    'subscription_payment_id' => $payment->getKey(),
                    'kind' => $action,
                    'status' => $status,
                    'total' => PaddleFormat::decimal($total),
                    'currency' => (string) ($data['currency_code'] ?? $payment->currency),
                    'occurred_at' => $occurredAt,
                ]
            );

            if (! $revokes) {
                // Partial refunds, credits, warnings, pending/rejected adjustments: recorded, access untouched.
                return $status === 'reversed'
                    ? PaddleWebhookOutcome::review('adjustment_reversed_restore_is_manual')
                    : PaddleWebhookOutcome::processed();
            }

            $subscription = Subscription::query()->lockForUpdate()->findOrFail($payment->subscription_id);

            $subscription->forceFill([
                'status' => in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::Expired], true)
                    ? SubscriptionStatus::Cancelled
                    : $subscription->status,
                'provider_status' => $action === 'chargeback' ? 'chargeback' : 'refunded',
                'cancel_at_period_end' => false,
                'last_synced_at' => now(),
            ])->save();

            return PaddleWebhookOutcome::processed();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isFull(array $data, int $adjustmentTotal, ?SubscriptionPayment $payment): bool
    {
        if (($data['type'] ?? null) === 'full') {
            return true;
        }

        return $payment !== null && $adjustmentTotal >= PaddleFormat::expectedMinor($payment->total);
    }

    /** No SubscriptionPayment yet: either paid-but-unactivated (block activation) or not known yet (retry). */
    private function adjustmentWithoutPayment(string $transactionId, string $environment, bool $revokes): PaddleWebhookOutcome
    {
        $checkout = SubscriptionCheckout::query()
            ->where('provider', 'paddle')
            ->where('environment', $environment)
            ->where('provider_transaction_id', $transactionId)
            ->lockForUpdate()
            ->first();

        if ($checkout === null) {
            return PaddleWebhookOutcome::defer('transaction_not_known_yet');
        }

        if ($checkout->status === 'paid' && $revokes) {
            $checkout->forceFill([
                'status' => 'needs_review',
                'failure_reason' => 'Payment was refunded or charged back before the subscription was activated.',
            ])->save();

            return PaddleWebhookOutcome::processed();
        }

        // Anything else (e.g. a pending refund on a paid checkout) changes nothing yet; a later update will arrive.
        return $checkout->status === 'paid'
            ? PaddleWebhookOutcome::processed()
            : PaddleWebhookOutcome::review('adjustment_for_unpaid_checkout');
    }
}
