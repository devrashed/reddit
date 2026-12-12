<?php

namespace Database\Seeders;

use App\Enums\SubscriptionBillingType;
use App\Models\SubscriptionPackage;
use Illuminate\Database\Seeder;

class SubscriptionPackageSeeder extends Seeder
{
    /**
     * Seed the initial subscription packages.
     */
    public function run(): void
    {
        $packages = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'price' => 29.00,
                'billing_type' => SubscriptionBillingType::Monthly->value,
                'duration_days' => 30,
                'description' => 'Monthly access to the Unique Biz Idea research workspace.',
                'features' => [
                    'Access to the platform.',
                    'Community Opportunity Discovery.',
                    'AI Pain Point Analysis.',
                    'Business Opportunity Reports.',
                    'Standard Dashboard Access.',
                ],
                'is_featured' => false,
                'badge' => null,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Lifetime',
                'slug' => 'lifetime',
                'price' => 99.00,
                'billing_type' => SubscriptionBillingType::OneTime->value,
                'duration_days' => null,
                'description' => 'One-time payment for lifetime access to Unique Biz Idea.',
                'features' => [
                    'Lifetime platform access.',
                    'Community Opportunity Discovery.',
                    'AI Pain Point Analysis.',
                    'Business Opportunity Reports.',
                    'Standard Dashboard Access.',
                ],
                'is_featured' => true,
                'badge' => 'Best value',
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($packages as $package) {
            SubscriptionPackage::query()->firstOrCreate(
                ['slug' => $package['slug']],
                $package
            );
        }
    }
}
