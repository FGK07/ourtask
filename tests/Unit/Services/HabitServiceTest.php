<?php

declare(strict_types=1);

use App\Enums\HabitFrequencyType;
use App\Enums\HabitStatus;
use App\Enums\UserPlan;
use App\Models\User;
use App\Services\HabitService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('AC-04: free user is limited to 3 active habits and pro user is unlimited', function (): void {
    $freeUser = User::factory()->create(['plan' => UserPlan::Free]);
    $service = app(HabitService::class);

    $h1 = $service->create($freeUser, ['name' => 'Habit 1', 'frequency_type' => 'daily']);
    $service->create($freeUser, ['name' => 'Habit 2', 'frequency_type' => 'daily']);
    $service->create($freeUser, ['name' => 'Habit 3', 'frequency_type' => 'daily']);

    expect(fn () => $service->create($freeUser, ['name' => 'Habit 4', 'frequency_type' => 'daily']))
        ->toThrow(AuthorizationException::class);

    $service->archive($h1);
    expect($h1->refresh()->status)->toBe(HabitStatus::Archived);

    $h4 = $service->create($freeUser, ['name' => 'Habit 4', 'frequency_type' => 'daily']);
    expect($h4->status)->toBe(HabitStatus::Active);

    // Unarchiving h1 while 3 active exist should fail
    expect(fn () => $service->unarchive($h1))
        ->toThrow(AuthorizationException::class);

    // Pro user has no 3-habit cap
    $proUser = User::factory()->pro()->create();
    for ($i = 1; $i <= 5; $i++) {
        $service->create($proUser, ['name' => "Pro Habit {$i}", 'frequency_type' => 'daily']);
    }

    expect($service->listActive($proUser))->toHaveCount(5);
});

test('updateSchedule closes previous schedule without rewriting past logs', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $service = app(HabitService::class);

    $habit = $service->create($user, [
        'name' => 'Workout',
        'start_date' => '2026-12-01',
        'frequency_type' => 'daily',
    ]);

    $service->updateSchedule($habit, [
        'frequency_type' => 'weekdays',
        'weekdays' => [1, 3, 5],
        'effective_from' => '2026-12-10',
    ]);

    $schedules = $habit->schedules()->orderBy('effective_from')->get();
    expect($schedules)->toHaveCount(2)
        ->and($schedules[0]->frequency_type)->toBe(HabitFrequencyType::Daily)
        ->and($schedules[0]->effective_until?->toDateString())->toBe('2026-12-09')
        ->and($schedules[1]->frequency_type)->toBe(HabitFrequencyType::Weekdays)
        ->and($schedules[1]->weekdays)->toBe([1, 3, 5])
        ->and($schedules[1]->effective_from->toDateString())->toBe('2026-12-10')
        ->and($schedules[1]->effective_until)->toBeNull();
});
