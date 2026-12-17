<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HabitLogStatus;
use App\Enums\HabitStatus;
use App\Enums\InboxItemStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\CalendarEvent;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\InboxItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ReportAnalyticsService
{
    public function __construct(
        private readonly HabitStreakService $streakService,
    ) {}

    /**
     * Compute period start/end and equal-duration previous period bounds in user's timezone.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable, prevStart: CarbonImmutable, prevEnd: CarbonImmutable, label: string}
     */
    public function periodBounds(
        string $timeframe,
        CarbonImmutable $nowLocal,
        int $periodOffset = 0,
        ?string $customStart = null,
        ?string $customEnd = null,
    ): array {
        if ($timeframe === 'custom' && $customStart && $customEnd) {
            $s = CarbonImmutable::parse($customStart, $nowLocal->getTimezone())->startOfDay();
            $e = CarbonImmutable::parse($customEnd, $nowLocal->getTimezone())->endOfDay();
            if ($e->lt($s)) {
                [$s, $e] = [$e->startOfDay(), $s->endOfDay()];
            }
            $days = max(1, (int) $s->diffInDays($e) + 1);
            $prevEnd = $s->subDay()->endOfDay();
            $prevStart = $prevEnd->subDays($days - 1)->startOfDay();

            return [
                'start' => $s,
                'end' => $e,
                'prevStart' => $prevStart,
                'prevEnd' => $prevEnd,
                'label' => $s->translatedFormat('d M').' – '.$e->translatedFormat('d M Y'),
            ];
        }

        if ($timeframe === 'month') {
            $anchor = $nowLocal->addMonths($periodOffset);
            $start = $anchor->startOfMonth()->startOfDay();
            $end = $anchor->endOfMonth()->endOfDay();
            $days = max(1, (int) $start->diffInDays($end) + 1);
            $prevEnd = $start->subDay()->endOfDay();
            $prevStart = $prevEnd->subDays($days - 1)->startOfDay();

            return [
                'start' => $start,
                'end' => $end,
                'prevStart' => $prevStart,
                'prevEnd' => $prevEnd,
                'label' => $start->translatedFormat('F Y'),
            ];
        }

        if ($timeframe === 'quarter') {
            $anchor = $nowLocal->addQuarters($periodOffset);
            $start = $anchor->startOfQuarter()->startOfDay();
            $end = $anchor->endOfQuarter()->endOfDay();
            $days = max(1, (int) $start->diffInDays($end) + 1);
            $prevEnd = $start->subDay()->endOfDay();
            $prevStart = $prevEnd->subDays($days - 1)->startOfDay();

            return [
                'start' => $start,
                'end' => $end,
                'prevStart' => $prevStart,
                'prevEnd' => $prevEnd,
                'label' => 'Q'.$start->quarter.' '.$start->year,
            ];
        }

        if ($timeframe === 'year') {
            $anchor = $nowLocal->addYears($periodOffset);
            $start = $anchor->startOfYear()->startOfDay();
            $end = $anchor->endOfYear()->endOfDay();
            $days = max(1, (int) $start->diffInDays($end) + 1);
            $prevEnd = $start->subDay()->endOfDay();
            $prevStart = $prevEnd->subDays($days - 1)->startOfDay();

            return [
                'start' => $start,
                'end' => $end,
                'prevStart' => $prevStart,
                'prevEnd' => $prevEnd,
                'label' => (string) $start->year,
            ];
        }

        // Default: week (Mon-Sun)
        $anchor = $nowLocal->addWeeks($periodOffset);
        $start = $anchor->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $end = $anchor->endOfWeek(CarbonImmutable::SUNDAY)->endOfDay();
        $prevStart = $start->subWeek()->startOfDay();
        $prevEnd = $end->subWeek()->endOfDay();

        return [
            'start' => $start,
            'end' => $end,
            'prevStart' => $prevStart,
            'prevEnd' => $prevEnd,
            'label' => $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y'),
        ];
    }

    /**
     * Build complete, real-data analytics report for a user.
     *
     * @return array<string, mixed>
     */
    public function buildReport(
        User $user,
        string $timeframe = 'week',
        int $periodOffset = 0,
        ?string $customStart = null,
        ?string $customEnd = null,
    ): array {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $nowLocal = CarbonImmutable::now($timezone);
        $todayStr = $nowLocal->toDateString();

        $bounds = $this->periodBounds($timeframe, $nowLocal, $periodOffset, $customStart, $customEnd);
        $start = $bounds['start'];
        $end = $bounds['end'];
        $prevStart = $bounds['prevStart'];
        $prevEnd = $bounds['prevEnd'];

        // 1. Tasks
        $allRootTasks = Task::query()
            ->where('user_id', $user->id)
            ->with('project')
            ->whereNull('parent_task_id')
            ->get();

        $periodTasks = $this->filterTasksInRange($allRootTasks, $start, $end, $timezone);
        $prevPeriodTasks = $this->filterTasksInRange($allRootTasks, $prevStart, $prevEnd, $timezone);

        $totalTasks = $periodTasks->count();
        $completedTasks = $periodTasks->where('status', TaskStatus::Completed)->count();
        $taskCompletionRate = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $tasksCreatedInPeriod = $allRootTasks->filter(
            fn (Task $t): bool => $t->created_at !== null
                && CarbonImmutable::instance($t->created_at)->setTimezone($timezone)->between($start, $end)
        )->count();

        $prevTotalTasks = $prevPeriodTasks->count();
        $prevCompletedTasks = $prevPeriodTasks->where('status', TaskStatus::Completed)->count();
        $prevTaskCompletionRate = $prevTotalTasks > 0 ? (int) round(($prevCompletedTasks / $prevTotalTasks) * 100) : 0;
        $taskRateDelta = $taskCompletionRate - $prevTaskCompletionRate;

        // Overdue tasks: MUST have due_date < today and NOT completed (tasks without due_date are NEVER overdue)
        $overdueTasksList = $allRootTasks
            ->filter(fn (Task $t): bool => ! $t->isCompleted() && $t->due_date !== null && $t->due_date->toDateString() < $todayStr)
            ->sortBy('due_date')
            ->values();

        // 2. Projects
        $activeProjects = Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Active)
            ->withCount([
                'tasks as total_tasks_count' => fn ($q) => $q->whereNull('parent_task_id'),
                'tasks as completed_tasks_count' => fn ($q) => $q->whereNull('parent_task_id')->where('status', TaskStatus::Completed),
                'milestones as milestones_count',
                'milestones as completed_milestones_count' => fn ($q) => $q->where('status', MilestoneStatus::Completed),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Project $project) use ($todayStr): array {
                $total = (int) $project->total_tasks_count;
                $completed = (int) $project->completed_tasks_count;
                $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;
                $isOverdue = $project->due_date !== null && $project->due_date->toDateString() < $todayStr;

                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'color' => $project->color ?: '#7655D9',
                    'total' => $total,
                    'completed' => $completed,
                    'percent' => $percent,
                    'due_date' => $project->due_date?->format('d M Y'),
                    'milestones_total' => (int) $project->milestones_count,
                    'milestones_completed' => (int) $project->completed_milestones_count,
                    'is_overdue' => $isOverdue,
                ];
            });

        $activeProjectsCount = $activeProjects->count();
        $avgProjectProgress = $activeProjectsCount > 0
            ? (int) round((float) $activeProjects->avg('percent'))
            : 0;
        $overdueProjectsCount = $activeProjects->where('is_overdue', true)->count();

        // 3. Habits (only scheduled days due since start_date; unscheduled days never count as missed)
        $activeHabits = Habit::query()
            ->where('user_id', $user->id)
            ->where('status', HabitStatus::Active)
            ->where('is_archived', false)
            ->with(['schedules', 'logs'])
            ->orderBy('name')
            ->get();

        $habitStats = $this->computeHabitPeriodStats($activeHabits, $start, $end, $nowLocal);
        $prevHabitStats = $this->computeHabitPeriodStats($activeHabits, $prevStart, $prevEnd, $nowLocal);
        $habitConsistency = $habitStats['overall_rate'];
        $habitRateDelta = $habitConsistency - $prevHabitStats['overall_rate'];

        // 4. Calendar Events & Inbox
        $eventsCount = CalendarEvent::query()
            ->where('user_id', $user->id)
            ->whereBetween('start_at', [$start->utc(), $end->utc()])
            ->count();

        $inboxTotal = InboxItem::query()->where('user_id', $user->id)->count();
        $inboxProcessed = InboxItem::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', InboxItemStatus::Unprocessed)
            ->count();

        // 5. Transparent Productivity Score (40% Tasks + 35% Habits + 25% Projects)
        $taskScore = (int) round($taskCompletionRate * 0.40);
        $habitScore = (int) round($habitConsistency * 0.35);
        $projectScore = (int) round($avgProjectProgress * 0.25);
        $productivityScore = min(100, $taskScore + $habitScore + $projectScore);

        $prevScore = min(100, (int) round($prevTaskCompletionRate * 0.40) + (int) round($prevHabitStats['overall_rate'] * 0.35) + $projectScore);
        $scoreDelta = $productivityScore - $prevScore;

        // 6. Charts
        $periodChart = $this->buildPeriodChart($allRootTasks, $timeframe, $start, $end, $timezone);
        $totalActivities = $totalTasks + $activeProjectsCount + $activeHabits->count() + $eventsCount;
        $activityDistribution = [
            'tasks' => $totalTasks,
            'projects' => $activeProjectsCount,
            'habits' => $activeHabits->count(),
            'events' => $eventsCount,
            'total' => $totalActivities,
            'tasks_pct' => $totalActivities > 0 ? (int) round(($totalTasks / $totalActivities) * 100) : 0,
            'projects_pct' => $totalActivities > 0 ? (int) round(($activeProjectsCount / $totalActivities) * 100) : 0,
            'habits_pct' => $totalActivities > 0 ? (int) round(($activeHabits->count() / $totalActivities) * 100) : 0,
            'events_pct' => $totalActivities > 0 ? (int) round(($eventsCount / $totalActivities) * 100) : 0,
        ];

        // 7. Data-Driven Insights (no fabricated patterns)
        $insights = $this->buildActualInsights(
            $periodChart,
            $taskRateDelta,
            $habitStats['rows'],
            $overdueTasksList->count(),
            $overdueProjectsCount,
            $completedTasks,
        );

        return [
            'timeframe' => $timeframe,
            'period_label' => $bounds['label'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'totalTasks' => $totalTasks,
            'completedTasks' => $completedTasks,
            'tasksCreated' => $tasksCreatedInPeriod,
            'taskCompletionRate' => $taskCompletionRate,
            'taskRateDelta' => $taskRateDelta,
            'overdueTasksCount' => $overdueTasksList->count(),
            'overdueTasks' => $overdueTasksList->take(10),
            'activeProjects' => $activeProjects,
            'activeProjectsCount' => $activeProjectsCount,
            'avgProjectProgress' => $avgProjectProgress,
            'overdueProjectsCount' => $overdueProjectsCount,
            'habitConsistency' => $habitConsistency,
            'habitRateDelta' => $habitRateDelta,
            'habitRows' => $habitStats['rows'],
            'eventsCount' => $eventsCount,
            'inboxTotal' => $inboxTotal,
            'inboxProcessed' => $inboxProcessed,
            'productivityScore' => $productivityScore,
            'scoreDelta' => $scoreDelta,
            'scoreBreakdown' => [
                'task_score' => $taskScore,
                'habit_score' => $habitScore,
                'project_score' => $projectScore,
                'task_weight' => 40,
                'habit_weight' => 35,
                'project_weight' => 25,
            ],
            'periodChart' => $periodChart,
            'activityDistribution' => $activityDistribution,
            'insights' => $insights,
            'periodTasks' => $periodTasks->values(),
        ];
    }

    /**
     * Filter root tasks anchored to the given local date range.
     *
     * @param  Collection<int, Task>  $tasks
     * @return Collection<int, Task>
     */
    private function filterTasksInRange(
        Collection $tasks,
        CarbonImmutable $start,
        CarbonImmutable $end,
        string $timezone,
    ): Collection {
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        return $tasks->filter(function (Task $task) use ($startStr, $endStr, $start, $end, $timezone): bool {
            if ($task->completed_at !== null) {
                $compLocal = CarbonImmutable::instance($task->completed_at)->setTimezone($timezone);
                if ($compLocal->between($start, $end)) {
                    return true;
                }
            }

            if ($task->scheduled_date !== null) {
                $sStr = $task->scheduled_date->toDateString();
                if ($sStr >= $startStr && $sStr <= $endStr) {
                    return true;
                }
            }

            if ($task->due_date !== null) {
                $dStr = $task->due_date->toDateString();
                if ($dStr >= $startStr && $dStr <= $endStr) {
                    return true;
                }
            }

            if ($task->due_date === null && $task->scheduled_date === null && $task->created_at !== null) {
                $cLocal = CarbonImmutable::instance($task->created_at)->setTimezone($timezone);

                return $cLocal->between($start, $end);
            }

            return false;
        });
    }

    /**
     * Compute habit consistency for scheduled days in the given range.
     *
     * @param  Collection<int, Habit>  $habits
     * @return array{overall_rate: int, rows: array<int, array<string, mixed>>}
     */
    private function computeHabitPeriodStats(
        Collection $habits,
        CarbonImmutable $start,
        CarbonImmutable $end,
        CarbonImmutable $nowLocal,
    ): array {
        if ($habits->isEmpty()) {
            return ['overall_rate' => 0, 'rows' => []];
        }

        $todayEnd = $nowLocal->endOfDay();
        $effectiveEnd = $end->lt($todayEnd) ? $end : $todayEnd;

        $rows = [];
        $rates = [];

        foreach ($habits as $habit) {
            $habitStart = $habit->start_date?->toDateString();
            $logsByDate = $habit->logs->keyBy(fn (HabitLog $l): string => $l->scheduled_local_date->toDateString());

            $scheduledCount = 0;
            $completedCount = 0;

            for ($c = $start; $c->lte($effectiveEnd); $c = $c->addDay()) {
                $dStr = $c->toDateString();
                if ($habitStart !== null && $dStr < $habitStart) {
                    continue;
                }
                if (! $this->streakService->isScheduledOnDate($habit, $c)) {
                    continue;
                }
                $scheduledCount++;
                $log = $logsByDate->get($dStr);
                if ($log !== null && $log->status === HabitLogStatus::Completed) {
                    $completedCount++;
                }
            }

            $pct = $scheduledCount > 0 ? (int) round(($completedCount / $scheduledCount) * 100) : 0;
            if ($scheduledCount > 0) {
                $rates[] = $pct;
            }

            $streaks = $this->streakService->calculateStreaks($habit, $nowLocal->toDateString());

            $rows[] = [
                'id' => $habit->id,
                'name' => $habit->name,
                'color' => $habit->color ?: '#25B987',
                'pct' => $pct,
                'scheduled' => $scheduledCount,
                'completed' => $completedCount,
                'current_streak' => $streaks['current_streak'],
                'best_streak' => max((int) $habit->best_streak, $streaks['best_streak']),
            ];
        }

        $overall = $rates !== [] ? (int) round(array_sum($rates) / count($rates)) : 0;

        return [
            'overall_rate' => $overall,
            'rows' => $rows,
        ];
    }

    /**
     * Build bucketed productivity chart points across the active period.
     *
     * @param  Collection<int, Task>  $tasks
     * @return list<array{label: string, completed: int, total: int, rate: int}>
     */
    private function buildPeriodChart(
        Collection $tasks,
        string $timeframe,
        CarbonImmutable $start,
        CarbonImmutable $end,
        string $timezone,
    ): array {
        $buckets = [];

        if ($timeframe === 'year' || $timeframe === 'quarter') {
            for ($c = $start->startOfMonth(); $c->lte($end); $c = $c->addMonth()) {
                $bEnd = $c->endOfMonth();
                $slice = $this->filterTasksInRange($tasks, $c, $bEnd, $timezone);
                $total = $slice->count();
                $completed = $slice->where('status', TaskStatus::Completed)->count();
                $buckets[] = [
                    'label' => $c->translatedFormat('M'),
                    'completed' => $completed,
                    'total' => $total,
                    'rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                ];
            }

            return $buckets;
        }

        $days = max(1, (int) $start->diffInDays($end) + 1);
        if ($days <= 10) {
            for ($c = $start; $c->lte($end); $c = $c->addDay()) {
                $slice = $this->filterTasksInRange($tasks, $c->startOfDay(), $c->endOfDay(), $timezone);
                $total = $slice->count();
                $completed = $slice->where('status', TaskStatus::Completed)->count();
                $buckets[] = [
                    'label' => $c->translatedFormat('D d'),
                    'completed' => $completed,
                    'total' => $total,
                    'rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                ];
            }

            return $buckets;
        }

        // Weekly buckets for month or longer custom range
        for ($c = $start; $c->lte($end); $c = $c->addWeek()) {
            $bEnd = $c->addDays(6)->endOfDay();
            if ($bEnd->gt($end)) {
                $bEnd = $end;
            }
            $slice = $this->filterTasksInRange($tasks, $c->startOfDay(), $bEnd, $timezone);
            $total = $slice->count();
            $completed = $slice->where('status', TaskStatus::Completed)->count();
            $buckets[] = [
                'label' => $c->format('d M'),
                'completed' => $completed,
                'total' => $total,
                'rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            ];
        }

        return $buckets;
    }

    /**
     * Generate 3 concise, honest insights strictly from real user metrics.
     *
     * @param  list<array{label: string, completed: int, total: int, rate: int}>  $chart
     * @param  array<int, array<string, mixed>>  $habitRows
     * @return list<array{tone: string, text: string}>
     */
    private function buildActualInsights(
        array $chart,
        int $taskRateDelta,
        array $habitRows,
        int $overdueTasksCount,
        int $overdueProjectsCount,
        int $completedTasks,
    ): array {
        $insights = [];

        $bestBucket = collect($chart)->sortByDesc('completed')->first();
        if ($bestBucket && $bestBucket['completed'] > 0) {
            $insights[] = [
                'tone' => 'emerald',
                'text' => __('ourtask.reports.insight_peak_day', [
                    'label' => $bestBucket['label'],
                    'count' => $bestBucket['completed'],
                ]),
            ];
        } else {
            $insights[] = [
                'tone' => 'emerald',
                'text' => __('ourtask.reports.insight_completed_total', ['count' => $completedTasks]),
            ];
        }

        $topHabit = collect($habitRows)->sortByDesc('pct')->first();
        if ($topHabit !== null) {
            $insights[] = [
                'tone' => 'violet',
                'text' => __('ourtask.reports.insight_top_habit', [
                    'name' => $topHabit['name'],
                    'pct' => $topHabit['pct'],
                ]),
            ];
        } else {
            $insights[] = [
                'tone' => 'violet',
                'text' => __('ourtask.reports.insight_task_delta', [
                    'delta' => ($taskRateDelta >= 0 ? '+' : '').$taskRateDelta.'%',
                ]),
            ];
        }

        if ($overdueTasksCount > 0 || $overdueProjectsCount > 0) {
            $insights[] = [
                'tone' => 'amber',
                'text' => __('ourtask.reports.insight_overdue_warning', [
                    'tasks' => $overdueTasksCount,
                    'projects' => $overdueProjectsCount,
                ]),
            ];
        } else {
            $insights[] = [
                'tone' => 'amber',
                'text' => __('ourtask.reports.insight_no_overdue'),
            ];
        }

        return $insights;
    }
}
