<?php

declare(strict_types=1);

namespace App\Enums;

enum HabitStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
