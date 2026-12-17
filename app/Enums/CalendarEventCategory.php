<?php

declare(strict_types=1);

namespace App\Enums;

enum CalendarEventCategory: string
{
    case Event = 'event';
    case Meeting = 'meeting';
    case Personal = 'personal';
    case Work = 'work';
    case Reminder = 'reminder';
    case Other = 'other';

    public function label(): string
    {
        return __('ourtask.calendar.event_categories.'.$this->value);
    }
}
