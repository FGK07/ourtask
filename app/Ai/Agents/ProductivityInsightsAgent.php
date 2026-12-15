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
class ProductivityInsightsAgent implements Agent, HasStructuredOutput
{
    use HasOurTaskInstructions;
    use Promptable;

    public function instructions(): Stringable|string
    {
        return $this->buildBaseInstructions(
            'You are OurTask AI Productivity Insights Analyst. Analyze the minimal productivity metrics and date range provided in <user_context> to give concise highlights, actionable recommendations, and optional follow-up task drafts.'
        );
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
            'highlights' => $schema->array()->items($schema->string())->required(),
            'recommendations' => $schema->array()->items($schema->string())->required(),
            'suggested_tasks' => $schema->array()->items(
                $schema->object([
                    'title' => $schema->string()->required(),
                    'priority' => $schema->string()->enum(['none', 'low', 'medium', 'high'])->required(),
                ])
            )->required(),
        ];
    }
}
