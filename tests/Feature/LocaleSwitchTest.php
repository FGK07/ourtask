<?php

use App\Models\User;

test('guests can switch the landing page locale through the session', function () {
    $response = $this->from('/')->post('/locale', ['locale' => 'en']);

    $response->assertRedirect('/');
    $response->assertSessionHas('locale', 'en');
});

test('an invalid locale is rejected', function () {
    $response = $this->from('/')->post('/locale', ['locale' => 'fr']);

    $response->assertRedirect('/');
    $response->assertSessionHasErrors('locale');
});

test('authenticated users keep the selected locale as a user preference', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/')
        ->post('/locale', ['locale' => 'en'])
        ->assertRedirect('/');

    expect($user->refresh()->locale->value)->toBe('en');
});

test('the landing page renders both adaptive logo assets', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('OurTask Light Mode Logo.webp')
        ->assertSee('OurTask Dark Mode Logo.webp');
});
