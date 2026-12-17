<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Enums\UserLocale;
use App\Enums\UserTheme;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsWorkspace extends Component
{
    use WithFileUploads;

    public string $activeTab = 'account';

    // Account & Profile
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public mixed $avatarUpload = null;

    // Preferences & Appearance
    public string $locale = 'id';

    public string $theme = 'system';

    public string $timezone = 'Asia/Jakarta';

    public string $dateFormat = 'd M Y';

    public string $timeFormat = '24';

    public string $defaultCalendarView = 'week';

    // Notifications
    /** @var array<string, bool> */
    public array $notifications = [];

    // Security & Privacy
    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public bool $aiContextEnabled = true;

    public bool $showLogoutOthersModal = false;

    public string $sessionPassword = '';

    public bool $showDeleteAccountModal = false;

    public string $deletePassword = '';

    // Billing
    public string $billingCycle = 'yearly';

    public bool $showCheckoutModal = false;

    public string $paymentMethod = 'qris';

    public bool $showCancelSubModal = false;

    public bool $showUpgradeModal = false;

    public function mount(): void
    {
        $user = Auth::user();
        $requestedTab = request()->query('tab');
        $allowedTabs = ['account', 'preferences', 'notifications', 'security', 'billing', 'integrations', 'support', 'about'];

        if (is_string($requestedTab) && in_array($requestedTab, $allowedTabs, true)) {
            $this->activeTab = $requestedTab;
        }

        $this->fillFromUser($user);
    }

    public function setTab(string $tab): void
    {
        $allowed = ['account', 'preferences', 'notifications', 'security', 'billing', 'integrations', 'support', 'about'];
        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    public function saveProfile(SettingsService $service): void
    {
        $user = Auth::user();
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        if ($this->avatarUpload !== null) {
            $this->validate([
                'avatarUpload' => ['image', 'max:2048'],
            ]);
            $service->updateAvatar($user, $this->avatarUpload);
            $this->avatarUpload = null;
        }

        $service->updateProfile($user, $validated);
        $this->fillFromUser($user->refresh());
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.saved_profile'));
    }

    public function removeAvatar(SettingsService $service): void
    {
        $service->removeAvatar(Auth::user());
        $this->avatarUpload = null;
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.avatar_removed'));
    }

    public function savePreferences(SettingsService $service): void
    {
        $validated = $this->validate([
            'locale' => ['required', Rule::in(array_column(UserLocale::cases(), 'value'))],
            'theme' => ['required', Rule::in(array_column(UserTheme::cases(), 'value'))],
            'timezone' => ['required', 'string', 'timezone'],
            'dateFormat' => ['required', Rule::in(['d M Y', 'Y-m-d', 'd/m/Y', 'M d, Y'])],
            'timeFormat' => ['required', Rule::in(['12', '24'])],
            'defaultCalendarView' => ['required', Rule::in(['day', 'week', 'month', 'agenda'])],
        ]);

        $service->updatePreferences(Auth::user(), [
            'locale' => $validated['locale'],
            'theme' => $validated['theme'],
            'timezone' => $validated['timezone'],
            'date_format' => $validated['dateFormat'],
            'time_format' => $validated['timeFormat'],
            'default_calendar_view' => $validated['defaultCalendarView'],
        ]);

        $this->dispatch('theme-updated', theme: $this->theme);
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.saved_preferences'));
    }

    public function resetPreferences(SettingsService $service): void
    {
        $user = $service->resetPreferences(Auth::user());
        $this->fillFromUser($user);
        $this->dispatch('theme-updated', theme: $this->theme);
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.preferences_reset'));
    }

    public function saveNotifications(SettingsService $service): void
    {
        $service->updateNotifications(Auth::user(), $this->notifications);
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.saved_notifications'));
    }

    public function updatePassword(SettingsService $service): void
    {
        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', Password::defaults(), 'same:newPasswordConfirmation'],
            'newPasswordConfirmation' => ['required', 'string'],
        ]);

        $service->updatePassword(Auth::user(), $this->currentPassword, $this->newPassword);
        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.password_updated'));
    }

    public function toggleAiPrivacy(): void
    {
        $user = Auth::user();
        $user->update(['ai_context_enabled' => $this->aiContextEnabled]);
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.saved_privacy'));
    }

    public function logoutOtherDevices(SettingsService $service): void
    {
        $this->validate([
            'sessionPassword' => ['required', 'string'],
        ]);

        $count = $service->logoutOtherDevices(Auth::user(), $this->sessionPassword, session()->getId());
        $this->reset(['sessionPassword', 'showLogoutOthersModal']);
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.sessions_logged_out', ['count' => $count]));
    }

    public function downloadPersonalData(SettingsService $service): StreamedResponse
    {
        $user = Auth::user();
        $payload = $service->exportPersonalData($user);
        $filename = 'ourtask-personal-data-'.$user->id.'-'.now()->format('Y-m-d').'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function deleteAccount(SettingsService $service): mixed
    {
        $this->validate([
            'deletePassword' => ['required', 'string'],
        ]);

        $user = Auth::user();
        $service->deleteAccount($user, $this->deletePassword);

        session()->invalidate();
        session()->regenerateToken();

        return Redirect::to('/');
    }

    public function toggleIntegration(string $provider, SettingsService $service): void
    {
        $user = Auth::user();
        if (! $user->isPro()) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: __('ourtask.reports.pro_required'));

            return;
        }

        $service->toggleIntegration($user, $provider);
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.integration_updated'));
    }

    public function submitDemoCheckout(): void
    {
        $labels = [
            'qris' => 'QRIS',
            'bank_transfer' => 'Transfer Bank',
            'ewallet' => 'E-Wallet',
        ];
        $label = $labels[$this->paymentMethod] ?? $this->paymentMethod;
        $this->showCheckoutModal = false;

        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.billing.checkout_success_toast', ['method' => $label]));
    }

    public function cancelSubscription(SettingsService $service): void
    {
        $service->cancelSubscription(Auth::user());
        $this->showCancelSubModal = false;
        $this->dispatch('notify', type: 'success', message: __('ourtask.settings.billing.cancelled_toast'));
    }

    public function render(SettingsService $service): View
    {
        $user = Auth::user()->fresh();
        $isPro = $user->isPro();

        return view('livewire.settings.settings-workspace', [
            'user' => $user,
            'isPro' => $isPro,
            'activeSessions' => $service->activeSessions($user, session()->getId()),
            'integrations' => array_merge(SettingsService::defaultIntegrations(), $user->external_calendar_integrations ?? []),
            'billingHistory' => $user->billing_history ?? [],
        ]);
    }

    private function fillFromUser(User $user): void
    {
        $this->name = (string) $user->name;
        $this->email = (string) $user->email;
        $this->phone = (string) ($user->phone ?? '');
        $this->locale = $user->locale instanceof UserLocale ? $user->locale->value : (string) ($user->locale ?? 'id');
        $this->theme = $user->theme instanceof UserTheme ? $user->theme->value : (string) ($user->theme ?? 'system');
        $this->timezone = (string) ($user->timezone ?: 'Asia/Jakarta');
        $this->dateFormat = (string) ($user->date_format ?: 'd M Y');
        $this->timeFormat = (string) ($user->time_format ?: '24');
        $this->defaultCalendarView = (string) ($user->default_calendar_view ?: 'week');
        $this->notifications = array_merge(SettingsService::defaultNotifications(), $user->notification_preferences ?? []);
        $this->aiContextEnabled = (bool) ($user->ai_context_enabled ?? true);
    }
}
