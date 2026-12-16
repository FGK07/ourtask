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
class TaskAssistantAgent implements Agent, HasStructuredOutput
{
    use HasOurTaskInstructions;
    use Promptable;

    public function instructions(): Stringable|string
    {
        return $this->buildBaseInstructions(
            'You are OurTask AI Task Assistant. Convert the user request into structured, actionable task drafts. Only assign a project_id if it matches an active project id provided in <user_context>; otherwise set project_id to null.'
        );
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
            'tasks' => $schema->array()->items(
                $schema->object([
                    'title' => $schema->string()->required(),
                    'description' => $schema->string()->nullable(),
                    'priority' => $schema->string()->enum(['none', 'low', 'medium', 'high'])->required(),
                    'due_date' => $schema->string()->nullable(),
                    'project_id' => $schema->integer()->nullable(),
                ])
            )->required(),
        ];
    }
}
