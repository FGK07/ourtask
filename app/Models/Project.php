<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([UserScope::class])]
#[Fillable([
    'name',
    'description',
    'objective',
    'status',
    'priority',
    'color',
    'icon',
    'start_date',
    'due_date',
    'notes',
    'completed_at',
    'archived_at',
    'status_changed_at',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToUser, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'priority' => ProjectPriority::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    /**
     * Get the tasks belonging to this project.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Get the milestones belonging to this project.
     *
     * @return HasMany<ProjectMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Determine whether this project is active.
     */
    public function isActive(): bool
    {
        return $this->status === ProjectStatus::Active;
    }

    /**
     * Determine whether this project is on hold.
     */
    public function isOnHold(): bool
    {
        return $this->status === ProjectStatus::OnHold;
    }

    /**
     * Determine whether this project is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === ProjectStatus::Completed;
    }

    /**
     * Determine whether this project is archived.
     */
    public function isArchived(): bool
    {
        return $this->status === ProjectStatus::Archived;
    }
}
