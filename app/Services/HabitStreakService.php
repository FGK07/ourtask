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

class HabitStreakService
{
    /**
     * Idempotently record a habit check-in for the user's local date.
     */
    public function checkIn(
        Habit $habit,
        User $user,
        ?string $scheduledLocalDate = null,
        HabitLogStatus $status = HabitLogStatus::Completed,
    ): HabitLog {
        $timezone = $user->timezone ?: ($habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta'));
        $localDate = $scheduledLocalDate ?? CarbonImmutable::now($timezone)->toDateString();

        $existing = HabitLog::withoutGlobalScopes()
            ->where('habit_id', $habit->id)
            ->whereDate('scheduled_local_date', $localDate)
            ->first();

        if ($existing !== null) {
            $existing->status = $status;
            $existing->completed_at = now();
            $existing->save();

            return $existing->refresh();
        }

        $log = new HabitLog([
            'habit_id' => $habit->id,
            'scheduled_local_date' => $localDate,
            'status' => $status,
            'completed_at' => now(),
        ]);
        $log->user_id = $user->id;
        $log->save();

        return $log->refresh();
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
            return ['current_streak' => 0, 'best_streak' => 0];
        }

        $runningStreak = 0;
        $bestStreak = 0;

        for ($cursor = $startDate; $cursor->lte($today); $cursor = $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            $schedule = $this->resolveScheduleForDate($schedules, $cursor);
            $isScheduled = $schedule?->isScheduledOn($cursor) ?? false;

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
                'scheduled' => $schedule?->isScheduledOn($cursor) ?? false,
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

        return $schedules
            ->filter(function (HabitSchedule $schedule) use ($dateStr): bool {
                $from = $schedule->effective_from->toDateString();
                $until = $schedule->effective_until?->toDateString();

                return $from <= $dateStr && ($until === null || $until >= $dateStr);
            })
            ->sortByDesc(fn (HabitSchedule $schedule): string => $schedule->effective_from->toDateString())
            ->first();
    }
}
