<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskRecurrence;
use App\Enums\TaskStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([UserScope::class])]
#[Fillable([
    'project_id',
    'parent_task_id',
    'title',
    'description',
    'notes',
    'labels',
    'status',
    'priority',
    'scheduled_date',
    'scheduled_start_at',
    'scheduled_end_at',
    'due_date',
    'due_at',
    'recurrence_rule',
    'completed_at',
    'status_changed_at',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use BelongsToUser, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'labels' => 'array',
            'scheduled_date' => 'date',
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
            'due_date' => 'date',
            'due_at' => 'datetime',
            'recurrence_rule' => TaskRecurrence::class,
            'completed_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    /**
     * Get the project this task belongs to (nullable for Inbox tasks).
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the parent task if this task is a subtask.
     *
     * @return BelongsTo<Task, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }

    /**
     * Get the 1-level subtasks of this task.
     *
     * @return HasMany<Task, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_task_id');
    }

    /**
     * Determine whether this task is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === TaskStatus::Completed;
    }

    /**
     * Determine whether this task is a subtask.
     */
    public function isSubtask(): bool
    {
        return $this->parent_task_id !== null;
    }

    /**
     * Determine whether this task has an active recurrence rule.
     */
    public function isRecurring(): bool
    {
        return $this->recurrence_rule !== null && $this->recurrence_rule !== TaskRecurrence::None;
    }

    /**
     * Calculate 1-level subtask completion progress.
     *
     * @return array{completed: int, total: int, percent: int}
     */
    public function subtaskProgress(): array
    {
        $subtasks = $this->relationLoaded('subtasks')
            ? $this->subtasks
            : $this->subtasks()->get();

        $total = $subtasks->count();
        $completed = $subtasks->where('status', TaskStatus::Completed)->count();
        $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return [
            'completed' => $completed,
            'total' => $total,
            'percent' => $percent,
        ];
    }
}
