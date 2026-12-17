<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MilestoneStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ProjectAnalyticsService
{
    /**
     * Calculate project progress percentage and display label from task counts.
     *
     * @return array{percentage: int, label: string, is_not_started: bool}
     */
    public function calculateProgress(int $completedTasks, int $totalTasks): array
    {
        if ($totalTasks <= 0) {
            return [
                'percentage' => 0,
                'label' => __('ourtask.projects.not_started'),
                'is_not_started' => true,
            ];
        }

        $percentage = (int) round(($completedTasks / $totalTasks) * 100);

        return [
            'percentage' => $percentage,
            'label' => $percentage.'%',
            'is_not_started' => false,
        ];
    }

    /**
     * Compute KPI overview statistics across all projects for a user.
     *
     * @return array{total: int, active: int, on_hold: int, completed: int, archived: int, overall_progress: int}
     */
    public function overviewStats(User $user): array
    {
        $projects = Project::query()
            ->where('user_id', $user->id)
            ->withCount([
                'tasks as total_tasks_count' => fn ($q) => $q->whereNull('parent_task_id'),
                'tasks as completed_tasks_count' => fn ($q) => $q
                    ->whereNull('parent_task_id')
                    ->where('status', TaskStatus::Completed),
            ])
            ->get();

        $total = $projects->count();
        $active = $projects->where('status', ProjectStatus::Active)->count();
        $onHold = $projects->where('status', ProjectStatus::OnHold)->count();
        $completed = $projects->where('status', ProjectStatus::Completed)->count();
        $archived = $projects->where('status', ProjectStatus::Archived)->count();

        $nonArchivedWithTasks = $projects
            ->where('status', '!=', ProjectStatus::Archived)
            ->filter(fn (Project $p): bool => (int) $p->total_tasks_count > 0);

        $overallProgress = $nonArchivedWithTasks->isEmpty()
            ? 0
            : (int) round(
                $nonArchivedWithTasks->avg(
                    fn (Project $p): float => ((int) $p->completed_tasks_count / (int) $p->total_tasks_count) * 100
                ) ?? 0
            );

        return [
            'total' => $total,
            'active' => $active,
            'on_hold' => $onHold,
            'completed' => $completed,
            'archived' => $archived,
            'overall_progress' => $overallProgress,
        ];
    }

    /**
     * Compute detailed metrics for a single project detail view.
     *
     * @param  Collection<int, Task>  $tasks
     * @param  Collection<int, ProjectMilestone>  $milestones
     * @return array<string, mixed>
     */
    public function projectDetailMetrics(Project $project, Collection $tasks, Collection $milestones): array
    {
        $totalTasks = $tasks->count();
        $completedCount = $tasks->where('status', TaskStatus::Completed)->count();
        $inProgressCount = $tasks->where('status', TaskStatus::InProgress)->count();
        $todoCount = $tasks->where('status', TaskStatus::Todo)->count();

        $progress = $this->calculateProgress($completedCount, $totalTasks);
        $completedPct = $totalTasks > 0 ? (int) round(($completedCount / $totalTasks) * 100) : 0;
        $inProgressPct = $totalTasks > 0 ? (int) round(($inProgressCount / $totalTasks) * 100) : 0;
        $todoPct = $totalTasks > 0 ? max(0, 100 - $completedPct - $inProgressPct) : 0;

        $totalMilestones = $milestones->count();
        $completedMilestones = $milestones->where('status', MilestoneStatus::Completed)->count();
        $milestonePct = $totalMilestones > 0 ? (int) round(($completedMilestones / $totalMilestones) * 100) : 0;

        $nearestDueDate = $tasks
            ->where('status', '!=', TaskStatus::Completed)
            ->whereNotNull('due_date')
            ->sortBy('due_date')
            ->first()?->due_date?->format('d M Y');

        return [
            'total_tasks' => $totalTasks,
            'completed_count' => $completedCount,
            'in_progress_count' => $inProgressCount,
            'todo_count' => $todoCount,
            'progress_pct' => $progress['percentage'],
            'progress_label' => $progress['label'],
            'is_not_started' => $progress['is_not_started'],
            'completed_pct' => $completedPct,
            'in_progress_pct' => $inProgressPct,
            'todo_pct' => $todoPct,
            'total_milestones' => $totalMilestones,
            'completed_milestones' => $completedMilestones,
            'milestone_pct' => $milestonePct,
            'nearest_due_date' => $nearestDueDate,
        ];
    }

    /**
     * Build chronological timeline items from project milestones and tasks.
     *
     * @param  Collection<int, Task>  $tasks
     * @param  Collection<int, ProjectMilestone>  $milestones
     * @return array{dated: array<int, array<string, mixed>>, undated: array<int, array<string, mixed>>}
     */
    public function buildTimelineItems(Project $project, Collection $tasks, Collection $milestones): array
    {
        $dated = collect();
        $undated = collect();

        foreach ($milestones as $milestone) {
            $item = [
                'type' => 'milestone',
                'id' => $milestone->id,
                'title' => $milestone->title,
                'status' => $milestone->status->value,
                'status_label' => $milestone->status->label(),
                'start_date' => null,
                'due_date' => $milestone->due_date?->toDateString(),
                'display_date' => $milestone->due_date?->translatedFormat('d M Y'),
                'sort_key' => $milestone->due_date?->toDateString() ?? '9999-12-31',
                'is_completed' => $milestone->isCompleted(),
            ];

            if ($milestone->due_date !== null) {
                $dated->push($item);
            } else {
                $undated->push($item);
            }
        }

        foreach ($tasks as $task) {
            $anchorDate = $task->scheduled_date ?? $task->due_date;
            $item = [
                'type' => 'task',
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status->value,
                'status_label' => __('ourtask.tasks.statuses.'.$task->status->value),
                'priority' => $task->priority->value,
                'start_date' => $task->scheduled_date?->toDateString(),
                'due_date' => $task->due_date?->toDateString(),
                'display_date' => $anchorDate?->translatedFormat('d M Y'),
                'sort_key' => $anchorDate?->toDateString() ?? '9999-12-31',
                'is_completed' => $task->isCompleted(),
            ];

            if ($anchorDate !== null) {
                $dated->push($item);
            } else {
                $undated->push($item);
            }
        }

        return [
            'dated' => $dated->sortBy('sort_key')->values()->all(),
            'undated' => $undated->values()->all(),
        ];
    }

    /**
     * Build normalized Gantt chart data for Pro users (and preview for Free users).
     *
     * @param  Collection<int, Task>  $tasks
     * @param  Collection<int, ProjectMilestone>  $milestones
     * @return array<string, mixed>
     */
    public function buildGanttData(Project $project, Collection $tasks, Collection $milestones): array
    {
        $dates = collect();

        if ($project->start_date !== null) {
            $dates->push(CarbonImmutable::instance($project->start_date));
        }
        if ($project->due_date !== null) {
            $dates->push(CarbonImmutable::instance($project->due_date));
        }

        foreach ($milestones as $milestone) {
            if ($milestone->due_date !== null) {
                $dates->push(CarbonImmutable::instance($milestone->due_date));
            }
        }

        foreach ($tasks as $task) {
            if ($task->scheduled_date !== null) {
                $dates->push(CarbonImmutable::instance($task->scheduled_date));
            }
            if ($task->due_date !== null) {
                $dates->push(CarbonImmutable::instance($task->due_date));
            }
        }

        if ($dates->isEmpty()) {
            $windowStart = CarbonImmutable::now()->startOfMonth();
            $windowEnd = $windowStart->endOfMonth();
        } else {
            $minDate = $dates->min();
            $maxDate = $dates->max();
            $windowStart = $minDate->subDays(2)->startOfDay();
            $windowEnd = $maxDate->addDays(2)->startOfDay();

            if ($windowStart->diffInDays($windowEnd) < 14) {
                $windowEnd = $windowStart->addDays(14);
            }
        }

        $totalDays = max(1, (int) $windowStart->diffInDays($windowEnd) + 1);

        $ticks = [];
        $step = $totalDays > 45 ? 7 : ($totalDays > 21 ? 4 : 2);
        for ($d = 0; $d < $totalDays; $d += $step) {
            $tickDate = $windowStart->addDays($d);
            $ticks[] = [
                'label' => $tickDate->format('d M'),
                'left_pct' => round(($d / $totalDays) * 100, 2),
            ];
        }

        $computeBar = function (?CarbonImmutable $start, ?CarbonImmutable $end) use ($windowStart, $totalDays): array {
            $s = $start ?? $end ?? $windowStart;
            $e = $end ?? $start ?? $s;
            if ($e->lt($s)) {
                $e = $s;
            }
            $offsetDays = max(0, (int) $windowStart->diffInDays($s, false));
            $durationDays = max(1, (int) $s->diffInDays($e) + 1);

            return [
                'left_pct' => round(min(96, ($offsetDays / $totalDays) * 100), 2),
                'width_pct' => round(max(3, min(100 - (($offsetDays / $totalDays) * 100), ($durationDays / $totalDays) * 100)), 2),
            ];
        };

        $rows = [];

        if ($project->start_date !== null || $project->due_date !== null) {
            $bar = $computeBar(
                $project->start_date ? CarbonImmutable::instance($project->start_date) : null,
                $project->due_date ? CarbonImmutable::instance($project->due_date) : null,
            );
            $rows[] = [
                'type' => 'project',
                'title' => $project->name,
                'color' => $project->color ?: '#7655D9',
                'left_pct' => $bar['left_pct'],
                'width_pct' => $bar['width_pct'],
                'date_label' => trim(($project->start_date?->format('d M') ?? '?').' – '.($project->due_date?->format('d M') ?? '?')),
                'is_completed' => $project->isCompleted(),
            ];
        }

        foreach ($milestones as $milestone) {
            if ($milestone->due_date === null) {
                continue;
            }
            $d = CarbonImmutable::instance($milestone->due_date);
            $bar = $computeBar($d, $d);
            $rows[] = [
                'type' => 'milestone',
                'title' => $milestone->title,
                'color' => '#25B987',
                'left_pct' => $bar['left_pct'],
                'width_pct' => $bar['width_pct'],
                'date_label' => $d->format('d M'),
                'is_completed' => $milestone->isCompleted(),
            ];
        }

        foreach ($tasks as $task) {
            if ($task->scheduled_date === null && $task->due_date === null) {
                continue;
            }
            $s = $task->scheduled_date ? CarbonImmutable::instance($task->scheduled_date) : null;
            $e = $task->due_date ? CarbonImmutable::instance($task->due_date) : null;
            $bar = $computeBar($s, $e);
            $rows[] = [
                'type' => 'task',
                'title' => $task->title,
                'color' => $task->isCompleted() ? '#25B987' : '#8C68F2',
                'left_pct' => $bar['left_pct'],
                'width_pct' => $bar['width_pct'],
                'date_label' => $s && $e && ! $s->isSameDay($e)
                    ? $s->format('d M').' – '.$e->format('d M')
                    : ($e ?? $s)->format('d M'),
                'is_completed' => $task->isCompleted(),
            ];
        }

        return [
            'window_start' => $windowStart->format('d M Y'),
            'window_end' => $windowEnd->format('d M Y'),
            'ticks' => $ticks,
            'rows' => $rows,
        ];
    }
}
