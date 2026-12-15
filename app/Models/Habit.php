<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HabitStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\HabitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy([UserScope::class])]
#[Fillable(['name', 'description', 'status', 'start_date', 'timezone_context'])]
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
            'start_date' => 'date',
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
        return $this->status === HabitStatus::Archived;
    }
}
