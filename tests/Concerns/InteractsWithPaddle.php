<?php

namespace Tests\Concerns;

use App\Enums\SubscriptionBillingType;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackagePrice;

trait InteractsWithPaddle
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function configurePaddle(array $overrides = []): void
    {
        $config = [
            'environment' => 'sandbox',
            'webhook_tolerance_seconds' => 5,
            'process_webhooks_after_response' => false,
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

    /**
     * @return array{starter: SubscriptionPackage, lifetime: SubscriptionPackage}
     */
    protected function createPaddlePackages(): array
    {
        $starter = SubscriptionPackage::factory()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price' => 29,
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
        ]);

        $lifetime = SubscriptionPackage::factory()->lifetime()->create([
            'name' => 'Lifetime',
            'slug' => 'lifetime',
            'price' => 99,
        ]);

        return [
            'starter' => $starter,
            'lifetime' => $lifetime,
        ];
    }

    protected function createPaddleMapping(
        SubscriptionPackage $package,
        string $environment = 'sandbox',
        ?string $productId = null,
        ?string $priceId = null
    ): SubscriptionPackagePrice {
        return SubscriptionPackagePrice::query()->create([
            'subscription_package_id' => $package->getKey(),
            'provider' => 'paddle',
            'environment' => $environment,
            'product_id' => $productId ?? 'pro_'.$environment.'_'.$package->slug,
            'price_id' => $priceId ?? 'pri_'.$environment.'_'.$package->slug,
            'billing_type' => $package->billing_type,
            'currency' => 'USD',
            'is_active' => true,
        ]);
    }
}
