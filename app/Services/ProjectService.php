<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ProjectService
{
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
            ->withCount('tasks')
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * Create a new project for the given user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Project
    {
        return DB::transaction(function () use ($user, $data): Project {
            return $user->projects()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'color' => $data['color'] ?? '#7655D9',
                'status' => ProjectStatus::Active,
            ]);
        });
    }

    /**
     * Update an existing project.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data): Project
    {
        return DB::transaction(function () use ($project, $data): Project {
            $project->fill([
                'name' => $data['name'] ?? $project->name,
                'description' => array_key_exists('description', $data) ? $data['description'] : $project->description,
                'color' => $data['color'] ?? $project->color,
            ]);
            $project->save();

            return $project->refresh();
        });
    }

    /**
     * Archive a project (hides its tasks from Today, Upcoming, and All Tasks).
     */
    public function archive(Project $project): Project
    {
        $project->status = ProjectStatus::Archived;
        $project->save();

        return $project->refresh();
    }

    /**
     * Unarchive a project back to active status.
     */
    public function unarchive(Project $project): Project
    {
        $project->status = ProjectStatus::Active;
        $project->save();

        return $project->refresh();
    }

    /**
     * Delete a project safely, moving its tasks to Inbox (project_id = NULL).
     */
    public function delete(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $project->tasks()->update(['project_id' => null]);
            $project->delete();
        });
    }
}
