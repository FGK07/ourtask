<?php

declare(strict_types=1);

use App\Enums\UserPlan;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use App\Services\HabitService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('AC-01: user cannot view, update, check-in, archive, or delete another users habit', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $habitB = app(HabitService::class)->create($userB, [
        'name' => 'B Secret Habit',
        'frequency_type' => 'daily',
    ]);

    $this->actingAs($userA)->get("/habits/{$habitB->id}")->assertNotFound();
    $this->actingAs($userA)->patch("/habits/{$habitB->id}", ['name' => 'Hacked'])->assertNotFound();
    $this->actingAs($userA)->post("/habits/{$habitB->id}/check-in")->assertNotFound();
    $this->actingAs($userA)->patch("/habits/{$habitB->id}/archive")->assertNotFound();
    $this->actingAs($userA)->delete("/habits/{$habitB->id}")->assertNotFound();
});

test('AC-04: free user receives 403 on 4th active habit and downgrade policy locks create/unarchive while allowing check-in', function (): void {
    $user = User::factory()->pro()->create(['timezone' => 'Asia/Jakarta']);
    $service = app(HabitService::class);

    // Pro user creates 4 active habits
    $habits = [];
    for ($i = 1; $i <= 4; $i++) {
        $habits[] = $service->create($user, ['name' => "Habit {$i}", 'frequency_type' => 'daily']);
    }

    // Downgrade to Free
    $user->plan = UserPlan::Free;
    $user->save();

    // Check-in on existing >3 habits still works
    $this->actingAs($user)
        ->post("/habits/{$habits[0]->id}/check-in", ['scheduled_local_date' => '2026-12-15'])
        ->assertRedirect();

    expect(HabitLog::query()->where('habit_id', $habits[0]->id)->count())->toBe(1);

    // Creating a 5th habit is rejected with 403
    $this->actingAs($user)
        ->post('/habits', ['name' => 'Habit 5', 'frequency_type' => 'daily'])
        ->assertForbidden();

    // Archive 1 (still 3 active), creating new is still forbidden
    $this->actingAs($user)->patch("/habits/{$habits[3]->id}/archive")->assertRedirect();
    $this->actingAs($user)
        ->post('/habits', ['name' => 'Habit 5', 'frequency_type' => 'daily'])
        ->assertForbidden();

    // Archive another (now 2 active), creating new succeeds
    $this->actingAs($user)->patch("/habits/{$habits[2]->id}/archive")->assertRedirect();
    $this->actingAs($user)
        ->post('/habits', ['name' => 'Habit 5', 'frequency_type' => 'daily'])
        ->assertRedirect(route('habits.index'));

    // Now 3 active again; unarchiving habits[3] is forbidden
    $this->actingAs($user)->patch("/habits/{$habits[3]->id}/unarchive")->assertForbidden();
});

test('AC-05: check-in endpoint is idempotent and returns streak counts', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $today = now('Asia/Jakarta')->toDateString();

    $this->actingAs($user)
        ->post('/habits', [
            'name' => 'Read 10 Pages',
            'start_date' => $today,
            'frequency_type' => 'daily',
        ])
        ->assertRedirect(route('habits.index'));

    $habit = Habit::query()->first();
    expect($habit)->not->toBeNull();

    $this->actingAs($user)
        ->postJson("/habits/{$habit->id}/check-in", ['scheduled_local_date' => $today])
        ->assertOk()
        ->assertJsonPath('streaks.current_streak', 1);

    $this->actingAs($user)
        ->postJson("/habits/{$habit->id}/check-in", ['scheduled_local_date' => $today])
        ->assertOk()
        ->assertJsonPath('streaks.current_streak', 1);

    expect(HabitLog::query()->where('habit_id', $habit->id)->count())->toBe(1);
});
