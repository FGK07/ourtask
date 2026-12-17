<?php

declare(strict_types=1);

namespace App\Livewire\Projects;

use App\Enums\MilestoneStatus;
use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Task;
use App\Services\ProjectAnalyticsService;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class ProjectDetail extends Component
{
    public int $projectId;

    public string $activeTab = 'overview';

    // Edit Project Modal
    public bool $showEditModal = false;

    public string $editName = '';

    public string $editDescription = '';

    public string $editObjective = '';

    public string $editStatus = 'active';

    public string $editPriority = 'medium';

    public string $editColor = '#7655D9';

    public string $editStartDate = '';

    public string $editDueDate = '';

    public string $editNotes = '';

    // Delete & Complete & Upgrade Modals
    public bool $showDeleteModal = false;

    public bool $deleteTasksWithProject = false;

    public bool $showCompleteConfirmModal = false;

    public bool $showUpgradeModal = false;

    // Quick Add Task
    public string $newTaskTitle = '';

    public string $newTaskDueDate = '';

    public string $newTaskPriority = 'medium';

    // Milestones CRUD
    public bool $showMilestoneModal = false;

    public ?int $editingMilestoneId = null;

    public string $milestoneTitle = '';

    public string $milestoneDescription = '';

    public string $milestoneDueDate = '';

    public string $milestoneStatus = 'not_started';

    public function mount(Project $project): void
    {
        $this->projectId = $project->id;
        $this->syncEditFields($project);
    }

    private function syncEditFields(Project $project): void
    {
        $this->editName = $project->name;
        $this->editDescription = (string) ($project->description ?? '');
        $this->editObjective = (string) ($project->objective ?? '');
        $this->editStatus = $project->status->value;
        $this->editPriority = $project->priority?->value ?? ProjectPriority::Medium->value;
        $this->editColor = $project->color ?: '#7655D9';
        $this->editStartDate = $project->start_date?->format('Y-m-d') ?? '';
        $this->editDueDate = $project->due_date?->format('Y-m-d') ?? '';
        $this->editNotes = (string) ($project->notes ?? '');
    }

    #[On('task-created')]
    public function refreshProject(): void
    {
        // Re-render triggered automatically
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['overview', 'milestones', 'timeline'], true) ? $tab : 'overview';
    }

    public function openEditModal(): void
    {
        $project = Project::query()->findOrFail($this->projectId);
        Gate::authorize('update', $project);

        $this->resetValidation();
        $this->syncEditFields($project);
        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->resetValidation();
    }

    public function updateProject(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('update', $project);

            $validated = $this->validate([
                'editName' => ['required', 'string', 'max:150'],
                'editDescription' => ['nullable', 'string', 'max:5000'],
                'editObjective' => ['nullable', 'string', 'max:5000'],
                'editStatus' => ['required', Rule::enum(ProjectStatus::class)],
                'editPriority' => ['required', Rule::enum(ProjectPriority::class)],
                'editColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'editStartDate' => ['nullable', 'date_format:Y-m-d'],
                'editDueDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:editStartDate'],
                'editNotes' => ['nullable', 'string', 'max:10000'],
            ], [
                'editName.required' => __('ourtask.validation.project_name_required'),
                'editName.max' => __('ourtask.validation.project_name_max'),
                'editColor.regex' => __('ourtask.validation.project_color_invalid'),
                'editDueDate.after_or_equal' => __('ourtask.validation.project_due_date_after_start'),
            ]);

            $projectService->updateProject($project, [
                'name' => $validated['editName'],
                'description' => $validated['editDescription'] !== '' ? $validated['editDescription'] : null,
                'objective' => $validated['editObjective'] !== '' ? $validated['editObjective'] : null,
                'status' => $validated['editStatus'],
                'priority' => $validated['editPriority'],
                'color' => $validated['editColor'],
                'start_date' => $validated['editStartDate'] !== '' ? $validated['editStartDate'] : null,
                'due_date' => $validated['editDueDate'] !== '' ? $validated['editDueDate'] : null,
                'notes' => $validated['editNotes'] !== '' ? $validated['editNotes'] : null,
            ], forceComplete: true);

            $this->showEditModal = false;
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.updated'));
        } catch (AuthorizationException $e) {
            $this->showEditModal = false;
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function requestCompleteProject(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('update', $project);

            if ($projectService->hasIncompleteTasks($project)) {
                $this->showCompleteConfirmModal = true;

                return;
            }

            $projectService->changeStatus($project, ProjectStatus::Completed, forceComplete: true);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.completed_notice'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function confirmCompleteProject(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('update', $project);

            $projectService->changeStatus($project, ProjectStatus::Completed, forceComplete: true);
            $this->showCompleteConfirmModal = false;
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.completed_notice'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function reopenProject(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('update', $project);

            $projectService->changeStatus($project, ProjectStatus::Active);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.reopened_notice'));
        } catch (AuthorizationException $e) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function duplicateProject(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('view', $project);
            Gate::authorize('create', Project::class);

            $copy = $projectService->duplicateProject($project);
            session()->flash('status', __('ourtask.projects.duplicated'));
            $this->redirect(route('projects.show', $copy), navigate: false);
        } catch (AuthorizationException $e) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleArchive(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('update', $project);

            if ($project->isArchived()) {
                $projectService->unarchive($project);
                $this->dispatch('notify', type: 'success', message: __('ourtask.projects.unarchived_notice'));
            } else {
                $projectService->archive($project);
                $this->dispatch('notify', type: 'success', message: __('ourtask.projects.archived_notice'));
            }
        } catch (AuthorizationException $e) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function openDeleteModal(): void
    {
        $project = Project::query()->findOrFail($this->projectId);
        Gate::authorize('delete', $project);

        $this->deleteTasksWithProject = false;
        $this->showDeleteModal = true;
    }

    public function deleteProject(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('delete', $project);

            $projectService->deleteProject($project, $this->deleteTasksWithProject);
            session()->flash('status', __('ourtask.projects.deleted'));
            $this->redirect(route('projects.index'), navigate: false);
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function addTask(TaskService $taskService): void
    {
        $user = Auth::user();

        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('update', $project);

            $validated = $this->validate([
                'newTaskTitle' => ['required', 'string', 'max:255'],
                'newTaskDueDate' => ['nullable', 'date_format:Y-m-d'],
                'newTaskPriority' => ['required', Rule::enum(TaskPriority::class)],
            ], [
                'newTaskTitle.required' => __('ourtask.validation.task_title_required'),
                'newTaskTitle.max' => __('ourtask.validation.task_title_max'),
                'newTaskDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
            ]);

            $taskService->create($user, [
                'project_id' => $project->id,
                'title' => $validated['newTaskTitle'],
                'due_date' => $validated['newTaskDueDate'] !== '' ? $validated['newTaskDueDate'] : null,
                'priority' => $validated['newTaskPriority'],
            ]);

            $this->reset(['newTaskTitle', 'newTaskDueDate']);
            $this->newTaskPriority = TaskPriority::Medium->value;
            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.created'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleTaskComplete(int $taskId, TaskService $taskService): void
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

    public function deleteTask(int $taskId, TaskService $taskService): void
    {
        try {
            $task = Task::query()->findOrFail($taskId);
            Gate::authorize('delete', $task);

            $taskService->delete($task);
            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.deleted'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    // Milestones CRUD
    public function openCreateMilestoneModal(): void
    {
        $project = Project::query()->findOrFail($this->projectId);
        Gate::authorize('update', $project);

        $this->resetValidation();
        $this->editingMilestoneId = null;
        $this->milestoneTitle = '';
        $this->milestoneDescription = '';
        $this->milestoneDueDate = '';
        $this->milestoneStatus = MilestoneStatus::NotStarted->value;
        $this->showMilestoneModal = true;
    }

    public function openEditMilestoneModal(int $milestoneId): void
    {
        try {
            $milestone = ProjectMilestone::query()->findOrFail($milestoneId);
            Gate::authorize('update', $milestone);

            $this->resetValidation();
            $this->editingMilestoneId = $milestone->id;
            $this->milestoneTitle = $milestone->title;
            $this->milestoneDescription = (string) ($milestone->description ?? '');
            $this->milestoneDueDate = $milestone->due_date?->format('Y-m-d') ?? '';
            $this->milestoneStatus = $milestone->status->value;
            $this->showMilestoneModal = true;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function saveMilestone(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('update', $project);

            $validated = $this->validate([
                'milestoneTitle' => ['required', 'string', 'max:150'],
                'milestoneDescription' => ['nullable', 'string', 'max:2000'],
                'milestoneDueDate' => ['nullable', 'date_format:Y-m-d'],
                'milestoneStatus' => ['required', Rule::enum(MilestoneStatus::class)],
            ], [
                'milestoneTitle.required' => __('ourtask.validation.milestone_title_required'),
                'milestoneTitle.max' => __('ourtask.validation.milestone_title_max'),
            ]);

            $payload = [
                'title' => $validated['milestoneTitle'],
                'description' => $validated['milestoneDescription'] !== '' ? $validated['milestoneDescription'] : null,
                'due_date' => $validated['milestoneDueDate'] !== '' ? $validated['milestoneDueDate'] : null,
                'status' => $validated['milestoneStatus'],
            ];

            if ($this->editingMilestoneId !== null) {
                $milestone = ProjectMilestone::query()
                    ->where('project_id', $project->id)
                    ->findOrFail($this->editingMilestoneId);
                Gate::authorize('update', $milestone);

                $projectService->updateMilestone($milestone, $payload);
                $this->dispatch('notify', type: 'success', message: __('ourtask.projects.milestone_updated'));
            } else {
                $projectService->createMilestone($project, $payload);
                $this->dispatch('notify', type: 'success', message: __('ourtask.projects.milestone_created'));
            }

            $this->showMilestoneModal = false;
            $this->reset(['editingMilestoneId', 'milestoneTitle', 'milestoneDescription', 'milestoneDueDate']);
            $this->milestoneStatus = MilestoneStatus::NotStarted->value;
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function cycleMilestoneStatus(int $milestoneId, ProjectService $projectService): void
    {
        try {
            $milestone = ProjectMilestone::query()
                ->where('project_id', $this->projectId)
                ->findOrFail($milestoneId);
            Gate::authorize('update', $milestone);

            $projectService->toggleMilestoneStatus($milestone);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.milestone_updated'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteMilestone(int $milestoneId, ProjectService $projectService): void
    {
        try {
            $milestone = ProjectMilestone::query()
                ->where('project_id', $this->projectId)
                ->findOrFail($milestoneId);
            Gate::authorize('delete', $milestone);

            $projectService->deleteMilestone($milestone);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.milestone_deleted'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(ProjectAnalyticsService $analyticsService): View
    {
        $user = Auth::user();
        $project = Project::query()->findOrFail($this->projectId);

        $tasks = Task::query()
            ->with('subtasks')
            ->where('project_id', $project->id)
            ->whereNull('parent_task_id')
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [TaskStatus::Completed->value])
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get();

        $milestones = $project->milestones()->get();

        $metrics = $analyticsService->projectDetailMetrics($project, $tasks, $milestones);
        $timeline = $analyticsService->buildTimelineItems($project, $tasks, $milestones);
        $gantt = $analyticsService->buildGanttData($project, $tasks, $milestones);

        $statusOptions = [
            ['value' => ProjectStatus::Active->value, 'label' => __('ourtask.projects.statuses.active'), 'dot' => 'bg-[#25B987]'],
            ['value' => ProjectStatus::OnHold->value, 'label' => __('ourtask.projects.statuses.on_hold'), 'dot' => 'bg-[#D99016]'],
            ['value' => ProjectStatus::Completed->value, 'label' => __('ourtask.projects.statuses.completed'), 'dot' => 'bg-[#7655D9]'],
            ['value' => ProjectStatus::Archived->value, 'label' => __('ourtask.projects.statuses.archived'), 'dot' => 'bg-gray-400'],
        ];

        $priorityOptions = [
            ['value' => ProjectPriority::Low->value, 'label' => __('ourtask.projects.priorities.low'), 'dot' => 'bg-[#7655D9]'],
            ['value' => ProjectPriority::Medium->value, 'label' => __('ourtask.projects.priorities.medium'), 'dot' => 'bg-[#D99016]'],
            ['value' => ProjectPriority::High->value, 'label' => __('ourtask.projects.priorities.high'), 'dot' => 'bg-[#E05260]'],
            ['value' => ProjectPriority::Urgent->value, 'label' => __('ourtask.projects.priorities.urgent'), 'dot' => 'bg-[#D12C3E]'],
        ];

        $taskPriorityOptions = [
            ['value' => TaskPriority::None->value, 'label' => __('ourtask.tasks.priorities.none')],
            ['value' => TaskPriority::Low->value, 'label' => __('ourtask.tasks.priorities.low'), 'dot' => 'bg-[#7655D9]'],
            ['value' => TaskPriority::Medium->value, 'label' => __('ourtask.tasks.priorities.medium'), 'dot' => 'bg-[#D99016]'],
            ['value' => TaskPriority::High->value, 'label' => __('ourtask.tasks.priorities.high'), 'dot' => 'bg-[#E05260]'],
            ['value' => TaskPriority::Urgent->value, 'label' => __('ourtask.tasks.priorities.urgent'), 'dot' => 'bg-[#D12C3E]'],
        ];

        $milestoneStatusOptions = [
            ['value' => MilestoneStatus::NotStarted->value, 'label' => __('ourtask.projects.milestone_statuses.not_started'), 'dot' => 'bg-gray-400'],
            ['value' => MilestoneStatus::InProgress->value, 'label' => __('ourtask.projects.milestone_statuses.in_progress'), 'dot' => 'bg-[#3B82F6]'],
            ['value' => MilestoneStatus::Completed->value, 'label' => __('ourtask.projects.milestone_statuses.completed'), 'dot' => 'bg-[#25B987]'],
        ];

        $colorPalette = [
            '#7655D9',
            '#25B987',
            '#3B82F6',
            '#F59E0B',
            '#EF4444',
            '#EC4899',
            '#8B5CF6',
            '#14B8A6',
        ];

        return view('livewire.projects.project-detail', [
            'project' => $project,
            'tasks' => $tasks,
            'milestones' => $milestones,
            'metrics' => $metrics,
            'timeline' => $timeline,
            'gantt' => $gantt,
            'isPro' => $user->isPro(),
            'statusOptions' => $statusOptions,
            'priorityOptions' => $priorityOptions,
            'taskPriorityOptions' => $taskPriorityOptions,
            'milestoneStatusOptions' => $milestoneStatusOptions,
            'colorPalette' => $colorPalette,
        ]);
    }
}
