<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\FilterTaskRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Services\ProjectService;
use App\Services\TaskViewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projectService,
        private readonly TaskViewService $taskViewService,
    ) {}

    /**
     * Display active projects.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        $projects = $this->projectService->listActive($request->user());

        if ($request->wantsJson()) {
            return ProjectResource::collection($projects)->response();
        }

        return view('projects.index', [
            'projects' => $projects,
            'activeProjects' => $projects,
        ]);
    }

    /**
     * Display archived projects.
     */
    public function archived(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        $projects = $this->projectService->listArchived($request->user());

        if ($request->wantsJson()) {
            return ProjectResource::collection($projects)->response();
        }

        return view('projects.archived', [
            'projects' => $projects,
            'activeProjects' => $this->projectService->listActive($request->user()),
        ]);
    }

    /**
     * Store a newly created project.
     */
    public function store(StoreProjectRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Project::class);

        $project = $this->projectService->create($request->user(), $request->validated());

        if ($request->wantsJson()) {
            return (new ProjectResource($project))
                ->response()
                ->setStatusCode(201);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', __('ourtask.projects.created'));
    }

    /**
     * Display the specified project and its tasks.
     */
    public function show(FilterTaskRequest $request, Project $project): View|JsonResponse
    {
        $this->authorize('view', $project);

        $filters = $request->validated();
        $tasks = $this->taskViewService->projectTasks($project, $filters);

        if ($request->wantsJson()) {
            return response()->json([
                'project' => new ProjectResource($project),
                'tasks' => TaskResource::collection($tasks),
            ]);
        }

        return view('projects.show', [
            'project' => $project,
            'tasks' => $tasks,
            'filters' => $filters,
            'activeProjects' => $this->projectService->listActive($request->user()),
        ]);
    }

    /**
     * Update the specified project.
     */
    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $project);

        $updated = $this->projectService->update($project, $request->validated());

        if ($request->wantsJson()) {
            return (new ProjectResource($updated))->response();
        }

        return redirect()
            ->back()
            ->with('status', __('ourtask.projects.updated'));
    }

    /**
     * Archive the specified project.
     */
    public function archive(Request $request, Project $project): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $project);

        $archived = $this->projectService->archive($project);

        if ($request->wantsJson()) {
            return (new ProjectResource($archived))->response();
        }

        return redirect()
            ->route('projects.archived')
            ->with('status', __('ourtask.projects.archived_notice'));
    }

    /**
     * Unarchive the specified project.
     */
    public function unarchive(Request $request, Project $project): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $project);

        $active = $this->projectService->unarchive($project);

        if ($request->wantsJson()) {
            return (new ProjectResource($active))->response();
        }

        return redirect()
            ->route('projects.show', $active)
            ->with('status', __('ourtask.projects.unarchived_notice'));
    }

    /**
     * Remove the specified project and move its tasks to Inbox.
     */
    public function destroy(Request $request, Project $project): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $project);

        $this->projectService->deleteProject($project, $request->boolean('delete_tasks', false));

        if ($request->wantsJson()) {
            return response()->json(['message' => __('ourtask.projects.deleted')]);
        }

        return redirect()
            ->route('tasks.index', ['view' => 'inbox'])
            ->with('status', __('ourtask.projects.deleted'));
    }
}
