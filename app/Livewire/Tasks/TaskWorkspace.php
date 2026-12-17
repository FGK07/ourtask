<?php

declare(strict_types=1);

namespace App\Livewire\Tasks;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use App\Services\TaskViewService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class TaskWorkspace extends Component
{
    public string $view = 'today';

    public string $tab = 'today';

    public string $viewMode = 'list';

    public string $search = '';

    public string $priorityFilter = '';

    public string $projectFilter = '';

    public bool $showCompleted = false;

    public string $newTitle = '';

    public string $newDueDate = '';

    public string $newPriority = 'none';

    public string $newProjectId = '';

    public ?int $editingTaskId = null;

    public string $editTitle = '';

    public string $editDescription = '';

    public string $editDueDate = '';

    public string $editPriority = 'none';

    public string $editStatus = 'todo';

    public string $editProjectId = '';

    /** @var array<int, string> */
    public array $subtaskTitles = [];

    /** @var array<int, bool> */
    public array $expandedSubtasks = [];

    public string $inboxFilter = 'all';

    public string $inboxSort = 'newest';

    public ?int $selectedInboxTaskId = null;

    public string $inspectorTitle = '';

    public string $inspectorDescription = '';

    public string $inspectorDueDate = '';

    public string $inspectorPriority = 'none';

    public string $inspectorProjectId = '';

    /**
     * @param  array<string, mixed>  $filters
     */
    public function mount(string $view = 'today', array $filters = []): void
    {
        $this->view = in_array($view, ['inbox', 'today', 'upcoming', 'all', 'completed'], true) ? $view : 'today';
        $this->search = (string) ($filters['q'] ?? '');
        $this->priorityFilter = (string) ($filters['priority'] ?? '');
        $this->projectFilter = isset($filters['project_id']) ? (string) $filters['project_id'] : '';
        $this->showCompleted = ! empty($filters['show_completed']) || $this->view === 'completed';

        if ($this->view === 'completed') {
            $this->view = 'all';
            $this->showCompleted = true;
            $this->tab = 'completed';
        } elseif ($this->view === 'all' && $this->showCompleted) {
            $this->tab = 'completed';
        } else {
            $this->tab = $this->view;
        }
    }

    #[On('task-created')]
    public function refreshTasks(): void
    {
        // Re-render triggered automatically
    }

    public function setTab(string $tab): void
    {
        if ($tab === 'board') {
            $this->tab = 'board';
            $this->viewMode = 'board';
            $this->view = 'all';
            $this->showCompleted = true;

            return;
        }

        if ($tab === 'completed') {
            $this->tab = 'completed';
            $this->view = 'all';
            $this->showCompleted = true;
            $this->viewMode = 'list';

            return;
        }

        $resolved = in_array($tab, ['inbox', 'today', 'upcoming', 'all'], true) ? $tab : 'today';
        $this->tab = $resolved;
        $this->view = $resolved;
        $this->showCompleted = false;
        $this->viewMode = 'list';
    }

    public function switchTab(string $tab): void
    {
        $this->setTab($tab);
    }

    public function setViewMode(string $mode): void
    {
        if ($mode === 'board') {
            $this->setTab('board');

            return;
        }

        $this->viewMode = 'list';
        if ($this->tab === 'board') {
            $this->setTab('today');
        }
    }

