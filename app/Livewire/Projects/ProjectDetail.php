<?php

declare(strict_types=1);

namespace App\Livewire\Projects;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class ProjectDetail extends Component
{
    public int $projectId;

    public string $activeTab = 'overview';

    public bool $editingProject = false;

    public string $editName = '';

    public string $editDescription = '';

    public string $editColor = '#7655D9';

    public string $newTaskTitle = '';

    public string $newTaskDueDate = '';

    public function mount(Project $project): void
    {
        $this->projectId = $project->id;
        $this->editName = $project->name;
        $this->editDescription = (string) ($project->description ?? '');
        $this->editColor = $project->color ?: '#7655D9';
    }

    #[On('task-created')]
    public function refreshProject(): void
    {
        // Re-render triggered automatically
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['overview', 'tasks', 'milestones'], true) ? $tab : 'overview';
    }

    public function toggleEditProject(): void
    {
        $this->editingProject = ! $this->editingProject;
    }

    public function updateProject(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('update', $project);

            $validated = $this->validate([
                'editName' => ['required', 'string', 'max:150'],
                'editDescription' => ['nullable', 'string'],
                'editColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            ], [
                'editName.required' => __('ourtask.validation.project_name_required'),
                'editName.max' => __('ourtask.validation.project_name_max'),
                'editColor.regex' => __('ourtask.validation.project_color_invalid'),
            ]);

            $projectService->update($project, [
                'name' => $validated['editName'],
                'description' => $validated['editDescription'] !== '' ? $validated['editDescription'] : null,
                'color' => $validated['editColor'],
            ]);

            $this->editingProject = false;
            $this->dispatch('notify', type: 'success', message: __('ourtask.projects.updated'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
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
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteProject(ProjectService $projectService): void
    {
        try {
            $project = Project::query()->findOrFail($this->projectId);
            Gate::authorize('delete', $project);

            $projectService->delete($project);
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
            ], [
                'newTaskTitle.required' => __('ourtask.validation.task_title_required'),
                'newTaskTitle.max' => __('ourtask.validation.task_title_max'),
                'newTaskDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
            ]);

            $taskService->create($user, [
                'project_id' => $project->id,
                'title' => $validated['newTaskTitle'],
                'due_date' => $validated['newTaskDueDate'] !== '' ? $validated['newTaskDueDate'] : null,
            ]);

            $this->reset(['newTaskTitle', 'newTaskDueDate']);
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

    public function render(): View
    {
        $project = Project::query()->findOrFail($this->projectId);

        $tasks = Task::query()
            ->with('subtasks')
            ->where('project_id', $project->id)
            ->whereNull('parent_task_id')
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [TaskStatus::Completed->value])
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get();

        $totalTasks = $tasks->count();
        $completedCount = $tasks->where('status', TaskStatus::Completed)->count();
        $inProgressCount = $tasks->where('status', TaskStatus::InProgress)->count();
        $todoCount = $tasks->where('status', TaskStatus::Todo)->count();

        $progressPct = $totalTasks > 0 ? (int) round(($completedCount / $totalTasks) * 100) : 0;
        $completedPct = $totalTasks > 0 ? (int) round(($completedCount / $totalTasks) * 100) : 0;
        $inProgressPct = $totalTasks > 0 ? (int) round(($inProgressCount / $totalTasks) * 100) : 0;
        $todoPct = $totalTasks > 0 ? max(0, 100 - $completedPct - $inProgressPct) : 0;

        $nearestDueDate = $tasks
            ->where('status', '!=', TaskStatus::Completed)
            ->whereNotNull('due_date')
            ->sortBy('due_date')
            ->first()?->due_date?->format('d M Y');

        return view('livewire.projects.project-detail', [
            'project' => $project,
            'tasks' => $tasks,
            'totalTasks' => $totalTasks,
            'completedCount' => $completedCount,
            'inProgressCount' => $inProgressCount,
            'todoCount' => $todoCount,
            'progressPct' => $progressPct,
            'completedPct' => $completedPct,
            'inProgressPct' => $inProgressPct,
            'todoPct' => $todoPct,
            'nearestDueDate' => $nearestDueDate,
        ]);
    }
}
