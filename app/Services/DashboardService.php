<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HabitLogStatus;
use App\Enums\HabitStatus;
use App\Enums\InboxItemStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Habit;
use App\Models\InboxItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;

class DashboardService
{
    public function __construct(
        private readonly TaskViewService $taskViewService,
        private readonly HabitStreakService $habitStreakService,
    ) {}

    /**
     * Build all metrics and widget data for the authenticated user's dashboard.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $user): array
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $nowLocal = CarbonImmutable::now($timezone);
        $localToday = $nowLocal->toDateString();

        // Today's tasks (both open and completed due today) + overdue open tasks
        $todayTasks = Task::query()
            ->with(['project', 'subtasks'])
            ->whereNull('parent_task_id')
            ->where(function ($query): void {
                $query->whereNull('project_id')
                    ->orWhereHas('project', function ($projectQuery): void {
                        $projectQuery->where('status', ProjectStatus::Active);
                    });
            })
            ->where(function ($query) use ($localToday): void {
                $query->whereDate('due_date', '=', $localToday)
                    ->orWhere(function ($overdueQuery) use ($localToday): void {
                        $overdueQuery->where('status', '!=', TaskStatus::Completed)
                            ->whereNotNull('due_date')
                            ->whereDate('due_date', '<', $localToday);
                    });
            })
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [TaskStatus::Completed->value])
            ->orderByDesc('created_at')
            ->get();

        $openTodayCount = $todayTasks->where('status', '!=', TaskStatus::Completed)->count();
        $highPriorityCount = $todayTasks
            ->where('status', '!=', TaskStatus::Completed)
            ->where('priority', TaskPriority::High)
            ->count();

        $totalTodayCount = $todayTasks->count();
        $completedTodayCount = $todayTasks->where('status', TaskStatus::Completed)->count();
        $completionPercent = $totalTodayCount > 0
            ? (int) round(($completedTodayCount / $totalTodayCount) * 100)
            : 0;

        // Inbox count (unprocessed inbox_items)
        $inboxCount = InboxItem::query()
            ->where('status', InboxItemStatus::Unprocessed)
            ->count();

        // Active projects with task counts
        $activeProjects = Project::query()
            ->where('status', ProjectStatus::Active)
            ->withCount([
                'tasks as total_tasks_count' => fn ($q) => $q->whereNull('parent_task_id'),
                'tasks as completed_tasks_count' => fn ($q) => $q->whereNull('parent_task_id')->where('status', TaskStatus::Completed),
                'tasks as open_tasks_count' => fn ($q) => $q->whereNull('parent_task_id')->where('status', '!=', TaskStatus::Completed),
            ])
            ->orderBy('name')
            ->get();

        // Active habits with streak and last 5 days check-ins
        $habits = Habit::query()
            ->where('status', HabitStatus::Active)
            ->with(['schedules', 'logs'])
            ->orderBy('name')
            ->get()
            ->map(function (Habit $habit) use ($localToday, $nowLocal): array {
                $streaks = $this->habitStreakService->calculateStreaks($habit, $localToday);
                $completedDates = $habit->logs
                    ->where('status', HabitLogStatus::Completed)
                    ->map(fn ($log): string => $log->scheduled_local_date->toDateString())
                    ->flip();

                $recentDays = [];
                for ($offset = 4; $offset >= 0; $offset--) {
                    $dateStr = $nowLocal->subDays($offset)->toDateString();
                    $recentDays[] = [
                        'date' => $dateStr,
                        'completed' => $completedDates->has($dateStr),
                    ];
                }

                return [
                    'habit' => $habit,
                    'current_streak' => $streaks['current_streak'],
                    'best_streak' => $streaks['best_streak'],
                    'recent_days' => $recentDays,
                    'checked_in_today' => $completedDates->has($localToday),
                ];
            });

        $bestHabitStreak = $habits->max('current_streak') ?? 0;

        // Weekly productivity overview (Mon - Sun of current local week)
        $weekStart = $nowLocal->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addDays(6);

        $weekTasks = Task::query()
            ->whereNull('parent_task_id')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $weekStart->toDateString())
            ->whereDate('due_date', '<=', $weekEnd->toDateString())
            ->get(['id', 'due_date', 'status']);

        $weekSeries = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->addDays($i);
            $dayStr = $day->toDateString();
            $dayTasks = $weekTasks->filter(fn (Task $t): bool => $t->due_date?->toDateString() === $dayStr);
            $total = $dayTasks->count();
            $completed = $dayTasks->where('status', TaskStatus::Completed)->count();

            $weekSeries[] = [
                'day_index' => $day->dayOfWeekIso,
                'total' => $total,
                'completed' => $completed,
            ];
        }

        $maxWeekTotal = max(1, (int) collect($weekSeries)->max('total'));

        return [
            'localToday' => $localToday,
            'formattedDate' => $nowLocal->translatedFormat('D, d M Y'),
            'hourOfDay' => (int) $nowLocal->format('G'),
            'todayTasks' => $todayTasks->take(5),
            'todayFocusCount' => $openTodayCount,
            'highPriorityCount' => $highPriorityCount,
            'completedTodayCount' => $completedTodayCount,
            'totalTodayCount' => $totalTodayCount,
            'completionPercent' => $completionPercent,
            'inboxCount' => $inboxCount,
            'activeProjects' => $activeProjects,
            'activeProjectsCount' => $activeProjects->count(),
            'habits' => $habits,
            'bestHabitStreak' => (int) $bestHabitStreak,
            'weekSeries' => $weekSeries,
            'maxWeekTotal' => $maxWeekTotal,
        ];
    }
}
