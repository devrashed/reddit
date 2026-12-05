<?php

namespace Database\Factories;

use App\Enums\SubscriptionBillingType;
use App\Models\SubscriptionPackage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SubscriptionPackage>
 */
class SubscriptionPackageFactory extends Factory
{
    protected $model = SubscriptionPackage::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'price' => fake()->randomFloat(2, 9, 199),
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
            'description' => fake()->sentence(),
            'features' => [fake()->sentence()],
            'is_featured' => false,
            'badge' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function lifetime(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_type' => SubscriptionBillingType::OneTime,
            'duration_days' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
