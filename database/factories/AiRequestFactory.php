<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AiRequestStatus;
use App\Models\AiRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRequest>
 */
class AiRequestFactory extends Factory
{
    protected $model = AiRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'feature_key' => 'task_assistant',
            'status' => AiRequestStatus::Success,
            'latency_ms' => fake()->numberBetween(100, 1200),
            'prompt_tokens' => 120,
            'completion_tokens' => 80,
            'error_code' => null,
            'created_at' => now(),
        ];
    }
}
