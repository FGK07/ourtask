<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HabitLogStatus;
use App\Enums\HabitStatus;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use Carbon\CarbonImmutable;

class HabitAnalyticsService
{
    public function __construct(
        private readonly HabitStreakService $streakService,
    ) {}

    /**
     * Compute 4 KPI overview metrics across user's habits.
     *
     * @return array{active_count: int, completion_rate: int, current_streak: int, best_streak: int}
     */
    public function overviewStats(User $user, ?string $asOfLocalDate = null): array
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $today = $asOfLocalDate ?? CarbonImmutable::now($timezone)->toDateString();

        $allHabits = Habit::query()
            ->where('user_id', $user->id)
            ->with(['schedules', 'logs'])
            ->get();

        $activeHabits = $allHabits->filter(
            fn (Habit $h): bool => $h->status === HabitStatus::Active && ! $h->is_archived
        );

        $activeCount = $activeHabits->count();

        if ($activeHabits->isEmpty()) {
            $bestAll = (int) ($allHabits->max('best_streak') ?? 0);

            return [
                'active_count' => 0,
                'completion_rate' => 0,
                'current_streak' => 0,
                'best_streak' => $bestAll,
            ];
        }

        $rates = [];
        $currentStreaks = [];
        $bestStreaks = [];

        foreach ($activeHabits as $habit) {
            $streaks = $this->streakService->calculateStreaks($habit, $today);
            $currentStreaks[] = $streaks['current_streak'];
            $bestStreaks[] = max((int) $habit->best_streak, $streaks['best_streak']);
            $rates[] = $this->streakService->calculateCompletionRate($habit, $today);
        }

        $bestOverall = max(
            (int) ($allHabits->max('best_streak') ?? 0),
            $bestStreaks !== [] ? max($bestStreaks) : 0
        );

