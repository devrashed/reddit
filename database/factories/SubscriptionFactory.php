<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'package_id' => SubscriptionPackage::factory(),
            'status' => SubscriptionStatus::Pending,
            'starts_at' => null,
            'expires_at' => null,
            'activated_at' => null,
            'activated_by' => null,
            'admin_note' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'activated_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Expired,
            'starts_at' => now()->subDays(60),
            'expires_at' => now()->subDays(30),
            'activated_at' => now()->subDays(60),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Cancelled,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Rejected,
        ]);
    }

    public function lifetime(): static
    {
        return $this->state(fn (): array => [
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => null,
            'activated_at' => now(),
        ]);
    }
}
