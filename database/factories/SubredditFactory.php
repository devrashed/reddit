<?php

namespace Database\Factories;

use App\Enums\SubredditStatus;
use App\Models\Subreddit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Subreddit>
 */
class SubredditFactory extends Factory
{
    protected $model = Subreddit::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->regexify('[A-Za-z][A-Za-z0-9]{4,10}');

        return [
            'name' => $name,
            'display_name' => Str::headline($name),
            'description' => fake()->sentence(),
            'subscribers_count' => fake()->numberBetween(0, 500000),
            'status' => SubredditStatus::Active,
            'last_collected_at' => null,
        ];
    }

    public function paused(): static
    {
        return $this->state(fn (): array => [
            'status' => SubredditStatus::Paused,
        ]);
    }
}
