<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CalendarEventCategory;
use App\Models\CalendarEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarEvent>
 */
class CalendarEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->setTime(10, 0);

        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'category' => CalendarEventCategory::Event,
            'start_at' => $start,
            'end_at' => $start->copy()->addHour(),
            'is_all_day' => false,
            'location' => null,
            'color' => '#7655D9',
            'recurrence_rule' => null,
            'recurrence_end_date' => null,
            'reminder_minutes_before' => 15,
            'is_completed' => false,
            'completed_at' => null,
        ];
    }
}
