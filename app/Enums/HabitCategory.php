<?php

declare(strict_types=1);

namespace App\Enums;

enum HabitCategory: string
{
    case PersonalGrowth = 'personal_growth';
    case HealthFitness = 'health_fitness';
    case Productivity = 'productivity';
    case Finance = 'finance';
    case Wellbeing = 'wellbeing';
    case Other = 'other';

    public function label(): string
    {
        return __('ourtask.habits.categories.'.$this->value);
    }
}
