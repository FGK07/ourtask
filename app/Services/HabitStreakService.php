<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HabitLogStatus;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\HabitSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class HabitStreakService
{
    /**
     * Idempotently record a habit check-in for the user's local date.
     *
     * @throws ValidationException
     */
    public function checkIn(
        Habit $habit,
        User $user,
        ?string $scheduledLocalDate = null,
        HabitLogStatus $status = HabitLogStatus::Completed,
        ?int $valueCompleted = null,
        ?string $notes = null,
        bool $enforceSchedule = true,
    ): HabitLog {
        $timezone = $user->timezone ?: ($habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta'));
        $localDate = $scheduledLocalDate ?? CarbonImmutable::now($timezone)->toDateString();
        $dateObj = CarbonImmutable::parse($localDate, $timezone)->startOfDay();

        if ($enforceSchedule && ! $this->isScheduledOnDate($habit, $dateObj)) {
            throw ValidationException::withMessages([
                'scheduled_local_date' => __('ourtask.habits.off_schedule_error'),
            ]);
        }

        $existing = HabitLog::withoutGlobalScopes()
            ->where('habit_id', $habit->id)
            ->whereDate('scheduled_local_date', $localDate)
            ->first();

        if ($existing !== null) {
            $existing->status = $status;
            $existing->completed_at = now();
            if ($valueCompleted !== null) {
                $existing->value_completed = $valueCompleted;
            }
            if ($notes !== null) {
                $existing->notes = $notes;
            }
            $existing->save();

            $this->syncHabitStreaks($habit, CarbonImmutable::now($timezone)->toDateString());

            return $existing->refresh();
        }

        $log = new HabitLog([
            'habit_id' => $habit->id,
            'scheduled_local_date' => $localDate,
            'status' => $status,
            'value_completed' => $valueCompleted ?? $habit->target_value ?? 1,
            'notes' => $notes,
            'completed_at' => now(),
        ]);
        $log->user_id = $user->id;
        $log->save();

        $this->syncHabitStreaks($habit, CarbonImmutable::now($timezone)->toDateString());

        return $log->refresh();
    }

    /**
     * Remove a check-in log for a specific local date (toggle off).
     */
    public function uncheckIn(Habit $habit, User $user, ?string $scheduledLocalDate = null): void
    {
        $timezone = $user->timezone ?: ($habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta'));
        $localDate = $scheduledLocalDate ?? CarbonImmutable::now($timezone)->toDateString();

        HabitLog::withoutGlobalScopes()
            ->where('habit_id', $habit->id)
            ->whereDate('scheduled_local_date', $localDate)
            ->delete();

        $this->syncHabitStreaks($habit, CarbonImmutable::now($timezone)->toDateString());
    }

    /**
     * Determine whether a habit is scheduled on a given date using its effective schedule.
     */
    public function isScheduledOnDate(Habit $habit, CarbonImmutable $date): bool
    {
        $schedules = $habit->relationLoaded('schedules')
            ? $habit->schedules->sortBy('effective_from')->values()
            : $habit->schedules()->orderBy('effective_from')->get();

        if ($schedules->isNotEmpty()) {
            $schedule = $this->resolveScheduleForDate($schedules, $date);

            if ($schedule !== null) {
                return $schedule->isScheduledOn($date);
            }
        }

        return $habit->isScheduledOn($date);
    }

    /**
     * Persist calculated current_streak and preserve best_streak on the habit model.
     *
     * @return array{current_streak: int, best_streak: int}
     */
    public function syncHabitStreaks(Habit $habit, ?string $asOfLocalDate = null): array
    {
        $habit->unsetRelation('logs');
        $streaks = $this->calculateStreaks($habit, $asOfLocalDate);

        $habit->current_streak = $streaks['current_streak'];
        $habit->best_streak = max((int) $habit->best_streak, $streaks['best_streak']);
        $habit->save();

        return [
            'current_streak' => (int) $habit->current_streak,
            'best_streak' => (int) $habit->best_streak,
        ];
    }

    /**
     * Calculate current_streak and best_streak based on effective schedules for each date.
     *
     * @return array{current_streak: int, best_streak: int}
     */
    public function calculateStreaks(Habit $habit, ?string $asOfLocalDate = null): array
    {
        $timezone = $habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta');
        $today = CarbonImmutable::parse($asOfLocalDate ?? CarbonImmutable::now($timezone)->toDateString())->startOfDay();

        $schedules = $habit->relationLoaded('schedules')
            ? $habit->schedules->sortBy('effective_from')->values()
            : $habit->schedules()->orderBy('effective_from')->get();

        $logs = $habit->relationLoaded('logs')
            ? $habit->logs->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString())
            : $habit->logs()->get()->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString());

        $startDate = $habit->start_date?->toImmutable()->startOfDay() ?? $today;

        if ($logs->isNotEmpty()) {
            $earliestLogDate = CarbonImmutable::parse((string) $logs->keys()->sort()->first())->startOfDay();
            if ($earliestLogDate->lt($startDate)) {
                $startDate = $earliestLogDate;
            }
        }

        if ($startDate->gt($today)) {
            return [
                'current_streak' => 0,
                'best_streak' => (int) ($habit->best_streak ?? 0),
            ];
        }

        $runningStreak = 0;
        $bestStreak = (int) ($habit->best_streak ?? 0);

        for ($cursor = $startDate; $cursor->lte($today); $cursor = $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            $schedule = $this->resolveScheduleForDate($schedules, $cursor);
            $isScheduled = $schedule !== null
                ? $schedule->isScheduledOn($cursor)
                : $habit->isScheduledOn($cursor);

            /** @var HabitLog|null $log */
            $log = $logs->get($dateStr);

            if ($log !== null && $log->status === HabitLogStatus::Completed) {
                $runningStreak++;
                $bestStreak = max($bestStreak, $runningStreak);

                continue;
            }

            if (! $isScheduled) {
                // Unscheduled days do not break the streak
                continue;
            }

            // Today is still pending if not checked in yet
            if ($cursor->lt($today)) {
                $runningStreak = 0;
            }
        }

        return [
            'current_streak' => $runningStreak,
            'best_streak' => $bestStreak,
        ];
    }

    /**
     * Calculate completion rate percentage based on scheduled dates due since start_date.
     */
    public function calculateCompletionRate(Habit $habit, ?string $asOfLocalDate = null): int
    {
        $timezone = $habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta');
        $today = CarbonImmutable::parse($asOfLocalDate ?? CarbonImmutable::now($timezone)->toDateString())->startOfDay();
        $startDate = $habit->start_date?->toImmutable()->startOfDay() ?? $today;

        if ($startDate->gt($today)) {
            return 0;
        }

        $schedules = $habit->relationLoaded('schedules')
            ? $habit->schedules->sortBy('effective_from')->values()
            : $habit->schedules()->orderBy('effective_from')->get();

        $logs = $habit->relationLoaded('logs')
            ? $habit->logs->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString())
            : $habit->logs()->get()->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString());

        $dueCount = 0;
        $completedCount = 0;

        for ($cursor = $startDate; $cursor->lte($today); $cursor = $cursor->addDay()) {
            $schedule = $this->resolveScheduleForDate($schedules, $cursor);
            $isScheduled = $schedule !== null
                ? $schedule->isScheduledOn($cursor)
                : $habit->isScheduledOn($cursor);

            if (! $isScheduled) {
                continue;
            }

            $dueCount++;
            $log = $logs->get($cursor->toDateString());
            if ($log !== null && $log->status === HabitLogStatus::Completed) {
                $completedCount++;
            }
        }

        if ($dueCount === 0) {
            return 0;
        }

        return (int) round(($completedCount / $dueCount) * 100);
    }

    /**
     * Build calendar history for the past N days up to the given local date.
     *
     * @return list<array{date: string, scheduled: bool, status: string|null}>
     */
    public function getCalendarHistory(Habit $habit, int $days = 30, ?string $asOfLocalDate = null): array
    {
        $timezone = $habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta');
        $today = CarbonImmutable::parse($asOfLocalDate ?? CarbonImmutable::now($timezone)->toDateString())->startOfDay();
        $from = $today->subDays(max(0, $days - 1));

        $schedules = $habit->relationLoaded('schedules')
            ? $habit->schedules->sortBy('effective_from')->values()
            : $habit->schedules()->orderBy('effective_from')->get();

        $logs = $habit->relationLoaded('logs')
            ? $habit->logs->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString())
            : $habit->logs()->get()->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString());

        $history = [];

        for ($cursor = $from; $cursor->lte($today); $cursor = $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            $schedule = $this->resolveScheduleForDate($schedules, $cursor);
            /** @var HabitLog|null $log */
            $log = $logs->get($dateStr);

            $history[] = [
                'date' => $dateStr,
                'scheduled' => $schedule !== null
                    ? $schedule->isScheduledOn($cursor)
                    : $habit->isScheduledOn($cursor),
                'status' => $log?->status->value,
            ];
        }

        return $history;
    }

    /**
     * Find the schedule effective on a given local date.
     *
     * @param  Collection<int, HabitSchedule>  $schedules
     */
    private function resolveScheduleForDate(Collection $schedules, CarbonImmutable $date): ?HabitSchedule
    {
        $dateStr = $date->toDateString();

        return $schedules->last(function (HabitSchedule $schedule) use ($dateStr): bool {
            $from = $schedule->effective_from->toDateString();
            $until = $schedule->effective_until?->toDateString();

            return $from <= $dateStr && ($until === null || $until >= $dateStr);
        });
    }
}
