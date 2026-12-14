<?php

namespace App\Services\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Payments\Paddle\PaddleFormat;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Design B': a verified Paddle payment is stored as a "paid" checkout. This is the single place where it
 * becomes a Subscription + SubscriptionPayment, and only when the user's email is ALSO verified.
 * Safe to call repeatedly (webhook retries, the Verified listener, the scheduler sweep, concurrent requests).
 */
class PaddleActivationService
{
    /** Access past the provider period end, so a renewal webhook that arrives a little late never locks out a payer. */
    public const PERIOD_GRACE_HOURS = 24;

    public function __construct(private readonly SubscriptionService $subscriptions) {}

    public function activateIfReady(SubscriptionCheckout $checkout): PaddleActivationResult
    {
        return DB::transaction(function () use ($checkout): PaddleActivationResult {
            // Lock order user -> checkout, the same as PaddleCheckoutService::start, so the two cannot deadlock.
            $user = User::query()->lockForUpdate()->findOrFail($checkout->user_id);
            $locked = SubscriptionCheckout::query()->lockForUpdate()->findOrFail($checkout->getKey());

            if ($locked->status === 'completed' && $locked->subscription_id !== null) {
                return PaddleActivationResult::AlreadyCompleted;
            }

            if ($locked->status !== 'paid') {
                return PaddleActivationResult::NotPaid;
            }

            // Deliberately not config('auth.email_verification'): paid access always needs a verified email.
            if (! $user->hasVerifiedEmail()) {
                return PaddleActivationResult::AwaitingEmail;
            }

            if (! $user->is_active) {
                return PaddleActivationResult::UserInactive;
            }

            $this->subscriptions->expireOverdueForUser($user);

            $hasOpenSubscription = Subscription::query()
                ->where('user_id', $user->getKey())
                ->whereIn('status', [SubscriptionStatus::Pending->value, SubscriptionStatus::Active->value])
                ->exists();

            if ($hasOpenSubscription) {
                // The payment is real; never create a second subscription. A human decides (usually a refund).
                $locked->forceFill([
                    'status' => 'needs_review',
                    'failure_reason' => 'Payment received but the account already has a pending or active subscription.',
                ])->save();

                return PaddleActivationResult::Conflict;
            }

            $details = $locked->payment_details;
            $snapshot = $locked->package_snapshot;

            if (! is_array($details) || ! is_array($snapshot) || ! SubscriptionPackage::query()->whereKey($locked->subscription_package_id)->exists()) {
                throw new LogicException('Paid checkout is missing its payment details or package.');
            }

            $now = now();
            $isLifetime = ($snapshot['billing_type'] ?? null) === 'one_time';
            $periodStart = PaddleFormat::time($details['billing_period']['starts_at'] ?? null);
            $periodEnd = PaddleFormat::time($details['billing_period']['ends_at'] ?? null);
            $paidAt = PaddleFormat::time($details['billed_at'] ?? null) ?? PaddleFormat::time($details['event_occurred_at'] ?? null) ?? $now;

            $expiresAt = match (true) {
                $isLifetime => null,
                $periodEnd !== null => $periodEnd->addHours(self::PERIOD_GRACE_HOURS),
                default => $now->copy()->addDays((int) ($snapshot['duration_days'] ?? 30)),
            };

            $subscription = (new Subscription)->forceFill([
                'user_id' => $user->getKey(),
                'package_id' => $locked->subscription_package_id,
                'status' => SubscriptionStatus::Active,
                'starts_at' => $now,
                'expires_at' => $expiresAt,
                'activated_at' => $now,
                'activated_by' => null,
                'package_snapshot' => $snapshot,
                'payment_provider' => 'paddle',
                'provider_environment' => $locked->environment,
                'provider_subscription_id' => $details['subscription_id'] ?? null,
                'provider_price_id' => $details['price_id'] ?? $locked->provider_price_id,
                'provider_status' => $isLifetime ? null : 'active',
                'current_period_start' => $isLifetime ? null : $periodStart,
                'current_period_end' => $isLifetime ? null : $periodEnd,
                'cancel_at_period_end' => false,
                'last_provider_event_at' => PaddleFormat::time($details['event_occurred_at'] ?? null),
                'last_synced_at' => $now,
            ]);
            $subscription->save();

            SubscriptionPayment::query()->create([
                'subscription_id' => $subscription->getKey(),
                'provider' => 'paddle',
                'environment' => $locked->environment,
                'provider_transaction_id' => $details['transaction_id'],
                'provider_subscription_id' => $details['subscription_id'] ?? null,
                'kind' => 'initial',
                'status' => 'completed',
                'subtotal' => PaddleFormat::decimal((int) $details['subtotal']),
                'tax' => PaddleFormat::decimal((int) $details['tax']),
                'discount' => PaddleFormat::decimal((int) $details['discount']),
                'total' => PaddleFormat::decimal((int) $details['total']),
                'currency' => $details['currency'],
                'paid_at' => $paidAt,
                'invoice_number' => $details['invoice_number'] ?? null,
            ]);

            $locked->forceFill([
                'status' => 'completed',
                'subscription_id' => $subscription->getKey(),
                'failure_reason' => null,
            ])->save();

            return PaddleActivationResult::Activated;
        });
    }

    /**
     * Safety net for the scheduler: paid checkouts whose email got verified but were not activated
     * (listener failed, or the user was inactive and has been re-enabled since).
     */
    public function activateReadyCheckouts(int $limit = 50): int
    {
        $activated = 0;

        SubscriptionCheckout::query()
            ->where('provider', 'paddle')
            ->where('status', 'paid')
            ->whereNull('subscription_id')
            ->whereHas('user', fn ($query) => $query->whereNotNull('email_verified_at')->where('is_active', true))
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->each(function (SubscriptionCheckout $checkout) use (&$activated): void {
                if ($this->activateIfReady($checkout) === PaddleActivationResult::Activated) {
                    $activated++;
                }
            });

        return $activated;
    }

    /** For the Verified listener: activate whatever this user already paid for. */
    public function activatePaidCheckoutsFor(User $user): void
    {
        SubscriptionCheckout::query()
            ->where('user_id', $user->getKey())
            ->where('provider', 'paddle')
            ->where('status', 'paid')
            ->whereNull('subscription_id')
            ->orderBy('id')
            ->get()
            ->each(fn (SubscriptionCheckout $checkout) => $this->activateIfReady($checkout));
    }
}
