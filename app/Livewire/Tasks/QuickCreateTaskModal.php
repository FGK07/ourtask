<?php

declare(strict_types=1);

namespace App\Livewire\Tasks;

use App\Enums\TaskPriority;
use App\Models\Task;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class QuickCreateTaskModal extends Component
{
    public bool $open = false;

    public string $title = '';

    public string $dueDate = '';

    public string $priority = 'none';

    public string $projectId = '';

    #[On('open-quick-create-task')]
    public function openModal(?int $projectId = null): void
    {
        $this->resetValidation();
        $this->projectId = $projectId !== null ? (string) $projectId : '';
        $this->open = true;
    }

    public function closeModal(): void
    {
        $this->open = false;
        $this->resetValidation();
    }

    public function save(TaskService $taskService): void
    {
        $user = Auth::user();

        try {
            Gate::authorize('create', Task::class);

            $validated = $this->validate([
                'title' => ['required', 'string', 'max:255'],
                'dueDate' => ['nullable', 'date_format:Y-m-d'],
                'priority' => ['required', Rule::enum(TaskPriority::class)],
                'projectId' => [
                    'nullable',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'title.required' => __('ourtask.validation.task_title_required'),
                'title.max' => __('ourtask.validation.task_title_max'),
                'dueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'priority.enum' => __('ourtask.validation.task_priority_invalid'),
                'projectId.exists' => __('ourtask.validation.project_not_found'),
            ]);

            $taskService->create($user, [
                'title' => $validated['title'],
                'due_date' => $validated['dueDate'] !== '' ? $validated['dueDate'] : null,
                'priority' => $validated['priority'],
                'project_id' => $validated['projectId'] !== '' && $validated['projectId'] !== null
                    ? (int) $validated['projectId']
                    : null,
            ]);

            $this->reset(['title', 'dueDate', 'priority', 'projectId']);
            $this->priority = TaskPriority::None->value;
            $this->open = false;

            $this->dispatch('task-created');
            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.created'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(ProjectService $projectService): View
    {
        $activeProjects = Auth::check()
            ? $projectService->listActive(Auth::user())
            : collect();

        return view('livewire.tasks.quick-create-task-modal', [
            'activeProjects' => $activeProjects,
        ]);
    }
}
