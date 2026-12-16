<?php

declare(strict_types=1);

namespace App\Enums;

enum AiFeature: string
{
    case TaskAssistant = 'task_assistant';
    case TaskBreakdown = 'task_breakdown';
    case DailyPlanner = 'daily_planner';
    case Insights = 'insights';
    case HabitCoach = 'habit_coach';
    case Other = 'other';
}
