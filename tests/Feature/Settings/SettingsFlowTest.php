<?php

declare(strict_types=1);

use App\Enums\UserLocale;
use App\Enums\UserPlan;
use App\Enums\UserTheme;
use App\Livewire\Settings\SettingsWorkspace;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('updates profile, preferences, and resets preferences to defaults', function (): void {
    $user = User::factory()->create([
        'name' => 'Alex Old',
        'locale' => UserLocale::Indonesian,
        'theme' => UserTheme::System,
        'timezone' => 'Asia/Jakarta',
    ]);

    $this->actingAs($user);

    Livewire::test(SettingsWorkspace::class)
        ->set('name', 'Alex Updated')
        ->set('phone', '+628123456789')
        ->call('saveProfile')
        ->assertHasNoErrors();

    expect($user->fresh()->name)->toBe('Alex Updated')
        ->and($user->fresh()->phone)->toBe('+628123456789');

    Livewire::test(SettingsWorkspace::class)
        ->call('setTab', 'preferences')
        ->set('locale', 'en')
        ->set('theme', 'dark')
        ->set('timezone', 'Asia/Singapore')
        ->set('dateFormat', 'Y-m-d')
        ->set('timeFormat', '12')
        ->set('defaultCalendarView', 'agenda')
        ->call('savePreferences')
        ->assertHasNoErrors();

    $fresh = $user->fresh();
    expect($fresh->locale)->toBe(UserLocale::English)
        ->and($fresh->theme)->toBe(UserTheme::Dark)
        ->and($fresh->timezone)->toBe('Asia/Singapore')
        ->and($fresh->date_format)->toBe('Y-m-d')
        ->and($fresh->time_format)->toBe('12')
        ->and($fresh->default_calendar_view)->toBe('agenda');

    Livewire::test(SettingsWorkspace::class)
        ->call('setTab', 'preferences')
        ->call('resetPreferences');

    $reset = $user->fresh();
    expect($reset->locale)->toBe(UserLocale::Indonesian)
        ->and($reset->theme)->toBe(UserTheme::System)
        ->and($reset->timezone)->toBe('Asia/Jakarta')
        ->and($reset->time_format)->toBe('24')
        ->and($reset->default_calendar_view)->toBe('week');
});

it('updates notification preferences', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(SettingsWorkspace::class)
        ->call('setTab', 'notifications')
        ->set('notifications.task_reminders', false)
        ->set('notifications.push_channel', true)
        ->call('saveNotifications')
        ->assertHasNoErrors();

    $prefs = $user->fresh()->notification_preferences;
    expect($prefs['task_reminders'])->toBeFalse()
        ->and($prefs['push_channel'])->toBeTrue();
});

it('requires correct current password when changing password', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('old-secret-123'),
    ]);
    $this->actingAs($user);

    Livewire::test(SettingsWorkspace::class)
        ->call('setTab', 'security')
        ->set('currentPassword', 'wrong-password')
        ->set('newPassword', 'new-secret-456')
        ->set('newPasswordConfirmation', 'new-secret-456')
        ->call('updatePassword')
        ->assertHasErrors(['currentPassword']);

    Livewire::test(SettingsWorkspace::class)
        ->call('setTab', 'security')
        ->set('currentPassword', 'old-secret-123')
        ->set('newPassword', 'new-secret-456')
        ->set('newPasswordConfirmation', 'new-secret-456')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('new-secret-456', (string) $user->fresh()->password))->toBeTrue();
});

it('exports only authenticated user personal data and isolates other users', function (): void {
    $userA = User::factory()->create(['name' => 'User A']);
    $userB = User::factory()->create(['name' => 'User B']);

    Task::factory()->create(['user_id' => $userA->id, 'title' => 'User A Task']);
    Task::factory()->create(['user_id' => $userB->id, 'title' => 'User B Secret Task']);

    $data = app(SettingsService::class)->exportPersonalData($userA);

    expect($data['user']['name'])->toBe('User A')
        ->and(collect($data['tasks'])->pluck('title')->all())->toBe(['User A Task'])
        ->and(collect($data['tasks'])->pluck('title')->all())->not->toContain('User B Secret Task');

    $this->actingAs($userA);
    Livewire::test(SettingsWorkspace::class)
        ->call('downloadPersonalData')
        ->assertFileDownloaded();
});

it('requires correct password to delete account and preserves projects on pro downgrade', function (): void {
    $proUser = User::factory()->create([
        'plan' => UserPlan::Pro,
        'password' => Hash::make('secret-pass'),
    ]);

    // 4 active projects (more than Free limit of 3)
    Project::factory()->count(4)->create(['user_id' => $proUser->id]);

    $this->actingAs($proUser);

    // Cancel subscription -> downgrades to Free without deleting any of the 4 projects
    Livewire::test(SettingsWorkspace::class)
        ->call('setTab', 'billing')
        ->call('cancelSubscription');

    expect($proUser->fresh()->plan)->toBe(UserPlan::Free)
        ->and(Project::where('user_id', $proUser->id)->count())->toBe(4);

    // Wrong password cannot delete account
    Livewire::test(SettingsWorkspace::class)
        ->call('setTab', 'security')
        ->set('deletePassword', 'wrong-pass')
        ->call('deleteAccount')
        ->assertHasErrors(['deletePassword']);

    expect($proUser->fresh())->not->toBeNull();

    // Correct password deletes account
    Livewire::test(SettingsWorkspace::class)
        ->call('setTab', 'security')
        ->set('deletePassword', 'secret-pass')
        ->call('deleteAccount')
        ->assertRedirect('/');

    expect($proUser->fresh())->toBeNull();
});
