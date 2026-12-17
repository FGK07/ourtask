<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\HabitFrequencyType;
use Carbon\CarbonInterface;
use Database\Factories\HabitScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['habit_id', 'frequency_type', 'weekdays', 'effective_from', 'effective_until'])]
class HabitSchedule extends Model
{
    /** @use HasFactory<HabitScheduleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'frequency_type' => HabitFrequencyType::class,
            'weekdays' => 'array',
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }

    /**
     * Get the habit that owns this schedule.
     *
     * @return BelongsTo<Habit, $this>
     */
    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }

    /**
     * Determine whether the habit is scheduled on the given local date.
     */
    public function isScheduledOn(CarbonInterface $date): bool
    {
        if ($this->frequency_type === HabitFrequencyType::Daily) {
            return true;
        }

        $weekdays = array_map('intval', $this->weekdays ?? []);
        if ($this->frequency_type === HabitFrequencyType::Weekdays && $weekdays === []) {
            $weekdays = [1, 2, 3, 4, 5];
        }

        return in_array($date->dayOfWeekIso, $weekdays, true);
    }
}
