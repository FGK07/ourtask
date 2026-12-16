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
#[Timeout(60)]
class TaskBreakdownAgent implements Agent, HasStructuredOutput
{
    use HasOurTaskInstructions;
    use Promptable;

    public function instructions(): Stringable|string
    {
        return $this->buildBaseInstructions(
            'You are OurTask AI Task Breakdown Assistant. Break down the target task in <user_context> into clear, concrete 1-level subtasks (maximum 1 level deep, no nested sub-subtasks).'
        );
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
            'subtasks' => $schema->array()->items(
                $schema->object([
                    'title' => $schema->string()->required(),
                    'description' => $schema->string()->nullable(),
                    'priority' => $schema->string()->enum(['none', 'low', 'medium', 'high'])->required(),
                    'due_date' => $schema->string()->nullable(),
                ])
            )->required(),
        ];
    }
}
