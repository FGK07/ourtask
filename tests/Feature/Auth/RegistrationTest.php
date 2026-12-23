<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
});

test('registration shows a localized error for an invalid email format', function () {
    app()->setLocale('id');

    $response = $this->from('/register')->post('/register', [
        'name' => 'Test User',
        'email' => 'bukan-email',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors([
        'email' => 'Format email tidak valid. Masukkan alamat email yang benar.',
    ]);
});

test('registration shows a localized error when the password confirmation does not match', function () {
    app()->setLocale('id');

    $response = $this->from('/register')->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password-beda',
    ]);

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors([
        'password_confirmation' => 'Konfirmasi kata sandi tidak cocok.',
    ]);
    $response->assertSessionHasInput('name', 'Test User');
    $response->assertSessionHasInput('email', 'test@example.com');

    expect(session('_old_input'))->not->toHaveKeys(['password', 'password_confirmation']);
});

test('registration shows a localized error when the email is already registered', function () {
    $user = User::factory()->create();
    app()->setLocale('id');

    $response = $this->from('/register')->post('/register', [
        'name' => 'Test User',
        'email' => $user->email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors([
        'email' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
    ]);
});

test('registration requires a name and an email address', function () {
    app()->setLocale('id');

    $response = $this->from('/register')->post('/register', [
        'name' => '',
        'email' => '',
        'password' => '',
        'password_confirmation' => '',
    ]);

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors([
        'name' => 'Nama lengkap wajib diisi.',
        'email' => 'Alamat email wajib diisi.',
        'password' => 'Kata sandi wajib diisi.',
        'password_confirmation' => 'Konfirmasi kata sandi wajib diisi.',
    ]);
});
