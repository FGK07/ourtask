<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\InboxItem;
use App\Models\User;

class InboxItemPolicy
{
    /**
     * Determine whether the user can view any inbox items.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the inbox item.
     */
    public function view(User $user, InboxItem $inboxItem): bool
    {
        return $inboxItem->user_id === $user->id;
    }

    /**
     * Determine whether the user can create inbox items.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the inbox item.
     */
    public function update(User $user, InboxItem $inboxItem): bool
    {
        return $inboxItem->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the inbox item.
     */
    public function delete(User $user, InboxItem $inboxItem): bool
    {
        return $inboxItem->user_id === $user->id;
    }

    /**
     * Determine whether the user can convert the inbox item into a task.
     */
    public function convert(User $user, InboxItem $inboxItem): bool
    {
        return $inboxItem->user_id === $user->id;
    }
}
