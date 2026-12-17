<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CalendarEventCategory;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\CalendarEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([UserScope::class])]
#[Fillable([
    'title',
    'description',
    'category',
    'start_at',
    'end_at',
    'is_all_day',
    'location',
    'color',
    'recurrence_rule',
    'recurrence_end_date',
    'reminder_minutes_before',
    'is_completed',
    'completed_at',
])]
class CalendarEvent extends Model
{
    /** @use HasFactory<CalendarEventFactory> */
    use BelongsToUser, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => CalendarEventCategory::class,
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_all_day' => 'boolean',
            'recurrence_end_date' => 'date',
            'reminder_minutes_before' => 'integer',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }
}
