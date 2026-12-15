<?php

declare(strict_types=1);

use App\Enums\HabitLogStatus;
use App\Models\HabitLog;
use App\Models\User;
use App\Services\HabitService;
use App\Services\HabitStreakService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('AC-05: check-in is idempotent per habit and local date', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $habit = app(HabitService::class)->create($user, [
        'name' => 'Drink Water',
        'start_date' => '2026-12-15',
        'frequency_type' => 'daily',
    ]);

    $streakService = app(HabitStreakService::class);
    $streakService->checkIn($habit, $user, '2026-12-15', HabitLogStatus::Completed);
    $streakService->checkIn($habit, $user, '2026-12-15', HabitLogStatus::Completed);

    expect(HabitLog::query()->where('habit_id', $habit->id)->count())->toBe(1);
});

test('AC-05: unscheduled days do not break streak and missed scheduled day resets current streak while preserving best streak', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $habitService = app(HabitService::class);
    $streakService = app(HabitStreakService::class);

    // 2026-12-07 is Monday (ISO 1), Mon-Fri schedule [1, 2, 3, 4, 5]
    $habit = $habitService->create($user, [
        'name' => 'Deep Work',
        'start_date' => '2026-12-07',
        'frequency_type' => 'weekdays',
        'weekdays' => [1, 2, 3, 4, 5],
    ]);

    // Complete Mon Dec 7 .. Fri Dec 11 (5 days), skip Sat Dec 12 & Sun Dec 13 (unscheduled), complete Mon Dec 14
    foreach (['2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11', '2026-12-14'] as $date) {
        $streakService->checkIn($habit, $user, $date);
    }

    $streaks = $streakService->calculateStreaks($habit, '2026-12-14');
    expect($streaks['current_streak'])->toBe(6)
        ->and($streaks['best_streak'])->toBe(6);

    // Miss Tue Dec 15 (scheduled), check as of Wed Dec 16 (pending today) -> current_streak resets to 0, best_streak stays 6
    $afterMiss = $streakService->calculateStreaks($habit, '2026-12-16');
    expect($afterMiss['current_streak'])->toBe(0)
        ->and($afterMiss['best_streak'])->toBe(6);
});
