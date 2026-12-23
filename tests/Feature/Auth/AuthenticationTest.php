<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('login shows a localized error for an invalid email format', function () {
    app()->setLocale('id');

    $response = $this->from('/login')->post('/login', [
        'email' => 'bukan-email',
        'password' => 'rahasia',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors([
        'email' => 'Format email tidak valid. Masukkan alamat email yang benar.',
    ]);
});

test('login requires email and password with per-field messages', function () {
    app()->setLocale('id');

    $response = $this->from('/login')->post('/login', [
        'email' => '',
        'password' => '',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors([
        'email' => 'Email wajib diisi.',
        'password' => 'Kata sandi wajib diisi.',
    ]);
});

test('login shows the same generic message for a wrong password and keeps the email', function () {
    $user = User::factory()->create();
    app()->setLocale('id');

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors([
        'email' => 'Email atau kata sandi salah.',
    ]);
    $response->assertSessionHasInput('email', $user->email);

    expect(session('_old_input'))->not->toHaveKey('password');
});
