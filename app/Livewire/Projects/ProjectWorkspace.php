<?php

declare(strict_types=1);

namespace App\Livewire\Projects;

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\ProjectAnalyticsService;
use App\Services\ProjectService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class ProjectWorkspace extends Component
{
    public string $statusFilter = 'all';

    public string $priorityFilter = 'all';

    public string $sortBy = 'newest';

    public string $search = '';

    public string $viewMode = 'grid';

    public bool $showModal = false;

    public bool $showUpgradeModal = false;

    public bool $showDeleteModal = false;

    public ?int $deletingProjectId = null;

    public string $deletingProjectName = '';

    public bool $deleteTasksWithProject = false;

    public ?int $editingProjectId = null;

    public string $name = '';

    public string $description = '';

    public string $objective = '';

    public string $status = 'active';

    public string $priority = 'medium';

    public string $color = '#7655D9';

    public string $startDate = '';

    public string $dueDate = '';

    public string $notes = '';

    public function setViewMode(string $mode): void
    {
        $this->viewMode = $mode === 'list' ? 'list' : 'grid';
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingProjectId = null;
        $this->name = '';
        $this->description = '';
        $this->objective = '';
        $this->status = ProjectStatus::Active->value;
        $this->priority = ProjectPriority::Medium->value;
        $this->color = '#7655D9';
        $this->startDate = '';
        $this->dueDate = '';
        $this->notes = '';
        $this->showModal = true;
    }

    public function openEditModal(int $projectId): void
    {
        try {
            $project = Project::query()->findOrFail($projectId);
            Gate::authorize('view', $project);

            $this->resetValidation();
            $this->editingProjectId = $project->id;
            $this->name = $project->name;
            $this->description = (string) ($project->description ?? '');
            $this->objective = (string) ($project->objective ?? '');
            $this->status = $project->status->value;
            $this->priority = $project->priority?->value ?? ProjectPriority::Medium->value;
            $this->color = $project->color ?: '#7655D9';
            $this->startDate = $project->start_date?->format('Y-m-d') ?? '';
            $this->dueDate = $project->due_date?->format('Y-m-d') ?? '';
            $this->notes = (string) ($project->notes ?? '');
            $this->showModal = true;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function saveProject(ProjectService $projectService): void
    {
        $user = Auth::user();

        try {
            $validated = $this->validate([
                'name' => ['required', 'string', 'max:150'],
                'description' => ['nullable', 'string', 'max:5000'],
                'objective' => ['nullable', 'string', 'max:5000'],
                'status' => ['required', Rule::enum(ProjectStatus::class)],
                'priority' => ['required', Rule::enum(ProjectPriority::class)],
                'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'startDate' => ['nullable', 'date_format:Y-m-d'],
                'dueDate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:startDate'],
                'notes' => ['nullable', 'string', 'max:10000'],
            ], [
                'name.required' => __('ourtask.validation.project_name_required'),
                'name.max' => __('ourtask.validation.project_name_max'),
                'color.regex' => __('ourtask.validation.project_color_invalid'),
                'dueDate.after_or_equal' => __('ourtask.validation.project_due_date_after_start'),
            ]);

            $payload = [
                'name' => $validated['name'],
                'description' => $validated['description'] !== '' ? $validated['description'] : null,
                'objective' => $validated['objective'] !== '' ? $validated['objective'] : null,
                'status' => $validated['status'],
                'priority' => $validated['priority'],
                'color' => $validated['color'],
                'start_date' => $validated['startDate'] !== '' ? $validated['startDate'] : null,
                'due_date' => $validated['dueDate'] !== '' ? $validated['dueDate'] : null,
                'notes' => $validated['notes'] !== '' ? $validated['notes'] : null,
            ];

            if ($this->editingProjectId !== null) {
                $project = Project::query()->findOrFail($this->editingProjectId);
                Gate::authorize('update', $project);

                $projectService->updateProject($project, $payload, forceComplete: true);
                $this->dispatch('notify', type: 'success', message: __('ourtask.projects.updated'));
            } else {
                Gate::authorize('create', Project::class);

                $projectService->createProject($user, $payload);
                $this->dispatch('notify', type: 'success', message: __('ourtask.projects.created'));
            }

            $this->showModal = false;
            $this->reset([
                'editingProjectId',
                'name',
                'description',
                'objective',
                'startDate',
                'dueDate',
                'notes',
            ]);
            $this->status = ProjectStatus::Active->value;
            $this->priority = ProjectPriority::Medium->value;
            $this->color = '#7655D9';
        } catch (AuthorizationException $e) {
            $this->showModal = false;
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function duplicateProject(int $projectId, ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($projectId);
            Gate::authorize('view', $project);
            Gate::authorize('create', Project::class);

            $projectService->duplicateProject($project);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.duplicated'));
        } catch (AuthorizationException $e) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function archiveProject(int $projectId, ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($projectId);
            Gate::authorize('update', $project);

            $projectService->archive($project);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.archived_notice'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function unarchiveProject(int $projectId, ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($projectId);
            Gate::authorize('update', $project);

            $projectService->unarchive($project);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.unarchived_notice'));
        } catch (AuthorizationException $e) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function confirmDeleteProject(int $projectId): void
    {
        try {
            $project = Project::query()->findOrFail($projectId);
            Gate::authorize('delete', $project);

            $this->deletingProjectId = $project->id;
            $this->deletingProjectName = $project->name;
            $this->deleteTasksWithProject = false;
            $this->showDeleteModal = true;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteProject(ProjectService $projectService, ?int $projectId = null): void
    {
        $targetId = $projectId ?? $this->deletingProjectId;

        if ($targetId === null) {
            return;
        }

        try {
            $project = Project::query()->findOrFail($targetId);
            Gate::authorize('delete', $project);

            $projectService->deleteProject($project, $this->deleteTasksWithProject);
            $this->showDeleteModal = false;
            $this->reset(['deletingProjectId', 'deletingProjectName', 'deleteTasksWithProject']);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.deleted'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(ProjectService $projectService, ProjectAnalyticsService $analyticsService): View
    {
        $user = Auth::user();

        $projects = $projectService->listFiltered($user, [
            'status' => $this->statusFilter,
            'priority' => $this->priorityFilter,
            'search' => $this->search,
            'sort' => $this->sortBy,
        ]);

        $stats = $analyticsService->overviewStats($user);
        $quota = $projectService->quotaSummary($user);

        $statusOptions = [
            ['value' => 'all', 'label' => __('ourtask.projects.all_statuses')],
            ['value' => ProjectStatus::Active->value, 'label' => __('ourtask.projects.statuses.active'), 'dot' => 'bg-[#25B987]'],
            ['value' => ProjectStatus::OnHold->value, 'label' => __('ourtask.projects.statuses.on_hold'), 'dot' => 'bg-[#D99016]'],
            ['value' => ProjectStatus::Completed->value, 'label' => __('ourtask.projects.statuses.completed'), 'dot' => 'bg-[#7655D9]'],
            ['value' => ProjectStatus::Archived->value, 'label' => __('ourtask.projects.statuses.archived'), 'dot' => 'bg-gray-400'],
        ];

        $priorityOptions = [
            ['value' => 'all', 'label' => __('ourtask.projects.all_priorities')],
            ['value' => ProjectPriority::Low->value, 'label' => __('ourtask.projects.priorities.low'), 'dot' => 'bg-[#7655D9]'],
            ['value' => ProjectPriority::Medium->value, 'label' => __('ourtask.projects.priorities.medium'), 'dot' => 'bg-[#D99016]'],
            ['value' => ProjectPriority::High->value, 'label' => __('ourtask.projects.priorities.high'), 'dot' => 'bg-[#E05260]'],
            ['value' => ProjectPriority::Urgent->value, 'label' => __('ourtask.projects.priorities.urgent'), 'dot' => 'bg-[#D12C3E]'],
        ];

        $sortOptions = [
            ['value' => 'newest', 'label' => __('ourtask.projects.sort_newest')],
            ['value' => 'due_date', 'label' => __('ourtask.projects.sort_due_date')],
            ['value' => 'progress', 'label' => __('ourtask.projects.sort_progress')],
        ];

        $formStatusOptions = array_slice($statusOptions, 1);
        $formPriorityOptions = array_slice($priorityOptions, 1);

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

        return view('livewire.projects.project-workspace', [
            'projects' => $projects,
            'stats' => $stats,
            'quota' => $quota,
            'statusOptions' => $statusOptions,
            'priorityOptions' => $priorityOptions,
            'sortOptions' => $sortOptions,
            'formStatusOptions' => $formStatusOptions,
            'formPriorityOptions' => $formPriorityOptions,
            'colorPalette' => $colorPalette,
        ]);
    }
}
