<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskPriority;
use App\Enums\TaskRecurrence;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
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

            $recurrence = isset($data['recurrence_rule']) && $data['recurrence_rule'] !== ''
                ? ($data['recurrence_rule'] instanceof TaskRecurrence ? $data['recurrence_rule'] : TaskRecurrence::from((string) $data['recurrence_rule']))
                : TaskRecurrence::None;

            $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null;

            return $user->tasks()->create([
                'project_id' => $data['project_id'] ?? null,
                'parent_task_id' => $parentTaskId,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'notes' => $notes,
                'labels' => $this->normalizeLabels($data['labels'] ?? []),
                'status' => $status,
                'priority' => $priority,
                'scheduled_date' => $data['scheduled_date'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'recurrence_rule' => $recurrence,
                'completed_at' => $status === TaskStatus::Completed ? now() : null,
                'status_changed_at' => now(),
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

            $wasCompleted = $task->isCompleted();
            $transitionedToCompleted = false;

            if (array_key_exists('status', $data)) {
                $newStatus = $data['status'] instanceof TaskStatus
                    ? $data['status']
                    : TaskStatus::from((string) $data['status']);

                if ($newStatus !== $task->status) {
                    $data['status_changed_at'] = now();
                }

                $data['completed_at'] = $newStatus === TaskStatus::Completed
                    ? ($task->completed_at ?? now())
                    : null;

                $transitionedToCompleted = ! $wasCompleted && $newStatus === TaskStatus::Completed;
            }

            if (array_key_exists('labels', $data)) {
                $data['labels'] = $this->normalizeLabels($data['labels'] ?? []);
            }

            if (array_key_exists('notes', $data)) {
                $notes = $data['notes'] !== null ? trim((string) $data['notes']) : '';
                $data['notes'] = $notes !== '' ? $notes : null;
            }

            if (array_key_exists('recurrence_rule', $data)) {
                $data['recurrence_rule'] = ($data['recurrence_rule'] === null || $data['recurrence_rule'] === '')
                    ? TaskRecurrence::None
                    : ($data['recurrence_rule'] instanceof TaskRecurrence
                        ? $data['recurrence_rule']
                        : TaskRecurrence::from((string) $data['recurrence_rule']));
            }

            $task->fill($data);
            $task->save();

            if ($transitionedToCompleted) {
                $this->spawnNextOccurrenceIfRecurring($task);
            }

            return $task->refresh();
        });
    }

    /**
     * Mark a task as completed without altering its subtasks or parent task.
     */
    public function complete(Task $task): Task
    {
        return DB::transaction(function () use ($task): Task {
            $wasCompleted = $task->isCompleted();

            $task->status = TaskStatus::Completed;
            $task->completed_at = $task->completed_at ?? now();
            $task->status_changed_at = now();
            $task->save();

            if (! $wasCompleted) {
                $this->spawnNextOccurrenceIfRecurring($task);
            }

            return $task->refresh();
        });
    }

    /**
     * Reopen a completed task back to todo status.
     */
    public function reopen(Task $task): Task
    {
        $task->status = TaskStatus::Todo;
        $task->completed_at = null;
        $task->status_changed_at = now();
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
     * Bulk update status for multiple user-owned tasks.
     *
     * @param  array<int, int|string>  $taskIds
     */
    public function bulkUpdateStatus(User $user, array $taskIds, TaskStatus $status): int
    {
        $ids = array_values(array_unique(array_map('intval', $taskIds)));
        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($user, $ids, $status): int {
            $tasks = Task::query()
                ->where('user_id', $user->id)
                ->whereIn('id', $ids)
                ->get();

            foreach ($tasks as $task) {
                if ($status === TaskStatus::Completed) {
                    $this->complete($task);
                } elseif ($task->isCompleted() && $status === TaskStatus::Todo) {
                    $this->reopen($task);
                } else {
                    $this->update($task, ['status' => $status]);
                }
            }

            return $tasks->count();
        });
    }

    /**
     * Bulk update priority for multiple user-owned tasks.
     *
     * @param  array<int, int|string>  $taskIds
     */
    public function bulkUpdatePriority(User $user, array $taskIds, TaskPriority $priority): int
    {
        $ids = array_values(array_unique(array_map('intval', $taskIds)));
        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($user, $ids, $priority): int {
            return Task::query()
                ->where('user_id', $user->id)
                ->whereIn('id', $ids)
                ->update(['priority' => $priority->value]);
        });
    }

    /**
     * Bulk delete multiple user-owned tasks and their subtasks.
     *
     * @param  array<int, int|string>  $taskIds
     */
    public function bulkDelete(User $user, array $taskIds): int
    {
        $ids = array_values(array_unique(array_map('intval', $taskIds)));
        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($user, $ids): int {
            $tasks = Task::query()
                ->where('user_id', $user->id)
                ->whereIn('id', $ids)
                ->get();

            foreach ($tasks as $task) {
                $this->delete($task);
            }

            return $tasks->count();
        });
    }

    /**
     * Spawn the next occurrence for a recurring root task upon completion.
     */
    private function spawnNextOccurrenceIfRecurring(Task $task): void
    {
        if ($task->parent_task_id !== null || ! $task->isRecurring()) {
            return;
        }

        $nextScheduled = $this->advanceDate($task->scheduled_date?->toDateString(), $task->recurrence_rule);
        $nextDue = $this->advanceDate($task->due_date?->toDateString(), $task->recurrence_rule);

        // If neither date was set, anchor next scheduled_date from today
        if ($nextScheduled === null && $nextDue === null) {
            $nextScheduled = $this->advanceDate(now()->toDateString(), $task->recurrence_rule);
        }

        $next = new Task([
            'project_id' => $task->project_id,
            'parent_task_id' => null,
            'title' => $task->title,
            'description' => $task->description,
            'notes' => $task->notes,
            'labels' => $task->labels ?? [],
            'status' => TaskStatus::Todo,
            'priority' => $task->priority ?? TaskPriority::None,
            'scheduled_date' => $nextScheduled,
            'due_date' => $nextDue,
            'recurrence_rule' => $task->recurrence_rule,
            'completed_at' => null,
            'status_changed_at' => now(),
        ]);
        $next->user_id = $task->user_id;
        $next->save();
    }

    /**
     * Advance a YYYY-MM-DD date string by the recurrence rule interval.
     */
    private function advanceDate(?string $date, ?TaskRecurrence $rule): ?string
    {
        if ($date === null || $rule === null || $rule === TaskRecurrence::None) {
            return null;
        }

        $parsed = CarbonImmutable::parse($date);

        return match ($rule) {
            TaskRecurrence::Daily => $parsed->addDay()->toDateString(),
            TaskRecurrence::Weekly => $parsed->addWeek()->toDateString(),
            TaskRecurrence::Monthly => $parsed->addMonth()->toDateString(),
            default => null,
        };
    }

    /**
     * Normalize label chips into a unique array of trimmed strings.
     *
     * @param  array<int, mixed>  $labels
     * @return array<int, string>
     */
    private function normalizeLabels(array $labels): array
    {
        $normalized = [];

        foreach ($labels as $label) {
            $clean = trim((string) $label);
            if ($clean !== '' && ! in_array($clean, $normalized, true)) {
                $normalized[] = mb_substr($clean, 0, 50);
            }
        }

        return $normalized;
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
