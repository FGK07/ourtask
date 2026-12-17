<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HabitCategory;
use App\Enums\HabitFrequency;
use App\Enums\HabitStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Carbon\CarbonInterface;
use Database\Factories\HabitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy([UserScope::class])]
#[Fillable([
    'name',
    'description',
    'category',
    'frequency',
    'schedule_days',
    'target_value',
    'target_unit',
    'status',
    'start_date',
    'timezone_context',
    'reminder_time',
    'reminder_enabled',
    'icon',
    'color',
    'notes',
    'current_streak',
    'best_streak',
    'is_archived',
    'archived_at',
])]
class Habit extends Model
{
    /** @use HasFactory<HabitFactory> */
    use BelongsToUser, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => HabitStatus::class,
            'category' => HabitCategory::class,
            'frequency' => HabitFrequency::class,
            'schedule_days' => 'array',
            'target_value' => 'integer',
            'start_date' => 'date',
            'reminder_enabled' => 'boolean',
            'current_streak' => 'integer',
            'best_streak' => 'integer',
            'is_archived' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Get all schedules for this habit ordered chronologically.
     *
     * @return HasMany<HabitSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(HabitSchedule::class)->orderBy('effective_from');
    }

    /**
     * Get the currently active schedule (without an effective_until date).
     *
     * @return HasOne<HabitSchedule, $this>
     */
    public function activeSchedule(): HasOne
    {
        return $this->hasOne(HabitSchedule::class)
            ->whereNull('effective_until')
            ->latest('effective_from');
    }

    /**
     * Get all check-in logs for this habit.
     *
     * @return HasMany<HabitLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    /**
     * Determine whether this habit is archived.
     */
    public function isArchived(): bool
    {
        return $this->status === HabitStatus::Archived || (bool) $this->is_archived;
    }

    /**
     * Determine whether the habit is scheduled on a given local date.
     */
    public function isScheduledOn(CarbonInterface $date): bool
    {
        $schedule = $this->relationLoaded('activeSchedule')
            ? $this->activeSchedule
            : $this->activeSchedule()->first();

        if ($schedule !== null) {
            return $schedule->isScheduledOn($date);
        }

        $freq = $this->frequency ?? HabitFrequency::Daily;
        if ($freq === HabitFrequency::Daily) {
            return true;
        }

        $days = array_map('intval', $this->schedule_days ?? []);
        if ($freq === HabitFrequency::Weekdays && $days === []) {
            $days = [1, 2, 3, 4, 5];
        }

        return in_array($date->dayOfWeekIso, $days, true);
    }
}
