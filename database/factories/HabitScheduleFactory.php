<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HabitFrequencyType;
use App\Models\Habit;
use App\Models\HabitSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HabitSchedule>
 */
class HabitScheduleFactory extends Factory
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
            'frequency_type' => HabitFrequencyType::Daily,
            'weekdays' => null,
            'effective_from' => now()->toDateString(),
            'effective_until' => null,
        ];
    }

    /**
     * Indicate a weekday-specific schedule (ISO-8601 1..7).
     *
     * @param  array<int, int>  $weekdays
     */
    public function weekdays(array $weekdays = [1, 2, 3, 4, 5]): static
    {
        return $this->state(fn (array $attributes): array => [
            'frequency_type' => HabitFrequencyType::Weekdays,
            'weekdays' => $weekdays,
        ]);
    }
}
