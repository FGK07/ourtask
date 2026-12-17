<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskRecurrence: string
{
    case None = 'none';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
}
