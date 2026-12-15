<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\UserLocale;
use App\Enums\UserPlan;
use App\Enums\UserTheme;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Contracts\User as SocialiteUser;

class SocialiteAuthService
{
    /**
     * Find, link, or create a user from a Google Socialite payload.
     */
    public function handleGoogleUser(SocialiteUser $googleUser): User
    {
        return DB::transaction(function () use ($googleUser): User {
            $email = $googleUser->getEmail();
            $googleId = $googleUser->getId();

            $user = User::query()
                ->where('google_id', $googleId)
                ->when($email !== null, fn ($query) => $query->orWhere('email', $email))
                ->first();

            if ($user !== null) {
                $user->forceFill([
                    'google_id' => $user->google_id ?? $googleId,
                    'avatar' => $googleUser->getAvatar() ?? $user->avatar,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                return $user;
            }

            return User::query()->forceCreate([
                'name' => $googleUser->getName() ?: ($googleUser->getNickname() ?: 'OurTask User'),
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $googleUser->getAvatar(),
                'email_verified_at' => now(),
                'password' => null,
                'locale' => UserLocale::Indonesian,
                'theme' => UserTheme::System,
                'timezone' => 'Asia/Jakarta',
                'plan' => UserPlan::Free,
            ]);
        });
    }
}
