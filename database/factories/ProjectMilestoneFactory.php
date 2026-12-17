<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MilestoneStatus;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectMilestone>
 */
class ProjectMilestoneFactory extends Factory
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
            'project_id' => Project::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'due_date' => null,
            'status' => MilestoneStatus::NotStarted,
            'sort_order' => 0,
            'completed_at' => null,
        ];
    }
}
