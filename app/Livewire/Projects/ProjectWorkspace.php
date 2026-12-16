<?php

declare(strict_types=1);

namespace App\Livewire\Projects;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class ProjectWorkspace extends Component
{
    public string $filter = 'all';

    public string $search = '';

    public string $viewMode = 'grid';

    public bool $showModal = false;

    public bool $showUpgradeModal = false;

    public ?int $editingProjectId = null;

    public string $name = '';

    public string $description = '';

    public string $color = '#7655D9';

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'active', 'completed', 'archived'], true) ? $filter : 'all';
    }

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
        $this->color = '#7655D9';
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
            $this->color = $project->color ?: '#7655D9';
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
                'description' => ['nullable', 'string'],
                'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            ], [
                'name.required' => __('ourtask.validation.project_name_required'),
                'name.max' => __('ourtask.validation.project_name_max'),
                'color.regex' => __('ourtask.validation.project_color_invalid'),
            ]);

            if ($this->editingProjectId !== null) {
                $project = Project::query()->findOrFail($this->editingProjectId);
                Gate::authorize('update', $project);

                $projectService->update($project, [
                    'name' => $validated['name'],
                    'description' => $validated['description'] !== '' ? $validated['description'] : null,
                    'color' => $validated['color'],
                ]);

                $this->dispatch('notify', type: 'success', message: __('ourtask.projects.updated'));
            } else {
                Gate::authorize('create', Project::class);

                $projectService->create($user, [
                    'name' => $validated['name'],
                    'description' => $validated['description'] !== '' ? $validated['description'] : null,
                    'color' => $validated['color'],
                ]);

                $this->dispatch('notify', type: 'success', message: __('ourtask.projects.created'));
            }

            $this->showModal = false;
            $this->reset(['editingProjectId', 'name', 'description']);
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
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteProject(int $projectId, ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($projectId);
            Gate::authorize('delete', $project);

            $projectService->delete($project);
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.deleted'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(): View
    {
        $allProjects = Project::query()
            ->withCount([
                'tasks as total_tasks_count' => fn ($q) => $q->whereNull('parent_task_id'),
                'tasks as completed_tasks_count' => fn ($q) => $q->whereNull('parent_task_id')->where('status', TaskStatus::Completed),
            ])
            ->orderBy('name')
            ->get();

        $isCompletedProject = fn (Project $p): bool => $p->status === ProjectStatus::Active
            && (int) $p->total_tasks_count > 0
            && (int) $p->completed_tasks_count === (int) $p->total_tasks_count;

        $counts = [
            'all' => $allProjects->count(),
            'active' => $allProjects->filter(fn (Project $p): bool => $p->status === ProjectStatus::Active && ! $isCompletedProject($p))->count(),
            'completed' => $allProjects->filter($isCompletedProject)->count(),
            'archived' => $allProjects->filter(fn (Project $p): bool => $p->status === ProjectStatus::Archived)->count(),
        ];

        $projects = match ($this->filter) {
            'active' => $allProjects->filter(fn (Project $p): bool => $p->status === ProjectStatus::Active && ! $isCompletedProject($p)),
            'completed' => $allProjects->filter($isCompletedProject),
            'archived' => $allProjects->filter(fn (Project $p): bool => $p->status === ProjectStatus::Archived),
            default => $allProjects,
        };

        if ($this->search !== '') {
            $needle = mb_strtolower($this->search);
            $projects = $projects->filter(
                fn (Project $p): bool => str_contains(mb_strtolower($p->name), $needle)
                    || str_contains(mb_strtolower((string) $p->description), $needle)
            );
        }

        return view('livewire.projects.project-workspace', [
            'projects' => $projects->values(),
            'counts' => $counts,
        ]);
    }
}
