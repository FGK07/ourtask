<?php

declare(strict_types=1);

namespace App\Enums;

enum HabitFrequency: string
{
    case Daily = 'daily';
    case Weekdays = 'weekdays';
    case Weekly = 'weekly';
    case Custom = 'custom';

    public function label(): string
    {
        return __('ourtask.habits.frequencies.'.$this->value);
    }
}