        return [
            'active_count' => $activeCount,
            'completion_rate' => $rates !== [] ? (int) round(array_sum($rates) / count($rates)) : 0,
            'current_streak' => $currentStreaks !== [] ? max($currentStreaks) : 0,
            'best_streak' => $bestOverall,
        ];
    }

    /**
     * Build the Monday-Sunday weekly strip for a habit in the user's local timezone.
     *
     * @return array{days: list<array<string, mixed>>, completed_count: int, scheduled_count: int}
     */
    public function weeklyStrip(Habit $habit, User $user, ?string $asOfLocalDate = null): array
    {
        $timezone = $user->timezone ?: ($habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta'));
        $today = CarbonImmutable::parse($asOfLocalDate ?? CarbonImmutable::now($timezone)->toDateString())->startOfDay();
        $weekStart = $today->startOfWeek(CarbonImmutable::MONDAY);

        $logs = $habit->relationLoaded('logs')
            ? $habit->logs->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString())
            : $habit->logs()->get()->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString());

        $days = [];
        $completedCount = 0;
        $scheduledCount = 0;

        for ($i = 0; $i < 7; $i++) {
            $cursor = $weekStart->addDays($i);
            $dateStr = $cursor->toDateString();
            $scheduled = $this->streakService->isScheduledOnDate($habit, $cursor);
            $log = $logs->get($dateStr);
            $completed = $log !== null && $log->status === HabitLogStatus::Completed;

            if ($scheduled) {
                $scheduledCount++;
            }
            if ($completed) {
                $completedCount++;
            }

            $days[] = [
                'date' => $dateStr,
                'iso_day' => $cursor->dayOfWeekIso,
                'short_label' => __('ourtask.habits.days_short.'.$cursor->dayOfWeekIso),
                'scheduled' => $scheduled,
                'completed' => $completed,
                'is_today' => $cursor->isSameDay($today),
                'is_future' => $cursor->gt($today),
            ];
        }

        return [
            'days' => $days,
            'completed_count' => $completedCount,
            'scheduled_count' => $scheduledCount,
        ];
    }

    /**
     * Build a monthly calendar heatmap grid for a specific habit.
     *
     * @return array<string, mixed>
     */
    public function monthlyHeatmap(Habit $habit, int $year, int $month, User $user): array
    {
        $timezone = $user->timezone ?: ($habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta'));
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $monthStart = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $timezone)->startOfDay();
        $daysInMonth = $monthStart->daysInMonth;
        $leadingBlanks = $monthStart->dayOfWeekIso - 1;

        $logs = $habit->relationLoaded('logs')
            ? $habit->logs->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString())
            : $habit->logs()->get()->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString());

        $cells = [];
        for ($i = 0; $i < $leadingBlanks; $i++) {
            $cells[] = null;
        }

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $cursor = $monthStart->day($day);
            $dateStr = $cursor->toDateString();
            $scheduled = $this->streakService->isScheduledOnDate($habit, $cursor);
            $log = $logs->get($dateStr);

            $state = 'off';
            if ($log !== null && $log->status === HabitLogStatus::Completed) {
                $state = 'completed';
            } elseif ($log !== null && $log->status === HabitLogStatus::Skipped) {
                $state = 'skipped';
            } elseif ($scheduled && $cursor->lt($today) && ($habit->start_date === null || $cursor->gte($habit->start_date->toImmutable()->startOfDay()))) {
                $state = 'missed';
            } elseif ($scheduled) {
                $state = 'pending';
            }

            $cells[] = [
                'day' => $day,
                'date' => $dateStr,
                'scheduled' => $scheduled,
                'state' => $state,
                'is_today' => $cursor->isSameDay($today),
                'value_completed' => $log?->value_completed,
            ];
        }

        return [
            'month_label' => $monthStart->translatedFormat('F Y'),
            'cells' => $cells,
        ];
    }

    /**
     * Build detailed analytics for a single habit (completion rate, weekly & monthly bars).
     *
     * @return array<string, mixed>
     */
    public function habitAnalytics(Habit $habit, User $user, ?string $asOfLocalDate = null): array
    {
        $timezone = $user->timezone ?: ($habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta'));
        $today = CarbonImmutable::parse($asOfLocalDate ?? CarbonImmutable::now($timezone)->toDateString())->startOfDay();

        $completionRate = $this->streakService->calculateCompletionRate($habit, $today->toDateString());
        $streaks = $this->streakService->calculateStreaks($habit, $today->toDateString());

        $logs = $habit->relationLoaded('logs')
            ? $habit->logs->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString())
            : $habit->logs()->get()->keyBy(fn (HabitLog $log): string => $log->scheduled_local_date->toDateString());

        $totalCompleted = $logs->where('status', HabitLogStatus::Completed)->count();

        // Last 4 weeks breakdown
        $weeklyBars = [];
        for ($w = 3; $w >= 0; $w--) {
            $wStart = $today->startOfWeek(CarbonImmutable::MONDAY)->subWeeks($w);
            $wEnd = $wStart->addDays(6);
            $due = 0;
            $done = 0;

            for ($c = $wStart; $c->lte($wEnd); $c = $c->addDay()) {
                if ($c->gt($today)) {
                    continue;
                }
                if ($this->streakService->isScheduledOnDate($habit, $c)) {
                    $due++;
                }
                $log = $logs->get($c->toDateString());
                if ($log !== null && $log->status === HabitLogStatus::Completed) {
                    $done++;
                }
            }

            $pct = $due > 0 ? (int) round(($done / $due) * 100) : 0;
            $weeklyBars[] = [
                'label' => $wStart->format('d M'),
                'done' => $done,
                'due' => $due,
                'pct' => $pct,
            ];
        }

        // Last 14 days history
        $history14 = $this->streakService->getCalendarHistory($habit, 14, $today->toDateString());

        return [
            'completion_rate' => $completionRate,
            'current_streak' => $streaks['current_streak'],
            'best_streak' => max((int) $habit->best_streak, $streaks['best_streak']),
            'total_completed' => $totalCompleted,
            'weekly_bars' => $weeklyBars,
            'history_14' => $history14,
        ];
    }
}
