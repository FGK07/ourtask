<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HabitCategory;
use App\Enums\HabitFrequency;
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
            'category' => HabitCategory::PersonalGrowth,
            'frequency' => HabitFrequency::Daily,
            'schedule_days' => null,
            'target_value' => 1,
            'target_unit' => null,
            'status' => HabitStatus::Active,
            'start_date' => now()->toDateString(),
            'timezone_context' => 'Asia/Jakarta',
            'reminder_time' => null,
            'reminder_enabled' => false,
            'icon' => 'check_circle',
            'color' => '#7655D9',
            'notes' => null,
            'current_streak' => 0,
            'best_streak' => 0,
            'is_archived' => false,
            'archived_at' => null,
        ];
    }

    /**
     * Indicate that the habit is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => HabitStatus::Archived,
            'is_archived' => true,
            'archived_at' => now(),
        ]);
    }
}
