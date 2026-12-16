<?php

declare(strict_types=1);

namespace App\Livewire\Reports;

use App\Enums\HabitFrequencyType;
use App\Enums\HabitLogStatus;
use App\Enums\HabitStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Habit;
use App\Models\Project;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ReportsWorkspace extends Component
{
    public string $timeframe = 'week';

    public string $activeTab = 'overview';

    public int $periodOffset = 0;

    public function setTimeframe(string $timeframe): void
    {
        if (! in_array($timeframe, ['week', 'month', 'quarter', 'year'], true)) {
            return;
        }

        $this->timeframe = $timeframe;
        $this->periodOffset = 0;
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['overview', 'tasks', 'projects', 'habits', 'productivity', 'insights'], true)) {
            return;
        }

        $this->activeTab = $tab;
    }

    public function previousPeriod(): void
    {
        $this->periodOffset--;
    }

    public function nextPeriod(): void
    {
        $this->periodOffset++;
    }

    public function goCurrentPeriod(): void
    {
        $this->periodOffset = 0;
    }

    public function render(): View
    {
        $user = Auth::user();
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $nowLocal = CarbonImmutable::now($timezone);

        $bounds = $this->periodBounds($nowLocal);
        $start = $bounds['start'];
        $end = $bounds['end'];
        $prevStart = $bounds['prevStart'];
        $prevEnd = $bounds['prevEnd'];

        $allRootTasks = Task::query()
            ->with(['project'])
            ->whereNull('parent_task_id')
            ->get();

        $periodTasks = $this->filterTasksInRange($allRootTasks, $start, $end, $timezone);
        $prevPeriodTasks = $this->filterTasksInRange($allRootTasks, $prevStart, $prevEnd, $timezone);

        $totalTasks = $periodTasks->count();
        $completedTasks = $periodTasks->where('status', TaskStatus::Completed)->count();
        $taskCompletionRate = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;

        $prevTotalTasks = $prevPeriodTasks->count();
        $prevCompletedTasks = $prevPeriodTasks->where('status', TaskStatus::Completed)->count();
        $prevTaskCompletionRate = $prevTotalTasks > 0 ? (int) round(($prevCompletedTasks / $prevTotalTasks) * 100) : 0;
        $taskRateDelta = $taskCompletionRate - $prevTaskCompletionRate;

        // Active Projects
        $activeProjects = Project::query()
            ->where('status', ProjectStatus::Active)
            ->withCount([
                'tasks as total_tasks_count' => fn ($q) => $q->whereNull('parent_task_id'),
                'tasks as completed_tasks_count' => fn ($q) => $q->whereNull('parent_task_id')->where('status', TaskStatus::Completed),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Project $project): array {
                $total = (int) $project->total_tasks_count;
                $completed = (int) $project->completed_tasks_count;
                $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'color' => $project->color ?: '#7655D9',
                    'total' => $total,
                    'completed' => $completed,
                    'percent' => $percent,
                    'deadline' => $project->deadline?->format('d M Y'),
                ];
            });

        $activeProjectsCount = $activeProjects->count();
        $avgProjectProgress = $activeProjectsCount > 0
            ? (int) round($activeProjects->avg('percent'))
            : 0;

        // Active Habits & Consistency
        $activeHabits = Habit::query()
            ->where('status', HabitStatus::Active)
            ->with(['schedules', 'logs'])
            ->orderBy('name')
            ->get();

        $habitRangeEnd = $end->greaterThan($nowLocal) ? $nowLocal->endOfDay() : $end;
        $habitConsistency = $this->calculateHabitConsistency($activeHabits, $start, $habitRangeEnd);
        $prevHabitConsistency = $this->calculateHabitConsistency($activeHabits, $prevStart, $prevEnd);
        $habitDelta = $habitConsistency - $prevHabitConsistency;

        // Habit 7-day strip (relative to period end or today)
        $stripEnd = $end->greaterThan($nowLocal) ? $nowLocal : $end;
        $habitRows = $activeHabits->map(function (Habit $habit) use ($stripEnd, $start, $habitRangeEnd): array {
            $completedDates = $habit->logs
                ->where('status', HabitLogStatus::Completed)
                ->map(fn ($log): string => $log->scheduled_local_date->toDateString())
                ->flip();

            $days = [];
            for ($offset = 6; $offset >= 0; $offset--) {
                $dateStr = $stripEnd->subDays($offset)->toDateString();
                $days[] = $completedDates->has($dateStr);
            }

            $rate = $this->calculateHabitConsistency(collect([$habit]), $start, $habitRangeEnd);

            return [
                'id' => $habit->id,
                'name' => $habit->name,
                'days' => $days,
                'rate' => $rate,
            ];
        });

        // Productivity Score (60% tasks + 40% habits)
        $productivityScore = $this->computeProductivityScore($totalTasks > 0, $taskCompletionRate, $activeHabits->isNotEmpty(), $habitConsistency);
        $prevScore = $this->computeProductivityScore($prevTotalTasks > 0, $prevTaskCompletionRate, $activeHabits->isNotEmpty(), $prevHabitConsistency);
        $scoreDelta = $productivityScore - $prevScore;

        // Chart 1: Period Productivity Buckets (Bar + Line)
        $chartBuckets = $this->buildChartBuckets($periodTasks, $start, $end, $timezone);
        $maxBucketTotal = max(4, (int) collect($chartBuckets)->max('total'));
        $yStep = (int) ceil($maxBucketTotal / 4);
        $yMax = $yStep * 4;

        $chartBuckets = collect($chartBuckets)->map(function (array $bucket) use ($yMax): array {
            $bucket['completed_height'] = $yMax > 0 ? (int) round(($bucket['completed'] / $yMax) * 100) : 0;
            $bucket['total_height'] = $yMax > 0 ? (int) round(($bucket['total'] / $yMax) * 100) : 0;

            return $bucket;
        })->values()->all();

        $polylinePoints = $this->buildPolylinePoints($chartBuckets);

        // Chart 2: Activity Distribution Donut
        $habitLogsInPeriod = $activeHabits->sum(function (Habit $habit) use ($start, $end): int {
            return $habit->logs
                ->where('status', HabitLogStatus::Completed)
                ->filter(function ($log) use ($start, $end): bool {
                    $d = $log->scheduled_local_date->toDateString();

                    return $d >= $start->toDateString() && $d <= $end->toDateString();
                })
                ->count();
        });
        $scheduledTasksCount = $periodTasks->filter(fn (Task $t): bool => $t->due_time !== null)->count();
        $unscheduledTasksCount = max(0, $totalTasks - $scheduledTasksCount);

        $distribution = $this->buildDistribution(
            tasks: $unscheduledTasksCount,
            projects: $activeProjectsCount,
            habits: $habitLogsInPeriod,
            scheduled: $scheduledTasksCount,
        );

        // Priority & Status Breakdown for sub-tabs
        $priorityBreakdown = [
            'high' => $periodTasks->where('priority', TaskPriority::High)->count(),
            'medium' => $periodTasks->where('priority', TaskPriority::Medium)->count(),
            'low' => $periodTasks->where('priority', TaskPriority::Low)->count(),
        ];

        $openHighCount = $periodTasks
            ->where('status', '!=', TaskStatus::Completed)
            ->where('priority', TaskPriority::High)
            ->count();

        $insights = $this->buildInsights(
            taskRate: $taskCompletionRate,
            taskDelta: $taskRateDelta,
            habitConsistency: $habitConsistency,
            openHighCount: $openHighCount,
        );

        return view('livewire.reports.reports-workspace', [
            'periodLabel' => $bounds['label'],
            'totalTasks' => $totalTasks,
            'completedTasks' => $completedTasks,
            'taskCompletionRate' => $taskCompletionRate,
            'taskRateDelta' => $taskRateDelta,
            'activeProjectsCount' => $activeProjectsCount,
            'avgProjectProgress' => $avgProjectProgress,
            'habitConsistency' => $habitConsistency,
            'habitDelta' => $habitDelta,
            'productivityScore' => $productivityScore,
            'scoreDelta' => $scoreDelta,
            'yAxisLabels' => [$yMax, $yStep * 3, $yStep * 2, $yStep, 0],
            'chartBuckets' => $chartBuckets,
            'polylinePoints' => $polylinePoints,
            'distribution' => $distribution,
            'activeProjects' => $activeProjects,
            'habitRows' => $habitRows,
            'insights' => $insights,
            'periodTasks' => $periodTasks->take(10),
            'priorityBreakdown' => $priorityBreakdown,
        ]);
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable, prevStart: CarbonImmutable, prevEnd: CarbonImmutable, label: string}
     */
    private function periodBounds(CarbonImmutable $nowLocal): array
    {
        return match ($this->timeframe) {
            'month' => (function () use ($nowLocal): array {
                $start = $nowLocal->startOfMonth()->addMonths($this->periodOffset)->startOfDay();
                $end = $start->endOfMonth()->endOfDay();
                $prevStart = $start->subMonth()->startOfMonth()->startOfDay();
                $prevEnd = $prevStart->endOfMonth()->endOfDay();

                return [
                    'start' => $start,
                    'end' => $end,
                    'prevStart' => $prevStart,
                    'prevEnd' => $prevEnd,
                    'label' => $start->translatedFormat('M Y'),
                ];
            })(),
            'quarter' => (function () use ($nowLocal): array {
                $start = $nowLocal->startOfQuarter()->addQuarters($this->periodOffset)->startOfDay();
                $end = $start->endOfQuarter()->endOfDay();
                $prevStart = $start->subQuarter()->startOfQuarter()->startOfDay();
                $prevEnd = $prevStart->endOfQuarter()->endOfDay();

                return [
                    'start' => $start,
                    'end' => $end,
                    'prevStart' => $prevStart,
                    'prevEnd' => $prevEnd,
                    'label' => 'Q'.$start->quarter.' '.$start->year,
                ];
            })(),
            'year' => (function () use ($nowLocal): array {
                $start = $nowLocal->startOfYear()->addYears($this->periodOffset)->startOfDay();
                $end = $start->endOfYear()->endOfDay();
                $prevStart = $start->subYear()->startOfYear()->startOfDay();
                $prevEnd = $prevStart->endOfYear()->endOfDay();

                return [
                    'start' => $start,
                    'end' => $end,
                    'prevStart' => $prevStart,
                    'prevEnd' => $prevEnd,
                    'label' => (string) $start->year,
                ];
            })(),
            default => (function () use ($nowLocal): array {
                $start = $nowLocal->startOfWeek(CarbonInterface::MONDAY)->addWeeks($this->periodOffset)->startOfDay();
                $end = $start->endOfWeek(CarbonInterface::SUNDAY)->endOfDay();
                $prevStart = $start->subWeek()->startOfDay();
                $prevEnd = $end->subWeek()->endOfDay();

                return [
                    'start' => $start,
                    'end' => $end,
                    'prevStart' => $prevStart,
                    'prevEnd' => $prevEnd,
                    'label' => $start->translatedFormat('d M').' – '.$end->translatedFormat('d M, Y'),
                ];
            })(),
        };
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return Collection<int, Task>
     */
    private function filterTasksInRange(Collection $tasks, CarbonImmutable $start, CarbonImmutable $end, string $timezone): Collection
    {
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        return $tasks->filter(function (Task $task) use ($startStr, $endStr, $timezone): bool {
            $anchorDate = $task->due_date?->toDateString()
                ?? $task->created_at?->setTimezone($timezone)->toDateString();

            return $anchorDate !== null && $anchorDate >= $startStr && $anchorDate <= $endStr;
        })->values();
    }

    /**
     * @param  Collection<int, Habit>  $habits
     */
    private function calculateHabitConsistency(Collection $habits, CarbonImmutable $start, CarbonImmutable $end): int
    {
        if ($habits->isEmpty() || $end->lessThan($start)) {
            return 0;
        }

        $totalScheduled = 0;
        $totalCompleted = 0;

        foreach ($habits as $habit) {
            $completedDates = $habit->logs
                ->where('status', HabitLogStatus::Completed)
                ->map(fn ($log): string => $log->scheduled_local_date->toDateString())
                ->flip();

            $cursor = $start->startOfDay();
            $limit = $end->startOfDay();
            $schedule = $habit->schedules->sortByDesc('effective_from')->first();
            $isWeekdays = $schedule?->frequency_type === HabitFrequencyType::Weekdays;

            while ($cursor->lessThanOrEqualTo($limit)) {
                $isScheduled = ! $isWeekdays || ! $cursor->isWeekend();

                if ($isScheduled) {
                    $totalScheduled++;
                    if ($completedDates->has($cursor->toDateString())) {
                        $totalCompleted++;
                    }
                }

                $cursor = $cursor->addDay();
            }
        }

        if ($totalScheduled === 0) {
            return 0;
        }

        return min(100, (int) round(($totalCompleted / $totalScheduled) * 100));
    }

    private function computeProductivityScore(bool $hasTasks, int $taskRate, bool $hasHabits, int $habitRate): int
    {
        if ($hasTasks && $hasHabits) {
            return (int) round(($taskRate * 0.6) + ($habitRate * 0.4));
        }

        if ($hasTasks) {
            return $taskRate;
        }

        if ($hasHabits) {
            return $habitRate;
        }

        return 0;
    }

    /**
     * @param  Collection<int, Task>  $periodTasks
     * @return array<int, array<string, mixed>>
     */
    private function buildChartBuckets(Collection $periodTasks, CarbonImmutable $start, CarbonImmutable $end, string $timezone): array
    {
        $buckets = [];

        if ($this->timeframe === 'week') {
            for ($i = 0; $i < 7; $i++) {
                $day = $start->addDays($i);
                $dayStr = $day->toDateString();
                $dayTasks = $periodTasks->filter(fn (Task $t): bool => ($t->due_date?->toDateString() ?? $t->created_at?->setTimezone($timezone)->toDateString()) === $dayStr);
                $total = $dayTasks->count();
                $completed = $dayTasks->where('status', TaskStatus::Completed)->count();

                $buckets[] = [
                    'label' => $day->translatedFormat('D'),
                    'sublabel' => $day->translatedFormat('d M'),
                    'tooltip_title' => $day->translatedFormat('D, d M'),
                    'total' => $total,
                    'completed' => $completed,
                    'rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                ];
            }

            return $buckets;
        }

        if ($this->timeframe === 'month') {
            $cursor = $start->startOfDay();
            $weekIndex = 1;
            while ($cursor->lessThanOrEqualTo($end)) {
                $bucketEnd = $cursor->addDays(6)->greaterThan($end) ? $end : $cursor->addDays(6);
                $sStr = $cursor->toDateString();
                $eStr = $bucketEnd->toDateString();
                $slice = $periodTasks->filter(function (Task $t) use ($sStr, $eStr, $timezone): bool {
                    $d = $t->due_date?->toDateString() ?? $t->created_at?->setTimezone($timezone)->toDateString();

                    return $d !== null && $d >= $sStr && $d <= $eStr;
                });
                $total = $slice->count();
                $completed = $slice->where('status', TaskStatus::Completed)->count();

                $buckets[] = [
                    'label' => 'W'.$weekIndex,
                    'sublabel' => $cursor->format('d').'–'.$bucketEnd->format('d'),
                    'tooltip_title' => $cursor->translatedFormat('d M').' – '.$bucketEnd->translatedFormat('d M'),
                    'total' => $total,
                    'completed' => $completed,
                    'rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                ];
                $cursor = $bucketEnd->addDay();
                $weekIndex++;
            }

            return $buckets;
        }

        $monthsCount = $this->timeframe === 'quarter' ? 3 : 12;
        for ($i = 0; $i < $monthsCount; $i++) {
            $mStart = $start->addMonths($i)->startOfMonth();
            $mEnd = $mStart->endOfMonth();
            $sStr = $mStart->toDateString();
            $eStr = $mEnd->toDateString();
            $slice = $periodTasks->filter(function (Task $t) use ($sStr, $eStr, $timezone): bool {
                $d = $t->due_date?->toDateString() ?? $t->created_at?->setTimezone($timezone)->toDateString();

                return $d !== null && $d >= $sStr && $d <= $eStr;
            });
            $total = $slice->count();
            $completed = $slice->where('status', TaskStatus::Completed)->count();

            $buckets[] = [
                'label' => $mStart->translatedFormat('M'),
                'sublabel' => $mStart->format('Y'),
                'tooltip_title' => $mStart->translatedFormat('M Y'),
                'total' => $total,
                'completed' => $completed,
                'rate' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            ];
        }

        return $buckets;
    }

    /**
     * @param  array<int, array<string, mixed>>  $buckets
     * @return array{points: string, coords: array<int, array{x: float, y: float}>}
     */
    private function buildPolylinePoints(array $buckets): array
    {
        $count = count($buckets);
        if ($count === 0) {
            return ['points' => '', 'coords' => []];
        }

        $coords = [];
        $pointStrings = [];
        $width = 700.0;
        $height = 176.0;

        foreach ($buckets as $index => $bucket) {
            $x = round((($index + 0.5) / $count) * $width, 1);
            $rate = (int) ($bucket['rate'] ?? 0);
            $y = round($height - 20.0 - (($rate / 100.0) * ($height - 40.0)), 1);

            $coords[] = ['x' => $x, 'y' => $y];
            $pointStrings[] = $x.','.$y;
        }

        return [
            'points' => implode(' ', $pointStrings),
            'coords' => $coords,
        ];
    }

    /**
     * @return array{total: int, segments: array<int, array<string, mixed>>}
     */
    private function buildDistribution(int $tasks, int $projects, int $habits, int $scheduled): array
    {
        $total = $tasks + $projects + $habits + $scheduled;
        $circumference = 289.03;

        $items = [
            ['key' => 'tasks', 'label' => __('ourtask.reports.tabs.tasks'), 'count' => $tasks, 'color' => '#25B987', 'dot' => 'bg-[#25B987]'],
            ['key' => 'projects', 'label' => __('ourtask.reports.tabs.projects'), 'count' => $projects, 'color' => '#7655D9', 'dot' => 'bg-[#7655D9]'],
            ['key' => 'habits', 'label' => __('ourtask.reports.tabs.habits'), 'count' => $habits, 'color' => '#4385E8', 'dot' => 'bg-[#4385E8]'],
            ['key' => 'scheduled', 'label' => __('ourtask.reports.charts.scheduled'), 'count' => $scheduled, 'color' => '#D99016', 'dot' => 'bg-[#D99016]'],
        ];

        $offset = 0.0;
        $segments = [];
        foreach ($items as $item) {
            $pct = $total > 0 ? (int) round(($item['count'] / $total) * 100) : 0;
            $dash = $total > 0 ? round(($item['count'] / $total) * $circumference, 1) : 0.0;

            $segments[] = [
                'label' => $item['label'],
                'count' => $item['count'],
                'percent' => $pct,
                'color' => $item['color'],
                'dot' => $item['dot'],
                'dash' => $dash,
                'circumference' => $circumference,
                'offset' => round(-$offset, 1),
            ];

            $offset += $dash;
        }

        return [
            'total' => $total,
            'segments' => $segments,
        ];
    }

    /**
     * @return array<int, array{tone: string, icon: string, title: string, description: string}>
     */
    private function buildInsights(int $taskRate, int $taskDelta, int $habitConsistency, int $openHighCount): array
    {
        if ($taskDelta > 0) {
            $trendInsight = [
                'tone' => 'emerald',
                'icon' => 'bar_chart',
                'title' => __('ourtask.reports.insights_data.trend_up_title'),
                'description' => __('ourtask.reports.insights_data.trend_up_desc', ['delta' => $taskDelta]),
            ];
        } elseif ($taskDelta < 0) {
            $trendInsight = [
                'tone' => 'amber',
                'icon' => 'bar_chart',
                'title' => __('ourtask.reports.insights_data.trend_down_title'),
                'description' => __('ourtask.reports.insights_data.trend_down_desc', ['delta' => abs($taskDelta)]),
            ];
        } else {
            $trendInsight = [
                'tone' => 'emerald',
                'icon' => 'bar_chart',
                'title' => __('ourtask.reports.insights_data.trend_flat_title'),
                'description' => __('ourtask.reports.insights_data.trend_flat_desc', ['rate' => $taskRate]),
            ];
        }

        $habitInsight = $habitConsistency >= 60
            ? [
                'tone' => 'purple',
                'icon' => 'track_changes',
                'title' => __('ourtask.reports.insights_data.habit_strong_title'),
                'description' => __('ourtask.reports.insights_data.habit_strong_desc', ['rate' => $habitConsistency]),
            ]
            : [
                'tone' => 'purple',
                'icon' => 'track_changes',
                'title' => __('ourtask.reports.insights_data.habit_grow_title'),
                'description' => __('ourtask.reports.insights_data.habit_grow_desc', ['rate' => $habitConsistency]),
            ];

        $focusInsight = [
            'tone' => 'amber',
            'icon' => 'bolt',
            'title' => __('ourtask.reports.insights_data.focus_title'),
            'description' => $openHighCount > 0
                ? __('ourtask.reports.insights_data.focus_high_desc', ['count' => $openHighCount])
                : __('ourtask.reports.insights_data.focus_clean_desc'),
        ];

        return [$trendInsight, $habitInsight, $focusInsight];
    }
}
