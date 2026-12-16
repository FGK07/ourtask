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
class HabitCoachAgent implements Agent, HasStructuredOutput
{
    use HasOurTaskInstructions;
    use Promptable;

    public function instructions(): Stringable|string
    {
        return $this->buildBaseInstructions(
            'You are OurTask AI Habit Coach. Review the active habits and streak summary in <user_context> with a supportive, non-judgmental tone. Provide streak/consistency reflection in "summary", practical routine-building tips in "coaching_tips", and optional new habit target suggestions in "suggested_habits".'
        );
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
            'coaching_tips' => $schema->array()->items($schema->string())->required(),
            'suggested_habits' => $schema->array()->items(
                $schema->object([
                    'name' => $schema->string()->required(),
                    'description' => $schema->string()->nullable(),
                    'frequency_type' => $schema->string()->enum(['daily', 'weekdays'])->required(),
                ])
            )->required(),
        ];
    }
}
