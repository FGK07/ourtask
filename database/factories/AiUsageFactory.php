<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserPlan;
use App\Models\AiUsage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiUsage>
 */
class AiUsageFactory extends Factory
{
    protected $model = AiUsage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'plan_snapshot' => UserPlan::Free,
            'feature_key' => 'task_assistant',
            'units_used' => 1,
            'provider' => 'gemini',
            'model' => 'gemini-2.5-flash',
            'reset_period' => now()->toDateString(),
        ];
    }
}