    public function moveTask(int $taskId, string $targetColumn, TaskService $taskService): void
    {
        try {
            $task = Task::query()->findOrFail($taskId);
            Gate::authorize('update', $task);

            $targetStatus = match ($targetColumn) {
                'todo' => TaskStatus::Todo,
                'in_progress' => TaskStatus::InProgress,
                'completed' => TaskStatus::Completed,
                default => null,
            };

            if ($targetStatus === null) {
                return;
            }

            if ($targetStatus === TaskStatus::Completed) {
                $taskService->complete($task);
                $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.completed_notice'));
            } elseif ($task->isCompleted() && $targetStatus === TaskStatus::Todo) {
                $taskService->reopen($task);
                $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.reopened_notice'));
            } else {
                $taskService->update($task, ['status' => $targetStatus]);
                $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.updated'));
            }
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function createTask(TaskService $taskService): void
    {
        $user = Auth::user();

        try {
            $validated = $this->validate([
                'newTitle' => ['required', 'string', 'max:255'],
                'newDueDate' => ['nullable', 'date_format:Y-m-d'],
                'newPriority' => ['required', Rule::enum(TaskPriority::class)],
                'newProjectId' => [
                    'nullable',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'newTitle.required' => __('ourtask.validation.task_title_required'),
                'newTitle.max' => __('ourtask.validation.task_title_max'),
                'newDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'newPriority.enum' => __('ourtask.validation.task_priority_invalid'),
                'newProjectId.exists' => __('ourtask.validation.project_not_found'),
            ]);

            $taskService->create($user, [
                'title' => $validated['newTitle'],
                'due_date' => $validated['newDueDate'] !== '' ? $validated['newDueDate'] : null,
                'priority' => $validated['newPriority'],
                'project_id' => $validated['newProjectId'] !== '' && $validated['newProjectId'] !== null
                    ? (int) $validated['newProjectId']
                    : null,
            ]);

            $this->reset(['newTitle', 'newDueDate', 'newPriority', 'newProjectId']);
            $this->newPriority = TaskPriority::None->value;

            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.created'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleComplete(int $taskId, TaskService $taskService): void
    {
        try {
            $task = Task::query()->findOrFail($taskId);
            Gate::authorize('update', $task);

            if ($task->isCompleted()) {
                $taskService->reopen($task);
                $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.reopened_notice'));
            } else {
                $taskService->complete($task);
                $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.completed_notice'));
            }
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function startEdit(int $taskId): void
    {
        $task = Task::query()->findOrFail($taskId);
        Gate::authorize('view', $task);

        $this->editingTaskId = $task->id;
        $this->editTitle = $task->title;
        $this->editDescription = (string) ($task->description ?? '');
        $this->editDueDate = $task->due_date?->format('Y-m-d') ?? '';
        $this->editPriority = $task->priority->value;
        $this->editStatus = $task->status->value;
        $this->editProjectId = $task->project_id !== null ? (string) $task->project_id : '';
    }

    public function cancelEdit(): void
    {
        $this->editingTaskId = null;
    }

    public function updateTask(TaskService $taskService): void
    {
        if ($this->editingTaskId === null) {
            return;
        }

        $user = Auth::user();

        try {
            $task = Task::query()->findOrFail($this->editingTaskId);
            Gate::authorize('update', $task);

            $validated = $this->validate([
                'editTitle' => ['required', 'string', 'max:255'],
                'editDescription' => ['nullable', 'string'],
                'editDueDate' => ['nullable', 'date_format:Y-m-d'],
                'editPriority' => ['required', Rule::enum(TaskPriority::class)],
                'editStatus' => ['required', Rule::enum(TaskStatus::class)],
                'editProjectId' => [
                    'nullable',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'editTitle.required' => __('ourtask.validation.task_title_required'),
                'editTitle.max' => __('ourtask.validation.task_title_max'),
                'editDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'editPriority.enum' => __('ourtask.validation.task_priority_invalid'),
                'editStatus.enum' => __('ourtask.validation.task_status_invalid'),
                'editProjectId.exists' => __('ourtask.validation.project_not_found'),
            ]);

            $taskService->update($task, [
                'title' => $validated['editTitle'],
                'description' => $validated['editDescription'] !== '' ? $validated['editDescription'] : null,
                'due_date' => $validated['editDueDate'] !== '' ? $validated['editDueDate'] : null,
                'priority' => $validated['editPriority'],
                'status' => $validated['editStatus'],
                'project_id' => $validated['editProjectId'] !== '' && $validated['editProjectId'] !== null
                    ? (int) $validated['editProjectId']
                    : null,
            ]);

            $this->editingTaskId = null;
            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.updated'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteTask(int $taskId, TaskService $taskService): void
    {
        try {
            $task = Task::query()->findOrFail($taskId);
            Gate::authorize('delete', $task);

            $taskService->delete($task);

            if ($this->editingTaskId === $taskId) {
                $this->editingTaskId = null;
            }

            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.deleted'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleSubtasks(int $taskId): void
    {
        $this->expandedSubtasks[$taskId] = ! ($this->expandedSubtasks[$taskId] ?? false);
    }

    public function addSubtask(int $parentTaskId, TaskService $taskService): void
    {
        $user = Auth::user();

        try {
            $parent = Task::query()->findOrFail($parentTaskId);
            Gate::authorize('update', $parent);

            $title = trim((string) ($this->subtaskTitles[$parentTaskId] ?? ''));
            if ($title === '') {
                throw ValidationException::withMessages([
                    "subtaskTitles.{$parentTaskId}" => __('ourtask.validation.task_title_required'),
                ]);
            }

            $taskService->create($user, [
                'title' => $title,
                'parent_task_id' => $parent->id,
                'project_id' => $parent->project_id,
            ]);

            $this->subtaskTitles[$parentTaskId] = '';
            $this->expandedSubtasks[$parentTaskId] = true;

            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.created'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleSubtaskComplete(int $subtaskId, TaskService $taskService): void
    {
        $this->toggleComplete($subtaskId, $taskService);
    }

    public function deleteSubtask(int $subtaskId, TaskService $taskService): void
    {
        $this->deleteTask($subtaskId, $taskService);
    }

    public function setInboxFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'unprocessed', 'processed', 'archived'], true)) {
            $this->inboxFilter = $filter;
        }
    }

    public function selectInboxTask(int $taskId): void
    {
        $task = Task::query()->with(['subtasks', 'project'])->findOrFail($taskId);
        Gate::authorize('view', $task);

        $this->selectedInboxTaskId = $task->id;
        $this->inspectorTitle = $task->title;
        $this->inspectorDescription = (string) ($task->description ?? '');
        $this->inspectorDueDate = $task->due_date?->format('Y-m-d') ?? '';
        $this->inspectorPriority = $task->priority->value;
        $this->inspectorProjectId = $task->project_id !== null ? (string) $task->project_id : '';
    }

    public function closeInboxInspector(): void
    {
        $this->selectedInboxTaskId = null;
    }

    public function moveToTasksNotice(): void
    {
        $this->selectedInboxTaskId = null;
        $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.moved_to_tasks_notice'));
    }

    public function saveInboxInspector(TaskService $taskService): void
    {
        if ($this->selectedInboxTaskId === null) {
            return;
        }

        $user = Auth::user();

        try {
            $task = Task::query()->findOrFail($this->selectedInboxTaskId);
            Gate::authorize('update', $task);

            $validated = $this->validate([
                'inspectorTitle' => ['required', 'string', 'max:255'],
                'inspectorDescription' => ['nullable', 'string'],
                'inspectorDueDate' => ['nullable', 'date_format:Y-m-d'],
                'inspectorPriority' => ['required', Rule::enum(TaskPriority::class)],
                'inspectorProjectId' => [
                    'nullable',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'inspectorTitle.required' => __('ourtask.validation.task_title_required'),
                'inspectorTitle.max' => __('ourtask.validation.task_title_max'),
                'inspectorDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'inspectorPriority.enum' => __('ourtask.validation.task_priority_invalid'),
                'inspectorProjectId.exists' => __('ourtask.validation.project_not_found'),
            ]);

            $targetProjectId = $validated['inspectorProjectId'] !== '' && $validated['inspectorProjectId'] !== null
                ? (int) $validated['inspectorProjectId']
                : null;

            $updated = $taskService->update($task, [
                'title' => $validated['inspectorTitle'],
                'description' => $validated['inspectorDescription'] !== '' ? $validated['inspectorDescription'] : null,
                'due_date' => $validated['inspectorDueDate'] !== '' ? $validated['inspectorDueDate'] : null,
                'priority' => $validated['inspectorPriority'],
                'project_id' => $targetProjectId,
            ]);

            if ($targetProjectId !== null) {
                $projectName = Project::query()->find($targetProjectId)?->name ?? '';
                $this->selectedInboxTaskId = null;
                $this->dispatch('notify', type: 'success', message: __('ourtask.inbox.moved_to_project_notice', ['project' => $projectName]));
            } else {
                $this->inspectorTitle = $updated->title;
                $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.updated'));
            }
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function moveInboxTaskToProject(TaskService $taskService): void
    {
        $this->saveInboxInspector($taskService);
    }

    public function render(TaskViewService $taskViewService): View
    {
        $user = Auth::user();
        $localToday = $taskViewService->userLocalToday($user);

        $filters = [
            'priority' => $this->priorityFilter !== '' ? $this->priorityFilter : null,
            'project_id' => $this->projectFilter !== '' ? (int) $this->projectFilter : null,
            'show_completed' => $this->showCompleted,
        ];

        $overdue = collect();
        $groupedTasks = collect();
        $inboxGroups = collect();
        $selectedInboxTask = null;
        $inboxCounts = ['all' => 0, 'unprocessed' => 0, 'processed' => 0, 'archived' => 0];

        if ($this->view === 'today') {
            $data = $taskViewService->today($user, $filters);
            $overdue = $data['overdue'];
            $tasks = $data['today'];
        } elseif ($this->view === 'upcoming') {
            $groupedTasks = $taskViewService->upcoming($user, $filters);
            $tasks = $groupedTasks->flatten(1);
        } elseif ($this->view === 'inbox') {
            $allInbox = $taskViewService->inbox($user, ['show_completed' => true]);
            $archiveCutoff = now()->subDays(7);

            $inboxCounts = [
                'all' => $allInbox->count(),
                'unprocessed' => $allInbox->filter(fn (Task $t): bool => ! $t->isCompleted())->count(),
                'processed' => $allInbox->filter(fn (Task $t): bool => $t->isCompleted())->count(),
                'archived' => $allInbox->filter(fn (Task $t): bool => $t->isCompleted() && $t->completed_at !== null && $t->completed_at->lt($archiveCutoff))->count(),
            ];

            $tasks = match ($this->inboxFilter) {
                'unprocessed' => $allInbox->filter(fn (Task $t): bool => ! $t->isCompleted())->values(),
                'processed' => $allInbox->filter(fn (Task $t): bool => $t->isCompleted())->values(),
                'archived' => $allInbox->filter(fn (Task $t): bool => $t->isCompleted() && $t->completed_at !== null && $t->completed_at->lt($archiveCutoff))->values(),
                default => $allInbox,
            };
        } else {
            $tasks = $taskViewService->allTasks($user, $filters);
        }

        if ($this->search !== '') {
            $needle = mb_strtolower($this->search);
            $filterFn = fn (Task $t): bool => str_contains(mb_strtolower($t->title), $needle)
                || str_contains(mb_strtolower((string) ($t->description ?? '')), $needle);
            $overdue = $overdue->filter($filterFn)->values();
            $tasks = $tasks->filter($filterFn)->values();
            $groupedTasks = $groupedTasks->map(fn ($group) => $group->filter($filterFn)->values())->filter(fn ($g) => $g->isNotEmpty());
        }

        if ($this->view === 'inbox') {
            $priorityRank = [
                TaskPriority::High->value => 0,
                TaskPriority::Medium->value => 1,
                TaskPriority::Low->value => 2,
                TaskPriority::None->value => 3,
            ];

            $tasks = match ($this->inboxSort) {
                'oldest' => $tasks->sortBy(fn (Task $t): int => $t->created_at?->getTimestamp() ?? 0)->values(),
                'priority' => $tasks->sortBy(fn (Task $t): array => [
                    $priorityRank[$t->priority->value] ?? 3,
                    -($t->created_at?->getTimestamp() ?? 0),
                ])->values(),
                default => $tasks->sortByDesc(fn (Task $t): int => $t->created_at?->getTimestamp() ?? 0)->values(),
            };

            $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
            $localYesterday = CarbonImmutable::parse($localToday, $timezone)->subDay()->toDateString();

            $todayItems = $tasks->filter(fn (Task $t): bool => $t->created_at?->setTimezone($timezone)->toDateString() === $localToday)->values();
            $yesterdayItems = $tasks->filter(fn (Task $t): bool => $t->created_at?->setTimezone($timezone)->toDateString() === $localYesterday)->values();
            $earlierItems = $tasks->filter(function (Task $t) use ($timezone, $localToday, $localYesterday): bool {
                $date = $t->created_at?->setTimezone($timezone)->toDateString();

                return $date !== $localToday && $date !== $localYesterday;
            })->values();

            $inboxGroups = collect([
                'today' => $todayItems,
                'yesterday' => $yesterdayItems,
                'earlier' => $earlierItems,
            ])->filter(fn ($group): bool => $group->isNotEmpty());

            if ($this->selectedInboxTaskId !== null) {
                $selectedInboxTask = $tasks->firstWhere('id', $this->selectedInboxTaskId);
                if ($selectedInboxTask === null) {
                    $this->selectedInboxTaskId = null;
                }
            }
        }

        $activeProjects = Project::query()
            ->where('status', ProjectStatus::Active)
            ->orderBy('name')
            ->get();

        $allForStats = $this->view === 'today' ? $overdue->concat($tasks) : $tasks;
        $totalCount = $allForStats->count();
        $completedCount = $allForStats->filter(fn (Task $t): bool => $t->isCompleted())->count();
        $highPriorityCount = $allForStats->filter(fn (Task $t): bool => ! $t->isCompleted() && $t->priority === TaskPriority::High)->count();
        $progressPct = $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0;

        return view('livewire.tasks.task-workspace', [
            'localToday' => $localToday,
            'tasks' => $tasks,
            'overdue' => $overdue,
            'groupedTasks' => $groupedTasks,
            'inboxGroups' => $inboxGroups,
            'selectedInboxTask' => $selectedInboxTask,
            'inboxCounts' => $inboxCounts,
            'activeProjects' => $activeProjects,
            'totalCount' => $totalCount,
            'completedCount' => $completedCount,
            'highPriorityCount' => $highPriorityCount,
            'progressPct' => $progressPct,
        ]);
    }
}
