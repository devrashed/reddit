<?php

namespace App\Services\Payments\Paddle;

use App\Models\BillingCustomer;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackagePrice;
use App\Models\User;
use App\Services\Payments\Paddle\Exceptions\PaddleCheckoutException;
use App\Services\Payments\Paddle\Exceptions\PaddleConfigurationException;
use Paddle\SDK\Client;
use Paddle\SDK\Entities\Shared\CurrencyCode;
use Paddle\SDK\Entities\Shared\CustomData;
use Paddle\SDK\Entities\Transaction;
use Paddle\SDK\Resources\Customers\Operations\CreateCustomer;
use Paddle\SDK\Resources\Transactions\Operations\Create\TransactionCreateItem;
use Paddle\SDK\Resources\Transactions\Operations\CreateTransaction;
use Throwable;

class PaddlePaymentService
{
    public function __construct(
        private readonly PaddleClientFactory $clientFactory,
        private readonly PaddleConfig $config
    ) {}

    public function client(): Client
    {
        return $this->clientFactory->make();
    }

    public function environment(): string
    {
        return $this->config->environment();
    }

    public function packagePrice(
        string $packageSlug,
        ?string $environment = null
    ): SubscriptionPackagePrice {
        $environment ??= $this->config->environment();

        $prices = SubscriptionPackagePrice::query()
            ->with('package')
            ->where('provider', 'paddle')
            ->where('environment', $environment)
            ->where('is_active', true)
            ->whereHas('package', fn ($query) => $query->where('slug', $packageSlug))
            ->get();

        if ($prices->count() !== 1) {
            throw new PaddleConfigurationException(
                "Expected exactly one active Paddle price mapping for package [{$packageSlug}] in [{$environment}]."
            );
        }

        return $prices->first();
    }

    public function findOrCreateCustomer(User $user): BillingCustomer
    {
        $environment = $this->config->environment();

        $customer = BillingCustomer::query()
            ->where('user_id', $user->getKey())
            ->where('provider', 'paddle')
            ->where('environment', $environment)
            ->first();

        if ($customer !== null) {
            return $customer;
        }

        try {
            $paddleCustomer = $this->client()->customers->create(new CreateCustomer(
                email: $user->email,
                name: $user->name,
                customData: new CustomData(['user_id' => (string) $user->getKey()]),
            ));
        } catch (Throwable $exception) {
            throw new PaddleCheckoutException(
                'We could not prepare your billing profile. Please try again.',
                0,
                $exception
            );
        }

        return BillingCustomer::query()->firstOrCreate(
            [
                'user_id' => $user->getKey(),
                'provider' => 'paddle',
                'environment' => $environment,
            ],
            [
                'provider_customer_id' => $paddleCustomer->id,
            ]
        );
    }

    public function buildTransactionOperation(
        SubscriptionCheckout $checkout,
        SubscriptionPackagePrice $mapping,
        BillingCustomer $customer,
        User $user
    ): CreateTransaction {
        return new CreateTransaction(
            items: [
                new TransactionCreateItem(
                    priceId: $mapping->price_id,
                    quantity: 1,
                ),
            ],
            customerId: $customer->provider_customer_id,
            customData: new CustomData([
                'user_id' => (string) $user->getKey(),
                'checkout_id' => (string) $checkout->getKey(),
                'checkout_reference' => (string) $checkout->idempotency_key,
                'package_id' => (string) $mapping->subscription_package_id,
                'environment' => $this->config->environment(),
            ]),
            currencyCode: CurrencyCode::USD(),
        );
    }

    public function createTransaction(
        SubscriptionCheckout $checkout,
        SubscriptionPackagePrice $mapping,
        BillingCustomer $customer,
        User $user
    ): Transaction {
        try {
            $transaction = $this->client()->transactions->create(
                $this->buildTransactionOperation($checkout, $mapping, $customer, $user)
            );
        } catch (Throwable $exception) {
            throw new PaddleCheckoutException(
                'We could not start the checkout. Please try again.',
                0,
                $exception
            );
        }

        if ($transaction->checkout?->url === null) {
            throw new PaddleCheckoutException('Paddle did not return a checkout URL.');
        }

        return $transaction;
    }
}
