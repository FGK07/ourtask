<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProjectMilestone;
use App\Models\User;

class ProjectMilestonePolicy
{
    /**
     * Determine whether the user can view any milestones.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the milestone.
     */
    public function view(User $user, ProjectMilestone $milestone): bool
    {
        return $milestone->user_id === $user->id;
    }

    /**
     * Determine whether the user can create milestones.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the milestone.
     */
    public function update(User $user, ProjectMilestone $milestone): bool
    {
        return $milestone->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the milestone.
     */
    public function delete(User $user, ProjectMilestone $milestone): bool
    {
        return $milestone->user_id === $user->id;
    }
}
