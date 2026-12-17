<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MilestoneStatus;
use App\Models\Concerns\BelongsToUser;
use App\Models\Scopes\UserScope;
use Database\Factories\ProjectMilestoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([UserScope::class])]
#[Fillable([
    'project_id',
    'title',
    'description',
    'due_date',
    'status',
    'sort_order',
    'completed_at',
])]
class ProjectMilestone extends Model
{
    /** @use HasFactory<ProjectMilestoneFactory> */
    use BelongsToUser, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MilestoneStatus::class,
            'due_date' => 'date',
            'sort_order' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Get the project this milestone belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Determine whether this milestone is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === MilestoneStatus::Completed;
    }
}
