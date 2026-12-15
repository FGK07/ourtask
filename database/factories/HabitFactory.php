<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HabitStatus;
use App\Models\Habit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Habit>
 */
class HabitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'status' => HabitStatus::Active,
            'start_date' => now()->toDateString(),
            'timezone_context' => 'Asia/Jakarta',
        ];
    }

    /**
     * Indicate that the habit is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => HabitStatus::Archived,
        ]);
    }
}
