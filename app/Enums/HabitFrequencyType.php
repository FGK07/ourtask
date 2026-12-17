<?php

declare(strict_types=1);

namespace App\Enums;

enum HabitFrequencyType: string
{
    case Daily = 'daily';
    case Weekdays = 'weekdays';
    case Weekly = 'weekly';
    case Custom = 'custom';
}
