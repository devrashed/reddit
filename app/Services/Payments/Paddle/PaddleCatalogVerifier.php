<?php

namespace App\Services\Payments\Paddle;

use App\Enums\SubscriptionBillingType;
use App\Models\SubscriptionPackagePrice;
use App\Services\Payments\Paddle\Exceptions\PaddleCheckoutException;
use Paddle\SDK\Entities\Price;
use Paddle\SDK\Entities\Product;
use Paddle\SDK\Entities\Shared\Interval;
use Throwable;

class PaddleCatalogVerifier
{
    public function __construct(
        private readonly PaddleClientFactory $clientFactory,
        private readonly PaddleConfig $config
    ) {}

    public function verify(SubscriptionPackagePrice $mapping): void
    {
        $this->config->assertSandbox();

        try {
            $mapping->refresh();
            $mapping->loadMissing('package');

            $client = $this->clientFactory->make();
            $price = $client->prices->get($mapping->price_id);
            $product = $client->products->get($mapping->product_id);
        } catch (Throwable $exception) {
            throw new PaddleCheckoutException(
                'The selected package could not be verified with Paddle.',
                0,
                $exception
            );
        }

        $this->assertMapping($mapping, $price, $product);
    }

    public function assertMapping(
        SubscriptionPackagePrice $mapping,
        Price $price,
        Product $product
    ): void {
        $mapping->loadMissing('package');

        if ($mapping->package === null) {
            throw $this->invalidMapping();
        }

        if (! $mapping->is_active || $mapping->provider !== 'paddle') {
            throw $this->invalidMapping();
        }

        if ($mapping->environment !== $this->config->environment()) {
            throw $this->invalidMapping();
        }

        if ($price->id !== $mapping->price_id || $price->productId !== $mapping->product_id) {
            throw $this->invalidMapping();
        }

        if ($product->id !== $mapping->product_id) {
            throw $this->invalidMapping();
        }

        if ($price->status->getValue() !== 'active' || $product->status->getValue() !== 'active') {
            throw $this->invalidMapping();
        }

        if ($price->unitPrice->currencyCode?->getValue() !== 'USD' || $mapping->currency !== 'USD') {
            throw $this->invalidMapping();
        }

        if ((int) $price->unitPrice->amount !== $this->expectedAmountInCents($mapping)) {
            throw $this->invalidMapping();
        }

        if ($price->quantity->minimum > 1 || $price->quantity->maximum < 1) {
            throw $this->invalidMapping();
        }

        if ($mapping->billing_type === SubscriptionBillingType::Monthly) {
            if (
                $price->billingCycle === null
                || $price->billingCycle->interval->getValue() !== Interval::Month()->getValue()
                || $price->billingCycle->frequency !== 1
            ) {
                throw $this->invalidMapping();
            }

            return;
        }

        if ($mapping->billing_type === SubscriptionBillingType::OneTime) {
            if ($price->billingCycle !== null) {
                throw $this->invalidMapping();
            }

            return;
        }

        throw $this->invalidMapping();
    }

    private function expectedAmountInCents(SubscriptionPackagePrice $mapping): int
    {
        return (int) round((float) $mapping->package->price * 100);
    }

    private function invalidMapping(): PaddleCheckoutException
    {
        return new PaddleCheckoutException('The selected package is not available for checkout.');
    }
}
