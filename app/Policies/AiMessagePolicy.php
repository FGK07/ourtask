<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AiMessage;
use App\Models\User;

class AiMessagePolicy
{
    public function view(User $user, AiMessage $message): bool
    {
        return $message->user_id === $user->id;
    }

    public function update(User $user, AiMessage $message): bool
    {
        return $message->user_id === $user->id;
    }

    public function delete(User $user, AiMessage $message): bool
    {
        return $message->user_id === $user->id;
    }
}
