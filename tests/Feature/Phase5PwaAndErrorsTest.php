<?php

declare(strict_types=1);

use App\Enums\UserLocale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

uses(RefreshDatabase::class);

test('pwa manifest and service worker files exist with required metadata', function () {
    $manifestPath = public_path('manifest.json');
    $swPath = public_path('sw.js');

    expect(file_exists($manifestPath))->toBeTrue()
        ->and(file_exists($swPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);

    expect($manifest)->toBeArray()
        ->and($manifest['name'])->toBe('OurTask')
        ->and($manifest['theme_color'])->toBe('#7655D9')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['icons'])->not->toBeEmpty();
});

test('custom 403, 404, and 429 error views render localized messages', function () {
    $user = User::factory()->create(['locale' => UserLocale::Indonesian]);
    $this->actingAs($user);

    app()->setLocale('id');

    $view403 = view('errors.403', ['exception' => new AccessDeniedHttpException])->render();
    $view404 = view('errors.404', ['exception' => new NotFoundHttpException])->render();
    $view429 = view('errors.429', ['exception' => new TooManyRequestsHttpException])->render();

    expect($view403)->toContain('403')->toContain(__('ourtask.errors.403.title'))
        ->and($view404)->toContain('404')->toContain(__('ourtask.errors.404.title'))
        ->and($view429)->toContain('429')->toContain(__('ourtask.errors.429.title'));
});
