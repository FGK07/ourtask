<?php

declare(strict_types=1);

use App\Enums\UserLocale;
use App\Enums\UserPlan;
use App\Enums\UserTheme;
use App\Models\User;

test('authenticated user can update locale, theme, and timezone preferences', function (): void {
    $user = User::factory()->create([
        'locale' => UserLocale::Indonesian,
        'theme' => UserTheme::System,
        'timezone' => 'Asia/Jakarta',
        'plan' => UserPlan::Free,
    ]);

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.preferences.update'), [
            'locale' => 'en',
            'theme' => 'dark',
            'timezone' => 'Asia/Tokyo',
            'plan' => 'pro',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->locale)->toBe(UserLocale::English)
        ->and($user->theme)->toBe(UserTheme::Dark)
        ->and($user->timezone)->toBe('Asia/Tokyo')
        ->and($user->plan)->toBe(UserPlan::Free);
});

test('invalid preferences are rejected with validation errors', function (): void {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.preferences.update'), [
            'locale' => 'fr',
            'theme' => 'neon',
            'timezone' => 'Mars/Olympus',
        ]);

    $response
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors(['locale', 'theme', 'timezone']);
});

test('set user locale middleware applies authenticated user locale', function (): void {
    $user = User::factory()->create([
        'locale' => UserLocale::English,
    ]);

    $this->actingAs($user)->get('/dashboard')->assertOk();

    expect(app()->getLocale())->toBe('en');
});
