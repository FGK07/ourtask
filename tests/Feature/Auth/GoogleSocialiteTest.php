<?php

declare(strict_types=1);

use App\Enums\UserLocale;
use App\Enums\UserPlan;
use App\Enums\UserTheme;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

test('google redirect route redirects to google oauth', function (): void {
    Socialite::fake('google');

    $response = $this->get(route('auth.google.redirect'));

    $response->assertRedirect();
});

test('google callback creates a new user with default preferences and logs them in', function (): void {
    $fakeUser = (new SocialiteUser)->map([
        'id' => 'google-123456',
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'avatar' => 'https://example.com/avatar.png',
    ]);

    Socialite::fake('google', $fakeUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticated();

    $user = User::query()->where('email', 'budi@example.com')->firstOrFail();

    expect($user->google_id)->toBe('google-123456')
        ->and($user->avatar)->toBe('https://example.com/avatar.png')
        ->and($user->password)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->locale)->toBe(UserLocale::Indonesian)
        ->and($user->theme)->toBe(UserTheme::System)
        ->and($user->timezone)->toBe('Asia/Jakarta')
        ->and($user->plan)->toBe(UserPlan::Free);
});

test('google callback links existing user by email without creating duplicate', function (): void {
    $existing = User::factory()->create([
        'email' => 'siti@example.com',
        'google_id' => null,
        'email_verified_at' => null,
    ]);

    $fakeUser = (new SocialiteUser)->map([
        'id' => 'google-999',
        'name' => 'Siti Aminah',
        'email' => 'siti@example.com',
        'avatar' => 'https://example.com/siti.png',
    ]);

    Socialite::fake('google', $fakeUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($existing);
    expect(User::query()->where('email', 'siti@example.com')->count())->toBe(1);

    $existing->refresh();
    expect($existing->google_id)->toBe('google-999')
        ->and($existing->avatar)->toBe('https://example.com/siti.png')
        ->and($existing->email_verified_at)->not->toBeNull();
});

test('google callback redirects to login with error when email is missing', function (): void {
    $fakeUser = (new SocialiteUser)->map([
        'id' => 'google-no-email',
        'name' => 'No Email',
        'email' => null,
    ]);

    Socialite::fake('google', $fakeUser);

    $response = $this->get(route('auth.google.callback'));

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});
