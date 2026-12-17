<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MilestoneStatus;
use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use NoDiscard;

class ProjectService
{
    public const int FREE_ACTIVE_PROJECT_LIMIT = 3;

    /**
     * Check whether the user is allowed to have another active project.
     */
    #[NoDiscard]
    public function canActivateProject(User $user): bool
    {
        if ($user->isPro()) {
            return true;
        }

        $activeCount = Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Active)
            ->count();

        return $activeCount < self::FREE_ACTIVE_PROJECT_LIMIT;
    }

    /**
     * Return Freemium quota summary for the Projects UI.
     *
     * @return array{used: int, limit: int|null, is_pro: bool, can_create: bool}
     */
    public function quotaSummary(User $user): array
    {
        $used = Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Active)
            ->count();

        $isPro = $user->isPro();

        return [
            'used' => $used,
            'limit' => $isPro ? null : self::FREE_ACTIVE_PROJECT_LIMIT,
            'is_pro' => $isPro,
            'can_create' => $isPro || $used < self::FREE_ACTIVE_PROJECT_LIMIT,
        ];
    }

    /**
     * List active projects for the given user with open task counts.
     *
     * @return Collection<int, Project>
     */
    public function listActive(User $user): Collection
    {
        return Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Active)
            ->withCount([
                'tasks as open_tasks_count' => fn ($query) => $query
                    ->whereNull('parent_task_id')
                    ->where('status', '!=', TaskStatus::Completed),
                'milestones as milestones_count',
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * List archived projects for the given user.
     *
     * @return Collection<int, Project>
     */
    public function listArchived(User $user): Collection
    {
        return Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Archived)
            ->withCount([
                'tasks',
                'milestones as milestones_count',
            ])
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * List projects for the workspace with task/milestone counts, filters, and sorting.
     *
     * @param  array{status?: string, priority?: string, search?: string, sort?: string}  $filters
     * @return \Illuminate\Support\Collection<int, Project>
     */
    public function listFiltered(User $user, array $filters = []): \Illuminate\Support\Collection
    {
        $projects = Project::query()
            ->where('user_id', $user->id)
            ->withCount([
                'tasks as total_tasks_count' => fn ($q) => $q->whereNull('parent_task_id'),
                'tasks as completed_tasks_count' => fn ($q) => $q
                    ->whereNull('parent_task_id')
                    ->where('status', TaskStatus::Completed),
                'milestones as milestones_count',
                'milestones as completed_milestones_count' => fn ($q) => $q
                    ->where('status', MilestoneStatus::Completed),
            ])
            ->get();

        $statusFilter = $filters['status'] ?? 'all';
        if ($statusFilter !== 'all') {
            $projects = $projects->filter(
                fn (Project $p): bool => $p->status->value === $statusFilter
            );
        }

        $priorityFilter = $filters['priority'] ?? 'all';
        if ($priorityFilter !== 'all') {
            $projects = $projects->filter(
                fn (Project $p): bool => ($p->priority?->value ?? ProjectPriority::Medium->value) === $priorityFilter
            );
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $projects = $projects->filter(
                fn (Project $p): bool => str_contains(mb_strtolower($p->name), $needle)
                    || str_contains(mb_strtolower((string) $p->description), $needle)
                    || str_contains(mb_strtolower((string) $p->objective), $needle)
            );
        }

        $sort = $filters['sort'] ?? 'newest';

        $sorted = match ($sort) {
            'due_date' => $projects->sortBy(
                fn (Project $p): string => $p->due_date?->format('Y-m-d') ?? '9999-12-31'
            ),
            'progress' => $projects->sortByDesc(function (Project $p): float {
                $total = (int) $p->total_tasks_count;

                return $total > 0 ? ((int) $p->completed_tasks_count / $total) : -1.0;
            }),
            default => $projects->sortByDesc('created_at'),
        };

        return $sorted->values();
    }

    /**
     * Create a new project for the given user.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function createProject(User $user, array $data): Project
    {
        return DB::transaction(function () use ($user, $data): Project {
            $status = isset($data['status'])
                ? ($data['status'] instanceof ProjectStatus ? $data['status'] : ProjectStatus::from((string) $data['status']))
                : ProjectStatus::Active;

            if ($status === ProjectStatus::Active && ! $this->canActivateProject($user)) {
                throw new AuthorizationException(__('ourtask.projects.free_limit_reached'));
            }

            $priority = isset($data['priority'])
                ? ($data['priority'] instanceof ProjectPriority ? $data['priority'] : ProjectPriority::from((string) $data['priority']))
                : ProjectPriority::Medium;

            $now = now();

            return $user->projects()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'objective' => $data['objective'] ?? null,
                'status' => $status,
                'priority' => $priority,
                'color' => $data['color'] ?? '#7655D9',
                'icon' => $data['icon'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'completed_at' => $status === ProjectStatus::Completed ? $now : null,
                'archived_at' => $status === ProjectStatus::Archived ? $now : null,
                'status_changed_at' => $now,
            ]);
        });
    }

    /**
     * Alias for createProject to preserve backwards compatibility.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function create(User $user, array $data): Project
    {
        return $this->createProject($user, $data);
    }

    /**
     * Update an existing project.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function updateProject(Project $project, array $data, bool $forceComplete = false): Project
    {
        return DB::transaction(function () use ($project, $data, $forceComplete): Project {
            if (array_key_exists('status', $data) && $data['status'] !== null) {
                $targetStatus = $data['status'] instanceof ProjectStatus
                    ? $data['status']
                    : ProjectStatus::from((string) $data['status']);

                if ($targetStatus !== $project->status) {
                    $this->changeStatus($project, $targetStatus, $forceComplete);
                    $project->refresh();
                }
            }

            $priority = array_key_exists('priority', $data) && $data['priority'] !== null
                ? ($data['priority'] instanceof ProjectPriority ? $data['priority'] : ProjectPriority::from((string) $data['priority']))
                : $project->priority;

            $project->fill([
                'name' => $data['name'] ?? $project->name,
                'description' => array_key_exists('description', $data) ? $data['description'] : $project->description,
                'objective' => array_key_exists('objective', $data) ? $data['objective'] : $project->objective,
                'priority' => $priority,
                'color' => $data['color'] ?? $project->color,
                'icon' => array_key_exists('icon', $data) ? $data['icon'] : $project->icon,
                'start_date' => array_key_exists('start_date', $data) ? $data['start_date'] : $project->start_date,
                'due_date' => array_key_exists('due_date', $data) ? $data['due_date'] : $project->due_date,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $project->notes,
            ]);
            $project->save();

            return $project->refresh();
        });
    }

    /**
     * Alias for updateProject to preserve backwards compatibility.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function update(Project $project, array $data): Project
    {
        return $this->updateProject($project, $data);
    }

    /**
     * Determine whether the project has any incomplete top-level tasks.
     */
    public function hasIncompleteTasks(Project $project): bool
    {
        return $project->tasks()
            ->whereNull('parent_task_id')
            ->where('status', '!=', TaskStatus::Completed)
            ->exists();
    }

    /**
     * Transition a project's status while maintaining timestamps and Freemium rules.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function changeStatus(Project $project, ProjectStatus $newStatus, bool $forceComplete = false): Project
    {
        return DB::transaction(function () use ($project, $newStatus, $forceComplete): Project {
            if ($newStatus === ProjectStatus::Active && $project->status !== ProjectStatus::Active) {
                $owner = $project->user ?? User::query()->findOrFail($project->user_id);
                if (! $this->canActivateProject($owner)) {
                    throw new AuthorizationException(__('ourtask.projects.free_limit_reached'));
                }
            }

            if ($newStatus === ProjectStatus::Completed && ! $forceComplete && $this->hasIncompleteTasks($project)) {
                throw ValidationException::withMessages([
                    'status' => __('ourtask.projects.incomplete_tasks_confirm'),
                ]);
            }

            $now = now();

            $project->status = $newStatus;
            $project->status_changed_at = $now;

            if ($newStatus === ProjectStatus::Completed) {
                $project->completed_at = $now;
                $project->archived_at = null;
            } elseif ($newStatus === ProjectStatus::Archived) {
                $project->archived_at = $now;
            } else {
                $project->completed_at = null;
                $project->archived_at = null;
            }

            $project->save();

            return $project->refresh();
        });
    }

    /**
     * Archive a project (retains all tasks and history, excludes from active count).
     */
    public function archive(Project $project): Project
    {
        return $this->changeStatus($project, ProjectStatus::Archived);
    }

    /**
     * Unarchive a project back to active status (enforces Free tier active limit).
     *
     * @throws AuthorizationException
     */
    public function unarchive(Project $project): Project
    {
        return $this->changeStatus($project, ProjectStatus::Active);
    }

    /**
     * Duplicate a project's structure, milestones, and optionally its tasks as Todo.
     *
     * @throws AuthorizationException
     */
    public function duplicateProject(Project $project, bool $includeTasks = false): Project
    {
        return DB::transaction(function () use ($project, $includeTasks): Project {
            $owner = $project->user ?? User::query()->findOrFail($project->user_id);

            if (! $this->canActivateProject($owner)) {
                throw new AuthorizationException(__('ourtask.projects.free_limit_reached'));
            }

            $suffix = ' (Copy)';
            $baseName = Str::limit($project->name, 150 - mb_strlen($suffix), '');
            $now = now();

            $copy = $owner->projects()->create([
                'name' => $baseName.$suffix,
                'description' => $project->description,
                'objective' => $project->objective,
                'status' => ProjectStatus::Active,
                'priority' => $project->priority ?? ProjectPriority::Medium,
                'color' => $project->color,
                'icon' => $project->icon,
                'start_date' => $project->start_date,
                'due_date' => $project->due_date,
                'notes' => $project->notes,
                'completed_at' => null,
                'archived_at' => null,
                'status_changed_at' => $now,
            ]);

            $milestones = $project->milestones()->get();
            foreach ($milestones as $milestone) {
                $copiedMilestone = new ProjectMilestone([
                    'project_id' => $copy->id,
                    'title' => $milestone->title,
                    'description' => $milestone->description,
                    'due_date' => $milestone->due_date,
                    'status' => MilestoneStatus::NotStarted,
                    'sort_order' => $milestone->sort_order,
                    'completed_at' => null,
                ]);
                $copiedMilestone->user_id = $owner->id;
                $copiedMilestone->save();
            }

            if ($includeTasks) {
                $parentTasks = $project->tasks()
                    ->whereNull('parent_task_id')
                    ->with('subtasks')
                    ->get();

                foreach ($parentTasks as $task) {
                    $copiedParent = new Task([
                        'project_id' => $copy->id,
                        'title' => $task->title,
                        'description' => $task->description,
                        'notes' => $task->notes,
                        'labels' => $task->labels,
                        'status' => TaskStatus::Todo,
                        'priority' => $task->priority,
                        'scheduled_date' => $task->scheduled_date,
                        'due_date' => $task->due_date,
                        'recurrence_rule' => $task->recurrence_rule,
                        'completed_at' => null,
                        'status_changed_at' => $now,
                    ]);
                    $copiedParent->user_id = $owner->id;
                    $copiedParent->save();

                    foreach ($task->subtasks as $subtask) {
                        $copiedSub = new Task([
                            'project_id' => $copy->id,
                            'parent_task_id' => $copiedParent->id,
                            'title' => $subtask->title,
                            'description' => $subtask->description,
                            'status' => TaskStatus::Todo,
                            'priority' => $subtask->priority,
                            'due_date' => $subtask->due_date,
                            'completed_at' => null,
                            'status_changed_at' => $now,
                        ]);
                        $copiedSub->user_id = $owner->id;
                        $copiedSub->save();
                    }
                }
            }

            return $copy->refresh();
        });
    }

    /**
     * Delete a project safely: either detach its tasks (project_id = NULL) or delete them.
     */
    public function deleteProject(Project $project, bool $deleteTasks = false): void
    {
        DB::transaction(function () use ($project, $deleteTasks): void {
            if ($deleteTasks) {
                $project->tasks()->delete();
            } else {
                $project->tasks()->update(['project_id' => null]);
            }

            $project->delete();
        });
    }

    /**
     * Alias for deleteProject to preserve backwards compatibility.
     */
    public function delete(Project $project, bool $deleteTasks = false): void
    {
        $this->deleteProject($project, $deleteTasks);
    }

    /**
     * Create a new milestone inside a project.
     *
     * @param  array<string, mixed>  $data
     */
    public function createMilestone(Project $project, array $data): ProjectMilestone
    {
        return DB::transaction(function () use ($project, $data): ProjectMilestone {
            $status = isset($data['status'])
                ? ($data['status'] instanceof MilestoneStatus ? $data['status'] : MilestoneStatus::from((string) $data['status']))
                : MilestoneStatus::NotStarted;

            $maxOrder = (int) ($project->milestones()->max('sort_order') ?? 0);

            $milestone = new ProjectMilestone([
                'project_id' => $project->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'status' => $status,
                'sort_order' => $data['sort_order'] ?? ($maxOrder + 1),
                'completed_at' => $status === MilestoneStatus::Completed ? now() : null,
            ]);
            $milestone->user_id = $project->user_id;
            $milestone->save();

            return $milestone;
        });
    }

    /**
     * Update an existing milestone.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMilestone(ProjectMilestone $milestone, array $data): ProjectMilestone
    {
        return DB::transaction(function () use ($milestone, $data): ProjectMilestone {
            $status = array_key_exists('status', $data) && $data['status'] !== null
                ? ($data['status'] instanceof MilestoneStatus ? $data['status'] : MilestoneStatus::from((string) $data['status']))
                : $milestone->status;

            $completedAt = $milestone->completed_at;
            if ($status === MilestoneStatus::Completed && $milestone->status !== MilestoneStatus::Completed) {
                $completedAt = now();
            } elseif ($status !== MilestoneStatus::Completed) {
                $completedAt = null;
            }

            $milestone->fill([
                'title' => $data['title'] ?? $milestone->title,
                'description' => array_key_exists('description', $data) ? $data['description'] : $milestone->description,
                'due_date' => array_key_exists('due_date', $data) ? $data['due_date'] : $milestone->due_date,
                'status' => $status,
                'sort_order' => $data['sort_order'] ?? $milestone->sort_order,
                'completed_at' => $completedAt,
            ]);
            $milestone->save();

            return $milestone->refresh();
        });
    }

    /**
     * Update a milestone's status directly.
     */
    public function updateMilestoneStatus(ProjectMilestone $milestone, MilestoneStatus $status): ProjectMilestone
    {
        return $this->updateMilestone($milestone, ['status' => $status]);
    }

    /**
     * Cycle a milestone's status: NotStarted -> InProgress -> Completed -> NotStarted.
     */
    public function toggleMilestoneStatus(ProjectMilestone $milestone): ProjectMilestone
    {
        $nextStatus = match ($milestone->status) {
            MilestoneStatus::NotStarted => MilestoneStatus::InProgress,
            MilestoneStatus::InProgress => MilestoneStatus::Completed,
            MilestoneStatus::Completed => MilestoneStatus::NotStarted,
        };

        return $this->updateMilestoneStatus($milestone, $nextStatus);
    }

    /**
     * Delete a milestone.
     */
    public function deleteMilestone(ProjectMilestone $milestone): void
    {
        DB::transaction(function () use ($milestone): void {
            $milestone->delete();
        });
    }
}
