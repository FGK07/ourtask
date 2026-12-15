<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HabitLogStatus;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HabitLog>
 */
class HabitLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'habit_id' => Habit::factory(),
            'user_id' => User::factory(),
            'scheduled_local_date' => now()->toDateString(),
            'completed_at' => now(),
            'status' => HabitLogStatus::Completed,
        ];
    }
}
