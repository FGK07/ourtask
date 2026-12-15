<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\FilterTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Services\ProjectService;
use App\Services\TaskService;
use App\Services\TaskViewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly TaskViewService $taskViewService,
        private readonly ProjectService $projectService,
    ) {}

    /**
     * Display tasks for the requested view (inbox, today, upcoming, all).
     */
    public function index(FilterTaskRequest $request): View|JsonResponse
    {
        $this->authorize('viewAny', Task::class);

        $user = $request->user();
        $filters = $request->validated();
        $view = (string) ($filters['view'] ?? 'today');

        $payload = match ($view) {
            'inbox' => [
                'tasks' => $this->taskViewService->inbox($user, $filters),
                'overdue' => collect(),
                'groupedTasks' => collect(),
                'localToday' => $this->taskViewService->userLocalToday($user),
            ],
            'upcoming' => [
                'tasks' => collect(),
                'overdue' => collect(),
                'groupedTasks' => $this->taskViewService->upcoming($user, $filters),
                'localToday' => $this->taskViewService->userLocalToday($user),
            ],
            'all' => [
                'tasks' => $this->taskViewService->allTasks($user, $filters),
                'overdue' => collect(),
                'groupedTasks' => collect(),
                'localToday' => $this->taskViewService->userLocalToday($user),
            ],
            default => (function () use ($user, $filters): array {
                $todayData = $this->taskViewService->today($user, $filters);

                return [
                    'tasks' => $todayData['today'],
                    'overdue' => $todayData['overdue'],
                    'groupedTasks' => collect(),
                    'localToday' => $todayData['local_today'],
                ];
            })(),
        };

        if ($request->wantsJson()) {
            return response()->json([
                'view' => $view,
                'local_today' => $payload['localToday'],
                'overdue' => TaskResource::collection($payload['overdue']),
                'tasks' => TaskResource::collection($payload['tasks']),
                'grouped_tasks' => $payload['groupedTasks']->map(
                    fn ($group) => TaskResource::collection($group)
                ),
            ]);
        }

        return view('tasks.index', [
            'view' => $view,
            'filters' => $filters,
            'tasks' => $payload['tasks'],
            'overdue' => $payload['overdue'],
            'groupedTasks' => $payload['groupedTasks'],
            'localToday' => $payload['localToday'],
            'activeProjects' => $this->projectService->listActive($user),
        ]);
    }

    /**
     * Store a newly created task or 1-level subtask.
     */
    public function store(StoreTaskRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Task::class);

        $task = $this->taskService->create($request->user(), $request->validated());

        if ($request->wantsJson()) {
            return (new TaskResource($task->load(['project', 'subtasks'])))
                ->response()
                ->setStatusCode(201);
        }

        return redirect()
            ->back()
            ->with('status', __('ourtask.tasks.created'));
    }

    /**
     * Display a specific task with its subtasks.
     */
    public function show(Request $request, Task $task): View|JsonResponse
    {
        $this->authorize('view', $task);

        $task->load(['project', 'parent', 'subtasks']);

        if ($request->wantsJson()) {
            return (new TaskResource($task))->response();
        }

        return view('tasks.show', [
            'task' => $task,
            'activeProjects' => $this->projectService->listActive($request->user()),
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $task);

        $updated = $this->taskService->update($task, $request->validated());

        if ($request->wantsJson()) {
            return (new TaskResource($updated->load(['project', 'subtasks'])))->response();
        }

        return redirect()
            ->back()
            ->with('status', __('ourtask.tasks.updated'));
    }

    /**
     * Mark the specified task as completed.
     */
    public function complete(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $task);

        $completed = $this->taskService->complete($task);

        if ($request->wantsJson()) {
            return (new TaskResource($completed->load(['project', 'subtasks'])))->response();
        }

        return redirect()
            ->back()
            ->with('status', __('ourtask.tasks.completed_notice'));
    }

    /**
     * Reopen a completed task.
     */
    public function reopen(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $task);

        $reopened = $this->taskService->reopen($task);

        if ($request->wantsJson()) {
            return (new TaskResource($reopened->load(['project', 'subtasks'])))->response();
        }

        return redirect()
            ->back()
            ->with('status', __('ourtask.tasks.reopened_notice'));
    }

    /**
     * Remove the specified task (and its subtasks via cascade).
     */
    public function destroy(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $task);

        $this->taskService->delete($task);

        if ($request->wantsJson()) {
            return response()->json(['message' => __('ourtask.tasks.deleted')]);
        }

        return redirect()
            ->back()
            ->with('status', __('ourtask.tasks.deleted'));
    }
}
