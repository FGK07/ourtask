<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class TaskViewService
{
    /**
     * Resolve the current local date (YYYY-MM-DD) in the user's configured timezone.
     */
    public function userLocalToday(User $user): string
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');

        return CarbonImmutable::now($timezone)->toDateString();
    }

    /**
     * Query unscheduled tasks (no scheduled_date and no due_date, not completed, excluding archived projects).
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Task>
     */
    public function unscheduled(User $user, array $filters = []): Collection
    {
        $query = $this->activeScopeTaskQuery($user)
            ->whereNull('scheduled_date')
            ->whereNull('due_date');

        $this->applyCompletionFilter($query, $filters);
        $this->applyCommonFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? 'newest');

        return $query->get();
    }

    /**
     * Legacy helper: query tasks without a project (project_id IS NULL).
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Task>
     */
    public function inbox(User $user, array $filters = []): Collection
    {
        $query = $this->baseTaskQuery($user)
            ->whereNull('project_id');

        $this->applyCompletionFilter($query, $filters);
        $this->applyCommonFilters($query, $filters);

        return $query
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Query Today and Overdue tasks using scheduled_date or due_date in the user's timezone.
     *
     * @param  array<string, mixed>  $filters
     * @return array{local_today: string, overdue: Collection<int, Task>, today: Collection<int, Task>}
     */
    public function today(User $user, array $filters = []): array
    {
        $localToday = $this->userLocalToday($user);

        $overdueQuery = $this->activeScopeTaskQuery($user)
            ->where('status', '!=', TaskStatus::Completed)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $localToday);

        $todayQuery = $this->activeScopeTaskQuery($user)
            ->where('status', '!=', TaskStatus::Completed)
            ->where(function (Builder $q) use ($localToday): void {
                $q->whereDate('due_date', '=', $localToday)
                    ->orWhere(function (Builder $sq) use ($localToday): void {
                        $sq->whereDate('scheduled_date', '=', $localToday)
                            ->where(function (Builder $dq) use ($localToday): void {
                                $dq->whereNull('due_date')
                                    ->orWhereDate('due_date', '>=', $localToday);
                            });
                    });
            });

        $this->applyCommonFilters($overdueQuery, $filters);
        $this->applyCommonFilters($todayQuery, $filters);
        $this->applySort($todayQuery, $filters['sort'] ?? 'newest');

        return [
            'local_today' => $localToday,
            'overdue' => $overdueQuery->orderBy('due_date')->orderByDesc('created_at')->get(),
            'today' => $todayQuery->get(),
        ];
    }

    /**
     * Query Upcoming tasks (scheduled_date > today or due_date > today), grouped by YYYY-MM-DD.
     *
     * @param  array<string, mixed>  $filters
     * @return SupportCollection<string, Collection<int, Task>>
     */
    public function upcoming(User $user, array $filters = []): SupportCollection
    {
        $localToday = $this->userLocalToday($user);

        $query = $this->activeScopeTaskQuery($user)
            ->where('status', '!=', TaskStatus::Completed)
            ->where(function (Builder $q) use ($localToday): void {
                $q->whereDate('due_date', '>', $localToday)
                    ->orWhere(function (Builder $sq) use ($localToday): void {
                        $sq->whereDate('scheduled_date', '>', $localToday)
                            ->whereNull('due_date');
                    });
            });

        $this->applyCommonFilters($query, $filters);

        return $query
            ->orderByRaw('COALESCE(due_date, scheduled_date) ASC')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy(fn (Task $task): string => ($task->due_date ?? $task->scheduled_date)?->toDateString() ?? '');
    }

    /**
     * Query Completed tasks ordered by most recently completed.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Task>
     */
    public function completed(User $user, array $filters = []): Collection
    {
        $query = $this->activeScopeTaskQuery($user)
            ->where('status', TaskStatus::Completed);

        $this->applyCommonFilters($query, $filters);

        return $query
            ->orderByDesc('completed_at')
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * Query All Tasks across active projects without duplicates.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Task>
     */
    public function allTasks(User $user, array $filters = []): Collection
    {
        $query = $this->activeScopeTaskQuery($user);

        $this->applyCompletionFilter($query, $filters);
        $this->applyCommonFilters($query, $filters);
        $this->applySort($query, $filters['sort'] ?? 'due_date');

        return $query->get();
    }

    /**
     * Query tasks belonging to a specific project.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Task>
     */
    public function projectTasks(Project $project, array $filters = []): Collection
    {
        $query = Task::query()
            ->where('user_id', $project->user_id)
            ->where('project_id', $project->id)
            ->whereNull('parent_task_id')
            ->with(['project', 'subtasks']);

        $this->applyCompletionFilter($query, $filters);
        $this->applyCommonFilters($query, $filters);

        return $query
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [TaskStatus::Completed->value])
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Collect distinct labels used across a user's tasks for filter dropdowns.
     *
     * @return array<int, string>
     */
    public function availableLabels(User $user): array
    {
        return Task::query()
            ->where('user_id', $user->id)
            ->whereNull('parent_task_id')
            ->whereNotNull('labels')
            ->pluck('labels')
            ->flatten()
            ->filter(fn (mixed $label): bool => is_string($label) && trim($label) !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Base query for root tasks with eager-loaded relationships.
     *
     * @return Builder<Task>
     */
    private function baseTaskQuery(User $user): Builder
    {
        return Task::query()
            ->where('user_id', $user->id)
            ->whereNull('parent_task_id')
            ->with(['project', 'subtasks']);
    }

    /**
     * Base query excluding tasks belonging to archived projects.
     *
     * @return Builder<Task>
     */
    private function activeScopeTaskQuery(User $user): Builder
    {
        return $this->baseTaskQuery($user)
            ->where(function (Builder $query): void {
                $query->whereNull('project_id')
                    ->orWhereHas('project', function (Builder $projectQuery): void {
                        $projectQuery->where('status', ProjectStatus::Active);
                    });
            });
    }

    /**
     * Apply completion filter (default hides completed tasks unless show_completed is truthy).
     *
     * @param  Builder<Task>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyCompletionFilter(Builder $query, array $filters): void
    {
        $showCompleted = filter_var($filters['show_completed'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $showCompleted) {
            $query->where('status', '!=', TaskStatus::Completed);
        }
    }

    /**
     * Apply optional status, priority, project, and label filters.
     *
     * @param  Builder<Task>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyCommonFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['project_id'])) {
            $query->where('project_id', (int) $filters['project_id']);
        }

        if (! empty($filters['label'])) {
            $query->whereJsonContains('labels', (string) $filters['label']);
        }
    }

    /**
     * Apply sort ordering to task queries.
     *
     * @param  Builder<Task>  $query
     */
    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'due_date' => $query
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->orderByDesc('created_at'),
            'scheduled_date' => $query
                ->orderByRaw('CASE WHEN scheduled_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('scheduled_date')
                ->orderByDesc('created_at'),
            'priority' => $query
                ->orderByRaw(sprintf(
                    "CASE priority WHEN '%s' THEN 0 WHEN '%s' THEN 1 WHEN '%s' THEN 2 WHEN '%s' THEN 3 ELSE 4 END",
                    TaskPriority::Urgent->value,
                    TaskPriority::High->value,
                    TaskPriority::Medium->value,
                    TaskPriority::Low->value,
                ))
                ->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }
}
