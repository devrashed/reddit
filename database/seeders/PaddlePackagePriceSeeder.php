<?php

namespace Database\Seeders;

use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackagePrice;
use Illuminate\Database\Seeder;

class PaddlePackagePriceSeeder extends Seeder
{
    /**
     * Seed environment-specific Paddle product/price mappings for known packages.
     *
     * Missing environment IDs are skipped. This is intentional so sandbox can
     * be configured before live credentials are added.
     */
    public function run(): void
    {
        foreach (['sandbox', 'live'] as $environment) {
            $settings = (array) config("paddle.environments.{$environment}", []);
            $products = (array) ($settings['products'] ?? []);
            $prices = (array) ($settings['prices'] ?? []);

            foreach ($prices as $packageSlug => $priceId) {
                $productId = $products[$packageSlug] ?? null;

                if (! is_string($productId) || trim($productId) === '') {
                    continue;
                }

                if (! is_string($priceId) || trim($priceId) === '') {
                    continue;
                }

                $package = SubscriptionPackage::query()
                    ->where('slug', $packageSlug)
                    ->first();

                if ($package === null) {
                    continue;
                }

                SubscriptionPackagePrice::query()->updateOrCreate(
                    [
                        'subscription_package_id' => $package->id,
                        'provider' => 'paddle',
                        'environment' => $environment,
                    ],
                    [
                        'product_id' => $productId,
                        'price_id' => $priceId,
                        'billing_type' => $package->billing_type->value,
                        'currency' => 'USD',
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
