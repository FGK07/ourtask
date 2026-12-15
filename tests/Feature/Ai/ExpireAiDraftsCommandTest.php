<?php

declare(strict_types=1);

use App\Enums\AiDraftStatus;
use App\Models\AiActionDraft;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ai:expire-drafts marks expired pending drafts across users without touching active or finalized drafts', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $expiredPendingA = AiActionDraft::factory()->create([
        'user_id' => $userA->id,
        'status' => AiDraftStatus::Pending,
        'expires_at' => now()->subMinute(),
    ]);

    $expiredPendingB = AiActionDraft::factory()->create([
        'user_id' => $userB->id,
        'status' => AiDraftStatus::Pending,
        'expires_at' => now()->subHours(2),
    ]);

    $activePending = AiActionDraft::factory()->create([
        'user_id' => $userA->id,
        'status' => AiDraftStatus::Pending,
        'expires_at' => now()->addHours(12),
    ]);

    $confirmedOld = AiActionDraft::factory()->create([
        'user_id' => $userA->id,
        'status' => AiDraftStatus::Confirmed,
        'expires_at' => now()->subDay(),
    ]);

    $discardedOld = AiActionDraft::factory()->create([
        'user_id' => $userB->id,
        'status' => AiDraftStatus::Discarded,
        'expires_at' => now()->subDay(),
    ]);

    $this->artisan('ai:expire-drafts')
        ->expectsOutput('Expired 2 AI action draft(s).')
        ->assertExitCode(0);

    expect($expiredPendingA->fresh()->status)->toBe(AiDraftStatus::Expired)
        ->and($expiredPendingB->fresh()->status)->toBe(AiDraftStatus::Expired)
        ->and($activePending->fresh()->status)->toBe(AiDraftStatus::Pending)
        ->and($confirmedOld->fresh()->status)->toBe(AiDraftStatus::Confirmed)
        ->and($discardedOld->fresh()->status)->toBe(AiDraftStatus::Discarded);
});

test('ai:expire-drafts is registered in the application schedule', function () {
    $schedule = app(Schedule::class);
    $events = collect($schedule->events())->filter(
        fn ($event) => str_contains((string) $event->command, 'ai:expire-drafts')
    );

    expect($events)->not->toBeEmpty();
});
