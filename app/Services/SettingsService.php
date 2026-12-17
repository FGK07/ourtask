<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SettingsService
{
    /**
     * @return array<string, bool>
     */
    public static function defaultNotifications(): array
    {
        return [
            'task_reminders' => true,
            'deadline_reminders' => true,
            'habit_reminders' => true,
            'project_updates' => true,
            'ai_notifications' => true,
            'email_channel' => true,
            'push_channel' => false,
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function defaultIntegrations(): array
    {
        return [
            'google_calendar' => false,
            'apple_calendar' => false,
        ];
    }

    /**
     * @param  array{name: string, email: string, phone?: ?string}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->phone = isset($data['phone']) && $data['phone'] !== '' ? $data['phone'] : null;

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            return $user->refresh();
        });
    }

    public function updateAvatar(User $user, UploadedFile $file): User
    {
        $path = $file->store('avatars/'.$user->id, 'public');

        if (is_string($user->avatar_path) && $user->avatar_path !== '') {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->update(['avatar_path' => $path]);

        return $user->refresh();
    }

    public function removeAvatar(User $user): User
    {
        if (is_string($user->avatar_path) && $user->avatar_path !== '') {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->update([
            'avatar_path' => null,
            'avatar' => null,
        ]);

        return $user->refresh();
    }

    /**
     * @param  array{locale: string, theme: string, timezone: string, date_format: string, time_format: string, default_calendar_view: string}  $data
     */
    public function updatePreferences(User $user, array $data): User
    {
        $user->update([
            'locale' => $data['locale'],
            'theme' => $data['theme'],
            'timezone' => $data['timezone'],
            'date_format' => $data['date_format'],
            'time_format' => $data['time_format'],
            'default_calendar_view' => $data['default_calendar_view'],
        ]);

        return $user->refresh();
    }

    public function resetPreferences(User $user): User
    {
        $user->update([
            'locale' => 'id',
            'theme' => 'system',
            'timezone' => 'Asia/Jakarta',
            'date_format' => 'd M Y',
            'time_format' => '24',
            'default_calendar_view' => 'week',
        ]);

        return $user->refresh();
    }

    /**
     * @param  array<string, bool>  $prefs
     */
    public function updateNotifications(User $user, array $prefs): User
    {
        $merged = array_merge(self::defaultNotifications(), array_map('boolval', $prefs));
        $user->update(['notification_preferences' => $merged]);

        return $user->refresh();
    }

    public function updatePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if ($user->password !== null && ! Hash::check($currentPassword, (string) $user->password)) {
            throw ValidationException::withMessages([
                'currentPassword' => [__('validation.current_password')],
            ]);
        }

        $user->update([
            'password' => Hash::make($newPassword),
        ]);
    }

    /**
     * @return array<int, array{id: string, ip: string, user_agent: string, last_active: string, is_current: bool}>
     */
    public function activeSessions(User $user, string $currentSessionId): array
    {
        if (! Schema::hasTable('sessions')) {
            return [];
        }

        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');

        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function (object $session) use ($currentSessionId, $timezone): array {
                return [
                    'id' => (string) $session->id,
                    'ip' => (string) ($session->ip_address ?? '—'),
                    'user_agent' => (string) ($session->user_agent ?? 'Browser'),
                    'last_active' => CarbonImmutable::createFromTimestamp((int) $session->last_activity)
                        ->setTimezone($timezone)
                        ->format('d M Y, H:i'),
                    'is_current' => (string) $session->id === $currentSessionId,
                ];
            })
            ->all();
    }

    public function logoutOtherDevices(User $user, string $password, string $currentSessionId): int
    {
        if ($user->password !== null && ! Hash::check($password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'sessionPassword' => [__('validation.current_password')],
            ]);
        }

        if (! Schema::hasTable('sessions')) {
            return 0;
        }

        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    /**
     * Export strictly user-owned data to an array for JSON download.
     *
     * @return array<string, mixed>
     */
    public function exportPersonalData(User $user): array
    {
        return [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'timezone' => $user->timezone,
                'locale' => $user->locale?->value ?? $user->locale,
                'theme' => $user->theme?->value ?? $user->theme,
                'plan' => $user->plan?->value ?? $user->plan,
            ],
            'projects' => $user->projects()->withoutGlobalScopes()->where('user_id', $user->id)->get()->toArray(),
            'project_milestones' => $user->projectMilestones()->withoutGlobalScopes()->where('user_id', $user->id)->get()->toArray(),
            'tasks' => $user->tasks()->withoutGlobalScopes()->where('user_id', $user->id)->get()->toArray(),
            'habits' => $user->habits()->withoutGlobalScopes()->where('user_id', $user->id)->get()->toArray(),
            'habit_logs' => $user->habitLogs()->withoutGlobalScopes()->where('user_id', $user->id)->get()->toArray(),
            'calendar_events' => $user->calendarEvents()->withoutGlobalScopes()->where('user_id', $user->id)->get()->toArray(),
            'inbox_items' => $user->inboxItems()->withoutGlobalScopes()->where('user_id', $user->id)->get()->toArray(),
            'ai_conversations' => $user->aiConversations()->withoutGlobalScopes()->where('user_id', $user->id)->get()->toArray(),
        ];
    }

    public function deleteAccount(User $user, string $password): void
    {
        if (! Hash::check($password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'deletePassword' => [__('validation.current_password')],
            ]);
        }

        if (is_string($user->avatar_path) && $user->avatar_path !== '') {
            Storage::disk('public')->delete($user->avatar_path);
        }

        if (Auth::id() === $user->id) {
            Auth::logout();
        }

        $user->delete();
    }

    public function toggleIntegration(User $user, string $provider): User
    {
        $current = array_merge(self::defaultIntegrations(), $user->external_calendar_integrations ?? []);
        if (array_key_exists($provider, $current)) {
            $current[$provider] = ! $current[$provider];
        }

        $user->update(['external_calendar_integrations' => $current]);

        return $user->refresh();
    }

    public function cancelSubscription(User $user): User
    {
        // Downgrade Pro -> Free safely WITHOUT deleting any projects or habits exceeding Free limits.
        $history = $user->billing_history ?? [];
        $history[] = [
            'id' => 'INV-'.strtoupper(substr(md5((string) now()->timestamp), 0, 8)),
            'date' => now()->toDateString(),
            'description' => 'OurTask Pro Cancellation (Downgraded to Free)',
            'amount' => 'Rp0',
            'status' => 'cancelled',
        ];

        $user->update([
            'plan' => UserPlan::Free,
            'plan_expires_at' => null,
            'subscription_status' => 'cancelled',
            'billing_history' => $history,
        ]);

        return $user->refresh();
    }
}
