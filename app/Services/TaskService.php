<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskService
{
    /**
     * Create a new task or 1-level subtask for the given user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Task
    {
        return DB::transaction(function () use ($user, $data): Task {
            $parentTaskId = $data['parent_task_id'] ?? null;

            if ($parentTaskId !== null) {
                $this->assertValidParentTask($user, (int) $parentTaskId);
            }

            $status = isset($data['status'])
                ? ($data['status'] instanceof TaskStatus ? $data['status'] : TaskStatus::from((string) $data['status']))
                : TaskStatus::Todo;

            $priority = isset($data['priority'])
                ? ($data['priority'] instanceof TaskPriority ? $data['priority'] : TaskPriority::from((string) $data['priority']))
                : TaskPriority::None;

            return $user->tasks()->create([
                'project_id' => $data['project_id'] ?? null,
                'parent_task_id' => $parentTaskId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'status' => $status,
                'priority' => $priority,
                'due_date' => $data['due_date'] ?? null,
                'completed_at' => $status === TaskStatus::Completed ? now() : null,
            ]);
        });
    }

    /**
     * Update an existing task without altering its subtasks' statuses.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Task $task, array $data): Task
    {
        return DB::transaction(function () use ($task, $data): Task {
            if (array_key_exists('parent_task_id', $data) && $data['parent_task_id'] !== null) {
                $parentId = (int) $data['parent_task_id'];

                if ($parentId === $task->id) {
                    throw ValidationException::withMessages([
                        'parent_task_id' => __('ourtask.validation.subtask_self_parent'),
                    ]);
                }

                if ($task->subtasks()->exists()) {
                    throw ValidationException::withMessages([
                        'parent_task_id' => __('ourtask.validation.subtask_max_depth'),
                    ]);
                }

                $this->assertValidParentTask($task->user, $parentId);
            }

            if (array_key_exists('status', $data)) {
                $newStatus = $data['status'] instanceof TaskStatus
                    ? $data['status']
                    : TaskStatus::from((string) $data['status']);

                $data['completed_at'] = $newStatus === TaskStatus::Completed
                    ? ($task->completed_at ?? now())
                    : null;
            }

            $task->fill($data);
            $task->save();

            return $task->refresh();
        });
    }

    /**
     * Mark a task as completed without altering its subtasks or parent task.
     */
    public function complete(Task $task): Task
    {
        $task->status = TaskStatus::Completed;
        $task->completed_at = now();
        $task->save();

        return $task->refresh();
    }

    /**
     * Reopen a completed task back to todo status.
     */
    public function reopen(Task $task): Task
    {
        $task->status = TaskStatus::Todo;
        $task->completed_at = null;
        $task->save();

        return $task->refresh();
    }

    /**
     * Delete a task and cascade-delete its subtasks.
     */
    public function delete(Task $task): void
    {
        DB::transaction(function () use ($task): void {
            $task->subtasks()->delete();
            $task->delete();
        });
    }

    /**
     * Enforce ownership and 1-level subtask depth as defense-in-depth.
     */
    private function assertValidParentTask(User $user, int $parentTaskId): void
    {
        $parent = Task::query()
            ->where('user_id', $user->id)
            ->find($parentTaskId);

        if ($parent === null) {
            throw ValidationException::withMessages([
                'parent_task_id' => __('ourtask.validation.parent_task_not_found'),
            ]);
        }

        if ($parent->parent_task_id !== null) {
            throw ValidationException::withMessages([
                'parent_task_id' => __('ourtask.validation.subtask_max_depth'),
            ]);
        }
    }
}
