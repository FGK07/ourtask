<?php

declare(strict_types=1);

namespace App\Livewire\Tasks;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskRecurrence;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use App\Services\TaskViewService;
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

    public string $statusFilter = '';

    public string $priorityFilter = '';

    public string $projectFilter = '';

    public string $labelFilter = '';

    public string $sortBy = 'newest';

    public bool $showCompleted = false;

    // Quick Add Modal / Form
    public bool $showQuickAddModal = false;

    public string $newTitle = '';

    public string $newDescription = '';

    public string $newScheduledDate = '';

    public string $newDueDate = '';

    public string $newPriority = 'none';

    public string $newProjectId = '';

    public string $newRecurrence = 'none';

    // Legacy inline edit state (kept for backwards compatibility)
    public ?int $editingTaskId = null;

    public string $editTitle = '';

    public string $editDescription = '';

    public string $editDueDate = '';

    public string $editPriority = 'none';

    public string $editStatus = 'todo';

    public string $editProjectId = '';

    // Detail Drawer / Panel state
    public ?int $selectedTaskId = null;

    public string $detailTitle = '';

    public string $detailDescription = '';

    public string $detailNotes = '';

    public string $detailStatus = 'todo';

    public string $detailPriority = 'none';

    public string $detailScheduledDate = '';

    public string $detailDueDate = '';

    public string $detailProjectId = '';

    public string $detailRecurrence = 'none';

    /** @var array<int, string> */
    public array $detailLabels = [];

    public string $newDetailLabel = '';

    public string $newDetailSubtaskTitle = '';

    // Bulk Actions state
    /** @var array<int, int> */
    public array $selectedTaskIds = [];

    public string $bulkPriority = 'medium';

    /** @var array<int, string> */
    public array $subtaskTitles = [];

    /** @var array<int, bool> */
    public array $expandedSubtasks = [];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function mount(string $view = 'today', array $filters = []): void
    {
        $this->view = in_array($view, ['inbox', 'unscheduled', 'today', 'upcoming', 'all', 'completed'], true) ? $view : 'today';
        $this->search = (string) ($filters['q'] ?? '');
        $this->statusFilter = (string) ($filters['status'] ?? '');
        $this->priorityFilter = (string) ($filters['priority'] ?? '');
        $this->projectFilter = isset($filters['project_id']) ? (string) $filters['project_id'] : '';
        $this->labelFilter = (string) ($filters['label'] ?? '');
        $this->showCompleted = ! empty($filters['show_completed']) || $this->view === 'completed';

        if ($this->view === 'completed') {
            $this->tab = 'completed';
        } elseif ($this->view === 'all' && $this->showCompleted) {
            $this->tab = 'completed';
        } elseif ($this->view === 'all') {
            $this->tab = 'unscheduled';
            $this->view = 'unscheduled';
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
        $this->selectedTaskIds = [];

        if ($tab === 'board') {
            $this->tab = 'board';
            $this->viewMode = 'board';
            $this->view = 'all';
            $this->showCompleted = true;

            return;
        }

        if ($tab === 'completed') {
            $this->tab = 'completed';
            $this->view = 'completed';
            $this->showCompleted = true;
            $this->viewMode = 'list';

            return;
        }

        $resolved = in_array($tab, ['inbox', 'unscheduled', 'today', 'upcoming', 'all'], true) ? $tab : 'today';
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

    public function openQuickAdd(): void
    {
        $this->resetValidation();
        $this->reset(['newTitle', 'newDescription', 'newScheduledDate', 'newDueDate', 'newProjectId']);
        $this->newPriority = TaskPriority::None->value;
        $this->newRecurrence = TaskRecurrence::None->value;
        $this->showQuickAddModal = true;
    }

    public function closeQuickAdd(): void
    {
        $this->showQuickAddModal = false;
        $this->resetValidation();
    }

    public function createTask(TaskService $taskService): void
    {
        $user = Auth::user();

        try {
            $validated = $this->validate([
                'newTitle' => ['required', 'string', 'max:255'],
                'newDescription' => ['nullable', 'string'],
                'newScheduledDate' => ['nullable', 'date_format:Y-m-d'],
                'newDueDate' => ['nullable', 'date_format:Y-m-d'],
                'newPriority' => ['required', Rule::enum(TaskPriority::class)],
                'newRecurrence' => ['nullable', Rule::enum(TaskRecurrence::class)],
                'newProjectId' => [
                    'nullable',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'newTitle.required' => __('ourtask.validation.task_title_required'),
                'newTitle.max' => __('ourtask.validation.task_title_max'),
                'newScheduledDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'newDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'newPriority.enum' => __('ourtask.validation.task_priority_invalid'),
                'newProjectId.exists' => __('ourtask.validation.project_not_found'),
            ]);

            $taskService->create($user, [
                'title' => $validated['newTitle'],
                'description' => ($validated['newDescription'] ?? '') !== '' ? $validated['newDescription'] : null,
                'scheduled_date' => ($validated['newScheduledDate'] ?? '') !== '' ? $validated['newScheduledDate'] : null,
                'due_date' => ($validated['newDueDate'] ?? '') !== '' ? $validated['newDueDate'] : null,
                'priority' => $validated['newPriority'],
                'recurrence_rule' => ($validated['newRecurrence'] ?? '') !== '' ? $validated['newRecurrence'] : TaskRecurrence::None->value,
                'project_id' => $validated['newProjectId'] !== '' && $validated['newProjectId'] !== null
                    ? (int) $validated['newProjectId']
                    : null,
            ]);

            $this->reset(['newTitle', 'newDescription', 'newScheduledDate', 'newDueDate', 'newProjectId']);
            $this->newPriority = TaskPriority::None->value;
            $this->newRecurrence = TaskRecurrence::None->value;
            $this->showQuickAddModal = false;

            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.created'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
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

            if ($this->selectedTaskId === $taskId) {
                $this->hydrateDetail($task->refresh());
            }
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function openDetail(int $taskId): void
    {
        try {
            $task = Task::query()->with(['project', 'subtasks'])->findOrFail($taskId);
            Gate::authorize('view', $task);

            $this->selectedTaskId = $task->id;
            $this->hydrateDetail($task);
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function closeDetail(): void
    {
        $this->selectedTaskId = null;
    }

    public function saveDetail(TaskService $taskService): void
    {
        if ($this->selectedTaskId === null) {
            return;
        }

        $user = Auth::user();

        try {
            $task = Task::query()->findOrFail($this->selectedTaskId);
            Gate::authorize('update', $task);

            $validated = $this->validate([
                'detailTitle' => ['required', 'string', 'max:255'],
                'detailDescription' => ['nullable', 'string'],
                'detailNotes' => ['nullable', 'string'],
                'detailStatus' => ['required', Rule::enum(TaskStatus::class)],
                'detailPriority' => ['required', Rule::enum(TaskPriority::class)],
                'detailScheduledDate' => ['nullable', 'date_format:Y-m-d'],
                'detailDueDate' => ['nullable', 'date_format:Y-m-d'],
                'detailRecurrence' => ['required', Rule::enum(TaskRecurrence::class)],
                'detailProjectId' => [
                    'nullable',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'detailTitle.required' => __('ourtask.validation.task_title_required'),
                'detailTitle.max' => __('ourtask.validation.task_title_max'),
                'detailScheduledDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'detailDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'detailPriority.enum' => __('ourtask.validation.task_priority_invalid'),
                'detailStatus.enum' => __('ourtask.validation.task_status_invalid'),
                'detailProjectId.exists' => __('ourtask.validation.project_not_found'),
            ]);

            $updated = $taskService->update($task, [
                'title' => $validated['detailTitle'],
                'description' => $validated['detailDescription'] !== '' ? $validated['detailDescription'] : null,
                'notes' => $validated['detailNotes'] !== '' ? $validated['detailNotes'] : null,
                'labels' => $this->detailLabels,
                'status' => $validated['detailStatus'],
                'priority' => $validated['detailPriority'],
                'scheduled_date' => $validated['detailScheduledDate'] !== '' ? $validated['detailScheduledDate'] : null,
                'due_date' => $validated['detailDueDate'] !== '' ? $validated['detailDueDate'] : null,
                'recurrence_rule' => $validated['detailRecurrence'],
                'project_id' => $validated['detailProjectId'] !== '' && $validated['detailProjectId'] !== null
                    ? (int) $validated['detailProjectId']
                    : null,
            ]);

            $this->hydrateDetail($updated->load(['project', 'subtasks']));
            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.updated'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function addDetailLabel(TaskService $taskService): void
    {
        $clean = trim($this->newDetailLabel);
        if ($clean === '' || $this->selectedTaskId === null) {
            return;
        }

        if (! in_array($clean, $this->detailLabels, true)) {
            $this->detailLabels[] = mb_substr($clean, 0, 50);
        }

        $this->newDetailLabel = '';
        $this->saveDetail($taskService);
    }

    public function removeDetailLabel(int $index, TaskService $taskService): void
    {
        if (! isset($this->detailLabels[$index]) || $this->selectedTaskId === null) {
            return;
        }

        unset($this->detailLabels[$index]);
        $this->detailLabels = array_values($this->detailLabels);
        $this->saveDetail($taskService);
    }

    public function addDetailSubtask(TaskService $taskService): void
    {
        if ($this->selectedTaskId === null) {
            return;
        }

        $clean = trim($this->newDetailSubtaskTitle);
        if ($clean === '') {
            return;
        }

        $this->subtaskTitles[$this->selectedTaskId] = $clean;
        $this->newDetailSubtaskTitle = '';
        $this->addSubtask($this->selectedTaskId, $taskService);
    }

    public function toggleSelectTask(int $taskId): void
    {
        if (in_array($taskId, $this->selectedTaskIds, true)) {
            $this->selectedTaskIds = array_values(array_diff($this->selectedTaskIds, [$taskId]));
        } else {
            $this->selectedTaskIds[] = $taskId;
        }
    }

    public function clearSelection(): void
    {
        $this->selectedTaskIds = [];
    }

    public function bulkComplete(TaskService $taskService): void
    {
        if ($this->selectedTaskIds === []) {
            return;
        }

        $count = $taskService->bulkUpdateStatus(Auth::user(), $this->selectedTaskIds, TaskStatus::Completed);
        $this->selectedTaskIds = [];

        $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.bulk_completed_notice', ['count' => $count]));
    }

    public function bulkReopen(TaskService $taskService): void
    {
        if ($this->selectedTaskIds === []) {
            return;
        }

        $count = $taskService->bulkUpdateStatus(Auth::user(), $this->selectedTaskIds, TaskStatus::Todo);
        $this->selectedTaskIds = [];

        $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.bulk_reopened_notice', ['count' => $count]));
    }

    public function bulkSetPriority(TaskService $taskService): void
    {
        if ($this->selectedTaskIds === []) {
            return;
        }

        $priority = TaskPriority::tryFrom($this->bulkPriority) ?? TaskPriority::None;
        $count = $taskService->bulkUpdatePriority(Auth::user(), $this->selectedTaskIds, $priority);
        $this->selectedTaskIds = [];

        $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.bulk_updated_notice', ['count' => $count]));
    }

    public function bulkDelete(TaskService $taskService): void
    {
        if ($this->selectedTaskIds === []) {
            return;
        }

        $count = $taskService->bulkDelete(Auth::user(), $this->selectedTaskIds);
        if ($this->selectedTaskId !== null && ! Task::query()->whereKey($this->selectedTaskId)->exists()) {
            $this->selectedTaskId = null;
        }
        $this->selectedTaskIds = [];

        $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.bulk_deleted_notice', ['count' => $count]));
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
            if ($this->selectedTaskId === $taskId) {
                $this->selectedTaskId = null;
            }

            $this->selectedTaskIds = array_values(array_diff($this->selectedTaskIds, [$taskId]));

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

    public function render(TaskViewService $taskViewService): View
    {
        $user = Auth::user();
        $localToday = $taskViewService->userLocalToday($user);

        $filters = [
            'status' => $this->statusFilter !== '' ? $this->statusFilter : null,
            'priority' => $this->priorityFilter !== '' ? $this->priorityFilter : null,
            'project_id' => $this->projectFilter !== '' ? (int) $this->projectFilter : null,
            'label' => $this->labelFilter !== '' ? $this->labelFilter : null,
            'show_completed' => $this->showCompleted,
            'sort' => $this->sortBy,
        ];

        $overdue = collect();
        $groupedTasks = collect();

        if ($this->view === 'today') {
            $data = $taskViewService->today($user, $filters);
            $overdue = $data['overdue'];
            $tasks = $data['today'];
        } elseif ($this->view === 'upcoming') {
            $groupedTasks = $taskViewService->upcoming($user, $filters);
            $tasks = $groupedTasks->flatten(1);
        } elseif ($this->view === 'unscheduled') {
            $tasks = $taskViewService->unscheduled($user, $filters);
        } elseif ($this->view === 'completed') {
            $tasks = $taskViewService->completed($user, $filters);
        } else {
            $tasks = $taskViewService->allTasks($user, $filters);
        }

        if ($this->search !== '') {
            $needle = mb_strtolower($this->search);
            $filterFn = fn (Task $t): bool => str_contains(mb_strtolower($t->title), $needle)
                || str_contains(mb_strtolower((string) ($t->description ?? '')), $needle)
                || str_contains(mb_strtolower((string) ($t->notes ?? '')), $needle);
            $overdue = $overdue->filter($filterFn)->values();
            $tasks = $tasks->filter($filterFn)->values();
            $groupedTasks = $groupedTasks->map(fn ($group) => $group->filter($filterFn)->values())->filter(fn ($g) => $g->isNotEmpty());
        }

        $activeProjects = Project::query()
            ->where('status', ProjectStatus::Active)
            ->orderBy('name')
            ->get();

        $availableLabels = $taskViewService->availableLabels($user);

        $selectedTask = null;
        if ($this->selectedTaskId !== null) {
            $selectedTask = Task::query()->with(['project', 'subtasks'])->find($this->selectedTaskId);
            if ($selectedTask === null) {
                $this->selectedTaskId = null;
            }
        }

        $allForStats = $this->view === 'today' ? $overdue->concat($tasks) : $tasks;
        $totalCount = $allForStats->count();
        $completedCount = $allForStats->filter(fn (Task $t): bool => $t->isCompleted())->count();
        $highPriorityCount = $allForStats->filter(fn (Task $t): bool => ! $t->isCompleted() && in_array($t->priority, [TaskPriority::High, TaskPriority::Urgent], true))->count();
        $progressPct = $totalCount > 0 ? (int) round(($completedCount / $totalCount) * 100) : 0;

        return view('livewire.tasks.task-workspace', [
            'localToday' => $localToday,
            'tasks' => $tasks,
            'overdue' => $overdue,
            'groupedTasks' => $groupedTasks,
            'activeProjects' => $activeProjects,
            'availableLabels' => $availableLabels,
            'selectedTask' => $selectedTask,
            'totalCount' => $totalCount,
            'completedCount' => $completedCount,
            'highPriorityCount' => $highPriorityCount,
            'progressPct' => $progressPct,
        ]);
    }

    private function hydrateDetail(Task $task): void
    {
        $this->detailTitle = $task->title;
        $this->detailDescription = (string) ($task->description ?? '');
        $this->detailNotes = (string) ($task->notes ?? '');
        $this->detailStatus = $task->status->value;
        $this->detailPriority = $task->priority->value;
        $this->detailScheduledDate = $task->scheduled_date?->format('Y-m-d') ?? '';
        $this->detailDueDate = $task->due_date?->format('Y-m-d') ?? '';
        $this->detailProjectId = $task->project_id !== null ? (string) $task->project_id : '';
        $this->detailRecurrence = ($task->recurrence_rule ?? TaskRecurrence::None)->value;
        $this->detailLabels = is_array($task->labels) ? array_values($task->labels) : [];
        $this->newDetailLabel = '';
        $this->newDetailSubtaskTitle = '';
    }
}
