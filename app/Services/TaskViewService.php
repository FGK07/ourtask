<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectStatus;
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
     * Query Inbox tasks (project_id IS NULL and status != completed).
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
     * Query Today and Overdue tasks using the user's timezone, excluding archived projects.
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
            ->whereDate('due_date', '=', $localToday);

        $this->applyCommonFilters($overdueQuery, $filters);
        $this->applyCommonFilters($todayQuery, $filters);

        return [
            'local_today' => $localToday,
            'overdue' => $overdueQuery->orderBy('due_date')->orderByDesc('created_at')->get(),
            'today' => $todayQuery->orderByDesc('created_at')->get(),
        ];
    }

    /**
     * Query Upcoming tasks (due_date > user_local_today), grouped by YYYY-MM-DD, excluding archived projects.
     *
     * @param  array<string, mixed>  $filters
     * @return SupportCollection<string, Collection<int, Task>>
     */
    public function upcoming(User $user, array $filters = []): SupportCollection
    {
        $localToday = $this->userLocalToday($user);

        $query = $this->activeScopeTaskQuery($user)
            ->where('status', '!=', TaskStatus::Completed)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>', $localToday);

        $this->applyCommonFilters($query, $filters);

        return $query
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get()
            ->groupBy(fn (Task $task): string => $task->due_date?->toDateString() ?? '');
    }

    /**
     * Query All Tasks across Inbox and active projects without duplicates.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Task>
     */
    public function allTasks(User $user, array $filters = []): Collection
    {
        $query = $this->activeScopeTaskQuery($user);

        $this->applyCompletionFilter($query, $filters);
        $this->applyCommonFilters($query, $filters);

        if (! empty($filters['project_id'])) {
            $query->where('project_id', (int) $filters['project_id']);
        }

        return $query
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get();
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
     * Apply optional priority filter.
     *
     * @param  Builder<Task>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyCommonFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }
    }
}
