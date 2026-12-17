<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HabitLog;
use App\Models\User;

class HabitLogPolicy
{
    /**
     * Determine whether the user can view any habit logs.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the habit log.
     */
    public function view(User $user, HabitLog $habitLog): bool
    {
        return $habitLog->user_id === $user->id;
    }

    /**
     * Determine whether the user can create habit logs.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the habit log.
     */
    public function update(User $user, HabitLog $habitLog): bool
    {
        return $habitLog->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the habit log.
     */
    public function delete(User $user, HabitLog $habitLog): bool
    {
        return $habitLog->user_id === $user->id;
    }
}
