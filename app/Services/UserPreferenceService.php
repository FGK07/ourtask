<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

class UserPreferenceService
{
    /**
     * Update the authenticated user's locale, theme, and timezone preferences.
     *
     * @param  array{locale: string, theme: string, timezone: string}  $validated
     */
    public function update(User $user, array $validated): User
    {
        $user->update([
            'locale' => $validated['locale'],
            'theme' => $validated['theme'],
            'timezone' => $validated['timezone'],
        ]);

        return $user->refresh();
    }
}
