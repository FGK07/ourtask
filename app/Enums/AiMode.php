<?php

declare(strict_types=1);

namespace App\Enums;

enum AiMode: string
{
    case DailyPlanning = 'daily_planning';
    case TaskBreakdown = 'task_breakdown';
    case ProjectPlanning = 'project_planning';
    case TaskPrioritization = 'task_prioritization';
    case HabitSuggestions = 'habit_suggestions';
    case ProductivityInsights = 'productivity_insights';
    case Chat = 'chat';

    public function label(): string
    {
        return __('ourtask.ai.modes.'.$this->value);
    }

    public function toAiFeature(): AiFeature
    {
        return match ($this) {
            self::DailyPlanning => AiFeature::DailyPlanner,
            self::TaskBreakdown => AiFeature::TaskBreakdown,
            self::ProjectPlanning, self::TaskPrioritization => AiFeature::TaskAssistant,
            self::HabitSuggestions => AiFeature::HabitCoach,
            self::ProductivityInsights => AiFeature::Insights,
            self::Chat => AiFeature::Other,
        };
    }

    public static function fromFeature(AiFeature $feature): self
    {
        return match ($feature) {
            AiFeature::DailyPlanner => self::DailyPlanning,
            AiFeature::TaskBreakdown => self::TaskBreakdown,
            AiFeature::TaskAssistant => self::TaskPrioritization,
            AiFeature::HabitCoach => self::HabitSuggestions,
            AiFeature::Insights => self::ProductivityInsights,
            AiFeature::Other => self::Chat,
        };
    }
}
