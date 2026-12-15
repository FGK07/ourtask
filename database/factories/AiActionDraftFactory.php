<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AiDraftStatus;
use App\Models\AiActionDraft;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiActionDraft>
 */
class AiActionDraftFactory extends Factory
{
    protected $model = AiActionDraft::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'feature_key' => 'task_assistant',
            'proposed_payload' => [
                'summary' => 'Suggested tasks',
                'tasks' => [
                    [
                        'title' => fake()->sentence(3),
                        'description' => fake()->sentence(),
                        'priority' => 'medium',
                        'due_date' => now()->toDateString(),
                        'project_id' => null,
                    ],
                ],
            ],
            'status' => AiDraftStatus::Pending,
            'resulting_entity_ids' => null,
            'expires_at' => now()->addHours(24),
        ];
    }
}
