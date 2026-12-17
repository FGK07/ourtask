<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InboxItemStatus;
use App\Enums\TaskPriority;
use App\Models\InboxItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InboxItem>
 */
class InboxItemFactory extends Factory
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
            'title' => fake()->sentence(4),
            'description' => null,
            'notes' => null,
            'due_date' => null,
            'priority' => TaskPriority::None,
            'labels' => [],
            'subtasks' => [],
            'status' => InboxItemStatus::Unprocessed,
            'converted_task_id' => null,
            'converted_at' => null,
            'archived_at' => null,
        ];
    }
}
