<?php

namespace App\Services\Payments\Paddle;

use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackagePrice;
use App\Models\User;
use App\Services\Payments\Paddle\Exceptions\PaddleCheckoutException;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaddleCheckoutService
{
    private const CHECKOUT_TTL_MINUTES = 30;

    public function __construct(
        private readonly PaddleConfig $config,
        private readonly PaddlePaymentService $payment,
        private readonly PaddleCatalogVerifier $catalog,
        private readonly SubscriptionAccessService $access
    ) {}

    /**
     * @return array{checkout: SubscriptionCheckout, transaction_id: string, checkout_url: string}
     */
    public function start(User $user, SubscriptionPackage $package): array
    {
        $this->config->assertSandbox();
        $this->config->assertValid();

        $environment = $this->config->environment();
        $mapping = null;
        $lockedUser = null;

        $checkout = DB::transaction(function () use ($user, $package, $environment, &$mapping, &$lockedUser): SubscriptionCheckout {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            // Email verification is NOT required to pay; it is required to activate.
            if (! $lockedUser->is_active) {
                throw ValidationException::withMessages([
                    'package_id' => 'Your account must be active before checkout.',
                ]);
            }

            if (! $package->is_active) {
                throw ValidationException::withMessages([
                    'package_id' => 'The selected package is not available.',
                ]);
            }

            $access = $this->access->for($lockedUser);

            if (! $access->canRequestNew) {
                throw ValidationException::withMessages([
                    'package_id' => 'You already have a pending or active subscription.',
                ]);
            }

            $settled = SubscriptionCheckout::query()
                ->where('user_id', $lockedUser->getKey())
                ->where('provider', 'paddle')
                ->whereIn('status', ['paid', 'needs_review'])
                ->latest('id')
                ->first();

            if ($settled !== null) {
                throw ValidationException::withMessages([
                    'package_id' => $settled->status === 'paid'
                        ? 'Your payment was received. Please verify your email address to finish activation.'
                        : 'Your payment is being reviewed. We will contact you shortly.',
                ]);
            }

            $existing = SubscriptionCheckout::query()
                ->where('user_id', $lockedUser->getKey())
                ->where('provider', 'paddle')
                ->where('environment', $environment)
                ->whereIn('status', ['processing', 'created'])
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($existing !== null) {
                if ((int) $existing->subscription_package_id !== (int) $package->getKey()) {
                    throw ValidationException::withMessages([
                        'package_id' => 'You already have a checkout in progress for another package.',
                    ]);
                }

                if ($existing->status === 'processing') {
                    throw ValidationException::withMessages([
                        'package_id' => 'A checkout is already being prepared. Please wait a moment.',
                    ]);
                }

                $mapping = $this->payment->packagePrice($package->slug, $environment);

                return $existing;
            }

            SubscriptionCheckout::query()
                ->where('user_id', $lockedUser->getKey())
                ->where('provider', 'paddle')
                ->where('environment', $environment)
                ->whereIn('status', ['processing', 'created'])
                ->where('expires_at', '<=', now())
                ->update(['status' => 'expired']);

            $mapping = $this->payment->packagePrice($package->slug, $environment);
            $idempotencyKey = (string) Str::uuid();

            return SubscriptionCheckout::query()->create([
                'user_id' => $lockedUser->getKey(),
                'subscription_package_id' => $package->getKey(),
                'provider' => 'paddle',
                'environment' => $environment,
                'provider_transaction_id' => 'local_'.$idempotencyKey,
                'idempotency_key' => $idempotencyKey,
                'provider_product_id' => $mapping->product_id,
                'provider_price_id' => $mapping->price_id,
                'amount' => $package->price,
                'currency' => $mapping->currency,
                'status' => 'processing',
                'package_snapshot' => $package->toSnapshot(),
                'expires_at' => now()->addMinutes(self::CHECKOUT_TTL_MINUTES),
            ]);
        });

        if ($checkout->status === 'created') {
            if ($checkout->checkout_url === null) {
                throw new PaddleCheckoutException('This checkout is already being prepared. Please try again shortly.');
            }

            return $this->result($checkout);
        }

        $mapping = $this->mappingOrFail($mapping);

        try {
            $this->catalog->verify($mapping);

            $customer = $this->payment->findOrCreateCustomer($lockedUser);
            $transaction = $this->payment->createTransaction($checkout, $mapping, $customer, $lockedUser);

            $checkout = DB::transaction(function () use ($checkout, $transaction, $mapping): SubscriptionCheckout {
                $lockedCheckout = SubscriptionCheckout::query()->lockForUpdate()->findOrFail($checkout->getKey());

                $lockedCheckout->forceFill([
                    'provider_transaction_id' => $transaction->id,
                    'provider_product_id' => $mapping->product_id,
                    'provider_price_id' => $mapping->price_id,
                    'amount' => $mapping->package->price,
                    'currency' => $mapping->currency,
                    'checkout_url' => $transaction->checkout?->url,
                    'status' => 'created',
                    'failure_reason' => null,
                ])->save();

                return $lockedCheckout;
            }, 3);
        } catch (Throwable $exception) {
            $this->markFailed($checkout, $exception);

            if ($exception instanceof PaddleCheckoutException) {
                throw $exception;
            }

            throw new PaddleCheckoutException(
                'We could not start the checkout. Please try again.',
                0,
                $exception
            );
        }

        return $this->result($checkout);
    }

    private function mappingOrFail(?SubscriptionPackagePrice $mapping): SubscriptionPackagePrice
    {
        if ($mapping === null) {
            throw new PaddleCheckoutException('The selected package is not available for checkout.');
        }

        return $mapping;
    }

    public function expireAbandonedCheckouts(): int
    {
        return SubscriptionCheckout::query()
            ->where('provider', 'paddle')
            ->where('status', 'processing')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => 'expired',
                'failure_reason' => 'Checkout expired before completion.',
            ]);
    }

    /**
     * @return array{checkout: SubscriptionCheckout, transaction_id: string, checkout_url: string}
     */
    private function result(SubscriptionCheckout $checkout): array
    {
        return [
            'checkout' => $checkout,
            'transaction_id' => (string) $checkout->provider_transaction_id,
            'checkout_url' => (string) $checkout->checkout_url,
        ];
    }

    private function markFailed(SubscriptionCheckout $checkout, Throwable $exception): void
    {
        $reason = $exception instanceof PaddleCheckoutException
            ? $exception->getMessage()
            : 'Checkout could not be started.';

        $checkout->forceFill([
            'status' => 'failed',
            'failure_reason' => Str::limit($reason, 250),
        ])->save();
    }
}
