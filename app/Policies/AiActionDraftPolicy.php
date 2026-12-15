<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AiActionDraft;
use App\Models\User;

class AiActionDraftPolicy
{
    /**
     * Determine whether the user can view any AI drafts.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the AI draft.
     */
    public function view(User $user, AiActionDraft $draft): bool
    {
        return $draft->user_id === $user->id;
    }

    /**
     * Determine whether the user can create AI drafts.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the AI draft.
     */
    public function update(User $user, AiActionDraft $draft): bool
    {
        return $draft->user_id === $user->id;
    }

    /**
     * Determine whether the user can confirm and apply the AI draft.
     */
    public function confirm(User $user, AiActionDraft $draft): bool
    {
        return $draft->user_id === $user->id;
    }

    /**
     * Determine whether the user can discard the AI draft.
     */
    public function discard(User $user, AiActionDraft $draft): bool
    {
        return $draft->user_id === $user->id;
    }
}
