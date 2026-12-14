<?php

namespace App\Services\Payments\Paddle;

use App\Enums\SubscriptionStatus;
use App\Models\BillingCustomer;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackagePrice;
use App\Models\SubscriptionPayment;
use App\Services\Subscriptions\PaddleActivationResult;
use App\Services\Subscriptions\PaddleActivationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * transaction.completed: the only event that can turn a checkout into "paid". Field names follow the
 * Paddle SDK notification entities (Notifications\Entities\Transaction / TransactionTotals).
 * Nothing in the browser, the checkout row or the event's custom_data is trusted without cross-checking
 * it against what the server stored when it created the transaction.
 */
class PaddleTransactionEventHandler
{
    /** Checkout states that may still turn into "paid" (a late payment on an expired/failed one is still real money). */
    private const PAYABLE = ['processing', 'created', 'expired', 'failed'];

    /** provider_status values written when access was revoked for a refund/chargeback; Paddle events may not undo them. */
    public const REVOKED_STATUSES = ['refunded', 'chargeback'];

    public function __construct(
        private readonly PaddleConfig $config,
        private readonly PaddleActivationService $activation
    ) {}

    /**
     * @param  array<string, mixed>  $payload  decoded webhook body
     */
    public function handleCompleted(array $payload, CarbonImmutable $occurredAt): PaddleWebhookOutcome
    {
        $data = $payload['data'] ?? null;
        $transactionId = is_array($data) ? ($data['id'] ?? null) : null;

        if (! is_array($data) || ! is_string($transactionId) || $transactionId === '') {
            return PaddleWebhookOutcome::review('payload_unreadable');
        }

        if (($data['status'] ?? null) !== 'completed' || ! $this->hasCapturedPayment($data)) {
            return PaddleWebhookOutcome::review('transaction_not_completed');
        }

        $environment = $this->config->environment();

        $checkout = SubscriptionCheckout::query()
            ->where('provider', 'paddle')
            ->where('environment', $environment)
            ->where('provider_transaction_id', $transactionId)
            ->first();

        if ($checkout !== null) {
            return $this->completeCheckout($checkout, $data, $occurredAt);
        }

        $subscriptionId = $data['subscription_id'] ?? null;

        if (is_string($subscriptionId) && $subscriptionId !== '') {
            $known = Subscription::query()
                ->where('payment_provider', 'paddle')
                ->where('provider_subscription_id', $subscriptionId)
                ->exists();

            if ($known) {
                return $this->completeRenewal($subscriptionId, $data, $occurredAt);
            }
        }

        return PaddleWebhookOutcome::review('no_matching_checkout');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function completeCheckout(SubscriptionCheckout $checkout, array $data, CarbonImmutable $occurredAt): PaddleWebhookOutcome
    {
        $early = DB::transaction(function () use ($checkout, $data, $occurredAt): ?PaddleWebhookOutcome {
            $locked = SubscriptionCheckout::query()->lockForUpdate()->findOrFail($checkout->getKey());

            if (in_array($locked->status, ['paid', 'completed'], true)) {
                return null; // duplicate delivery or retry after a failed activation: just (re)try activation below
            }

            if ($locked->status === 'needs_review') {
                return PaddleWebhookOutcome::review('checkout_already_in_review');
            }

            if (! in_array($locked->status, self::PAYABLE, true)) {
                return PaddleWebhookOutcome::review('checkout_in_unexpected_state');
            }

            $problem = $this->validateInitialPayment($locked, $data);

            if ($problem !== null) {
                $locked->forceFill(['status' => 'needs_review', 'failure_reason' => 'Payment check failed: '.$problem])->save();

                return PaddleWebhookOutcome::review($problem);
            }

            $locked->forceFill([
                'status' => 'paid',
                'completed_at' => now(),
                'failure_reason' => null,
                'payment_details' => $this->paymentDetails($data, $occurredAt),
            ])->save();

            return null;
        });

        if ($early !== null) {
            return $early;
        }

        return match ($this->activation->activateIfReady($checkout)) {
            PaddleActivationResult::Conflict => PaddleWebhookOutcome::review('conflicting_subscription'),
            PaddleActivationResult::UserInactive => PaddleWebhookOutcome::review('user_inactive'),
            PaddleActivationResult::NotPaid => PaddleWebhookOutcome::review('checkout_not_paid_after_verification'),
            // Activated, already completed, or paid and waiting for the user to verify their email.
            default => PaddleWebhookOutcome::processed(),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateInitialPayment(SubscriptionCheckout $checkout, array $data): ?string
    {
        $environment = $this->config->environment();
        $custom = is_array($data['custom_data'] ?? null) ? $data['custom_data'] : [];

        if ($checkout->environment !== $environment || ($custom['environment'] ?? null) !== $environment) {
            return 'environment_mismatch';
        }

        if ((string) ($custom['checkout_id'] ?? '') !== (string) $checkout->getKey()
            || (string) ($custom['user_id'] ?? '') !== (string) $checkout->user_id
            || ! is_string($checkout->idempotency_key)
            || ($custom['checkout_reference'] ?? null) !== $checkout->idempotency_key) {
            return 'checkout_reference_mismatch';
        }

        $customer = BillingCustomer::query()
            ->where('user_id', $checkout->user_id)
            ->where('provider', 'paddle')
            ->where('environment', $environment)
            ->first();

        if ($customer === null || ($data['customer_id'] ?? null) !== $customer->provider_customer_id) {
            return 'customer_mismatch';
        }

        $priceId = $this->singlePriceId($data);

        if ($priceId === null || $priceId !== $checkout->provider_price_id) {
            return 'price_mismatch';
        }

        $mappingExists = SubscriptionPackagePrice::query()
            ->where('provider', 'paddle')
            ->where('environment', $environment)
            ->where('price_id', $priceId)
            ->where('subscription_package_id', $checkout->subscription_package_id)
            ->exists();

        if (! $mappingExists) {
            return 'price_mapping_mismatch';
        }

        $snapshot = is_array($checkout->package_snapshot) ? $checkout->package_snapshot : [];
        $expected = PaddleFormat::expectedMinor($snapshot['price'] ?? '');

        if ($expected < 1 || $expected !== PaddleFormat::expectedMinor($checkout->amount ?? 0)) {
            return 'expected_amount_mismatch';
        }

        $problem = $this->checkCurrencyAndAmount($data, $expected, (string) $checkout->currency);

        if ($problem !== null) {
            return $problem;
        }

        $subscriptionId = $data['subscription_id'] ?? null;
        $recurring = ($snapshot['billing_type'] ?? null) === 'monthly';
        $oneTime = ($snapshot['billing_type'] ?? null) === 'one_time';

        // A monthly purchase must have created a Paddle subscription; a lifetime purchase must not have.
        if (($recurring && (! is_string($subscriptionId) || $subscriptionId === ''))
            || ($oneTime && $subscriptionId !== null)
            || (! $recurring && ! $oneTime)) {
            return 'subscription_mismatch';
        }

        return null;
    }

    /**
     * Currency and money checks shared by the first payment and renewals. Totals are minor-unit strings.
     * Accepted: total == price (tax-inclusive/no tax) or subtotal == price and total == subtotal + tax.
     * A discount is never expected.
     *
     * @param  array<string, mixed>  $data
     */
    private function checkCurrencyAndAmount(array $data, int $expectedMinor, string $expectedCurrency): ?string
    {
        $totals = $data['details']['totals'] ?? null;

        if (($data['currency_code'] ?? null) !== $expectedCurrency
            || ! is_array($totals)
            || ($totals['currency_code'] ?? $expectedCurrency) !== $expectedCurrency) {
            return 'currency_mismatch';
        }

        $subtotal = PaddleFormat::minor($totals['subtotal'] ?? null);
        $tax = PaddleFormat::minor($totals['tax'] ?? null);
        $discount = PaddleFormat::minor($totals['discount'] ?? null);
        $total = PaddleFormat::minor($totals['total'] ?? null);

        if ($subtotal === null || $tax === null || $discount === null || $total === null) {
            return 'amount_unreadable';
        }

        $matches = $discount === 0
            && ($total === $expectedMinor || ($subtotal === $expectedMinor && $total === $subtotal + $tax));

        return $matches ? null : 'amount_mismatch';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function singlePriceId(array $data): ?string
    {
        $items = $data['items'] ?? null;

        if (! is_array($items) || count($items) !== 1 || ! is_array($items[0])) {
            return null;
        }

        if (isset($items[0]['quantity']) && (int) $items[0]['quantity'] !== 1) {
            return null;
        }

        $priceId = $items[0]['price_id'] ?? ($items[0]['price']['id'] ?? null);

        return is_string($priceId) && $priceId !== '' ? $priceId : null;
    }

    /**
     * Paddle reports a completed transaction with at least one captured payment attempt.
     *
     * @param  array<string, mixed>  $data
     */
    private function hasCapturedPayment(array $data): bool
    {
        foreach ((array) ($data['payments'] ?? []) as $payment) {
            if (is_array($payment) && ($payment['status'] ?? null) === 'captured') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function paymentDetails(array $data, CarbonImmutable $occurredAt): array
    {
        $totals = $data['details']['totals'];
        $period = is_array($data['billing_period'] ?? null) ? $data['billing_period'] : [];

        return [
            'event_occurred_at' => $occurredAt->utc()->toIso8601String(),
            'transaction_id' => $data['id'],
            'subscription_id' => $data['subscription_id'] ?? null,
            'customer_id' => $data['customer_id'],
            'price_id' => $this->singlePriceId($data),
            'currency' => $data['currency_code'],
            'subtotal' => $totals['subtotal'],
            'tax' => $totals['tax'],
            'discount' => $totals['discount'],
            'total' => $totals['total'],
            'billing_period' => [
                'starts_at' => $period['starts_at'] ?? null,
                'ends_at' => $period['ends_at'] ?? null,
            ],
            'invoice_number' => $data['invoice_number'] ?? null,
            'billed_at' => $data['billed_at'] ?? null,
        ];
    }

    /**
     * transaction.completed for a subscription we already activated and that is not tied to a checkout.
     *
     * @param  array<string, mixed>  $data
     */
    private function completeRenewal(string $providerSubscriptionId, array $data, CarbonImmutable $occurredAt): PaddleWebhookOutcome
    {
        return DB::transaction(function () use ($providerSubscriptionId, $data, $occurredAt): PaddleWebhookOutcome {
            $subscription = Subscription::query()
                ->where('payment_provider', 'paddle')
                ->where('provider_subscription_id', $providerSubscriptionId)
                ->lockForUpdate()
                ->first();

            if ($subscription === null) {
                return PaddleWebhookOutcome::review('no_matching_checkout');
            }

            $environment = $this->config->environment();

            if ($subscription->provider_environment !== $environment) {
                return PaddleWebhookOutcome::review('environment_mismatch');
            }

            $alreadyRecorded = SubscriptionPayment::query()
                ->where('provider', 'paddle')
                ->where('environment', $environment)
                ->where('provider_transaction_id', $data['id'])
                ->exists();

            if ($alreadyRecorded) {
                return PaddleWebhookOutcome::processed();
            }

            $customer = BillingCustomer::query()
                ->where('user_id', $subscription->user_id)
                ->where('provider', 'paddle')
                ->where('environment', $environment)
                ->first();

            if ($customer === null || ($data['customer_id'] ?? null) !== $customer->provider_customer_id) {
                return PaddleWebhookOutcome::review('customer_mismatch');
            }

            $priceId = $this->singlePriceId($data);

            if ($priceId === null || $priceId !== $subscription->provider_price_id) {
                return PaddleWebhookOutcome::review('price_mismatch');
            }

            $snapshot = is_array($subscription->package_snapshot) ? $subscription->package_snapshot : [];
            $problem = $this->checkCurrencyAndAmount(
                $data,
                PaddleFormat::expectedMinor($snapshot['price'] ?? ''),
                (string) ($snapshot['currency'] ?? 'USD')
            );

            if ($problem !== null) {
                return PaddleWebhookOutcome::review($problem);
            }

            $totals = $data['details']['totals'];

            SubscriptionPayment::query()->create([
                'subscription_id' => $subscription->getKey(),
                'provider' => 'paddle',
                'environment' => $environment,
                'provider_transaction_id' => $data['id'],
                'provider_subscription_id' => $providerSubscriptionId,
                'kind' => 'renewal',
                'status' => 'completed',
                'subtotal' => PaddleFormat::decimal((int) $totals['subtotal']),
                'tax' => PaddleFormat::decimal((int) $totals['tax']),
                'discount' => PaddleFormat::decimal((int) $totals['discount']),
                'total' => PaddleFormat::decimal((int) $totals['total']),
                'currency' => $data['currency_code'],
                'paid_at' => PaddleFormat::time($data['billed_at'] ?? null) ?? $occurredAt,
                'invoice_number' => $data['invoice_number'] ?? null,
            ]);

            if (in_array($subscription->provider_status, self::REVOKED_STATUSES, true)) {
                return PaddleWebhookOutcome::review('payment_on_revoked_subscription');
            }

            if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::Expired], true)) {
                return PaddleWebhookOutcome::review('payment_on_inactive_subscription');
            }

            $stale = $subscription->last_provider_event_at !== null
                && $occurredAt->startOfSecond()->lt($subscription->last_provider_event_at);
            $periodEnd = PaddleFormat::time($data['billing_period']['ends_at'] ?? null);

            if (! $stale && $periodEnd !== null) {
                $expiresAt = $periodEnd->addHours(PaddleActivationService::PERIOD_GRACE_HOURS);

                $subscription->forceFill([
                    'status' => $expiresAt->isFuture() ? SubscriptionStatus::Active : $subscription->status,
                    'expires_at' => $expiresAt,
                    'current_period_start' => PaddleFormat::time($data['billing_period']['starts_at'] ?? null),
                    'current_period_end' => $periodEnd,
                    'last_provider_event_at' => $occurredAt,
                    'last_synced_at' => now(),
                ])->save();
            }

            return PaddleWebhookOutcome::processed();
        });
    }
}
