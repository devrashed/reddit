<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'usertype' => 'User',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Build the model without applying mass-assignment guards.
     *
     * Factory states intentionally include server-managed attributes such as
     * usertype; explicit guard bypass keeps test fixtures faithful.
     */
    public function newModel(array $attributes = [])
    {
        $user = new User;

        $user->forceFill($attributes);

        return $user;
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
