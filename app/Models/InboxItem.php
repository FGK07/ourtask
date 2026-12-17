<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InboxItemStatus;
use App\Enums\TaskPriority;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\InboxItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([UserScope::class])]
#[Fillable([
    'title',
    'description',
    'notes',
    'due_date',
    'priority',
    'labels',
    'subtasks',
    'status',
    'converted_task_id',
    'converted_at',
    'archived_at',
])]
class InboxItem extends Model
{
    /** @use HasFactory<InboxItemFactory> */
    use BelongsToUser, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'status' => InboxItemStatus::class,
            'due_date' => 'date',
            'labels' => 'array',
            'subtasks' => 'array',
            'converted_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Get the converted task created from this inbox item (if any).
     *
     * @return BelongsTo<Task, $this>
     */
    public function convertedTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'converted_task_id');
    }

    /**
     * Determine whether this inbox item is still unprocessed.
     */
    public function isUnprocessed(): bool
    {
        return $this->status === InboxItemStatus::Unprocessed;
    }

    /**
     * Determine whether this inbox item has been processed.
     */
    public function isProcessed(): bool
    {
        return $this->status === InboxItemStatus::Processed;
    }

    /**
     * Determine whether this inbox item is archived.
     */
    public function isArchived(): bool
    {
        return $this->status === InboxItemStatus::Archived;
    }

    /**
     * Determine whether this inbox item has already been converted into a task.
     */
    public function isConverted(): bool
    {
        return $this->converted_task_id !== null;
    }
}
