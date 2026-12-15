<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\Agents\Concerns\HasOurTaskInstructions;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;
use Stringable;

#[Provider('gemini')]
#[Timeout(30)]
class DailyPlannerAgent implements Agent, HasStructuredOutput
{
    use HasOurTaskInstructions;
    use Promptable;

    public function instructions(): Stringable|string
    {
        return $this->buildBaseInstructions(
            'You are OurTask AI Daily Planner. Prioritize the user tasks from <user_context> into a realistic daily schedule fitting their stated work capacity hours.'
        );
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
            'plan_items' => $schema->array()->items(
                $schema->object([
                    'task_id' => $schema->integer()->nullable(),
                    'title' => $schema->string()->required(),
                    'time_block' => $schema->string()->required(),
                    'priority' => $schema->string()->enum(['none', 'low', 'medium', 'high'])->required(),
                    'rationale' => $schema->string()->nullable(),
                ])
            )->required(),
        ];
    }
}
