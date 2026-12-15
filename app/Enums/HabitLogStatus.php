<?php

declare(strict_types=1);

namespace App\Enums;

enum HabitLogStatus: string
{
    case Completed = 'completed';
    case Skipped = 'skipped';
}
