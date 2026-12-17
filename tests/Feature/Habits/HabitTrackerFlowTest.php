<?php

declare(strict_types=1);

use App\Enums\HabitCategory;
use App\Enums\HabitFrequency;
use App\Enums\HabitLogStatus;
use App\Enums\HabitStatus;
use App\Enums\UserPlan;
use App\Livewire\Habits\HabitDetail;
use App\Livewire\Habits\HabitWorkspace;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\User;
use App\Services\HabitService;
use App\Services\HabitStreakService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('user can create a habit with category, frequency, schedule_days, target_value, start_date, and reminder', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $this->actingAs($user);

    Livewire::test(HabitWorkspace::class)
        ->call('openCreateModal')
        ->set('name', 'Morning Reading')
        ->set('description', 'Read non-fiction every Mon/Wed/Fri')
        ->set('category', HabitCategory::PersonalGrowth->value)
        ->set('frequencyType', HabitFrequency::Custom->value)
        ->set('weekdays', [1, 3, 5])
        ->set('targetValue', 20)
        ->set('targetUnit', 'pages')
        ->set('startDate', '2026-12-01')
        ->set('reminderEnabled', true)
        ->set('reminderTime', '07:30')
        ->set('color', '#25B987')
        ->call('saveHabit')
        ->assertHasNoErrors();

    $habit = Habit::query()->where('name', 'Morning Reading')->first();

    expect($habit)->not->toBeNull()
        ->and($habit->category)->toBe(HabitCategory::PersonalGrowth)
        ->and($habit->frequency)->toBe(HabitFrequency::Custom)
        ->and($habit->schedule_days)->toBe([1, 3, 5])
        ->and($habit->target_value)->toBe(20)
        ->and($habit->target_unit)->toBe('pages')
        ->and($habit->start_date?->toDateString())->toBe('2026-12-01')
        ->and($habit->reminder_enabled)->toBeTrue()
        ->and(substr((string) $habit->reminder_time, 0, 5))->toBe('07:30')
        ->and($habit->color)->toBe('#25B987');
});

test('quick check-in validates schedule, prevents duplicate check-in on same date, and rejects off-schedule dates', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $habitService = app(HabitService::class);
    $streakService = app(HabitStreakService::class);

    // Mon/Wed/Fri habit (2026-12-14 is Monday, 2026-12-15 is Tuesday)
    $habit = $habitService->create($user, [
        'name' => 'Gym Workout',
        'category' => HabitCategory::HealthFitness->value,
        'frequency' => HabitFrequency::Weekly->value,
        'schedule_days' => [1, 3, 5],
        'start_date' => '2026-12-14',
    ]);

    $streakService->checkIn($habit, $user, '2026-12-14', HabitLogStatus::Completed);
    $streakService->checkIn($habit, $user, '2026-12-14', HabitLogStatus::Completed);

    expect(HabitLog::query()->where('habit_id', $habit->id)->count())->toBe(1);

    // Tuesday 2026-12-15 is off-schedule
    expect(fn () => $streakService->checkIn($habit, $user, '2026-12-15', HabitLogStatus::Completed))
        ->toThrow(ValidationException::class);
});

test('streak rules: unscheduled days do not break streak, missed scheduled day resets current_streak while preserving best_streak', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $habitService = app(HabitService::class);
    $streakService = app(HabitStreakService::class);

    // Mon/Wed/Fri schedule starting Mon 2026-12-07
    $habit = $habitService->create($user, [
        'name' => 'Interval Running',
        'frequency' => HabitFrequency::Custom->value,
        'schedule_days' => [1, 3, 5],
        'start_date' => '2026-12-07',
    ]);

    // Check in Mon Dec 7, Wed Dec 9, Fri Dec 11, Mon Dec 14 (skipping Tue/Thu/Sat/Sun off-schedule)
    foreach (['2026-12-07', '2026-12-09', '2026-12-11', '2026-12-14'] as $date) {
        $streakService->checkIn($habit, $user, $date);
    }

    $streaks = $streakService->calculateStreaks($habit->refresh(), '2026-12-14');
    expect($streaks['current_streak'])->toBe(4)
        ->and($streaks['best_streak'])->toBe(4);

    // Miss Wed Dec 16 (scheduled), check as of Fri Dec 18 -> current_streak resets to 0, best_streak remains 4
    $afterMiss = $streakService->calculateStreaks($habit->refresh(), '2026-12-18');
    expect($afterMiss['current_streak'])->toBe(0)
        ->and($afterMiss['best_streak'])->toBe(4);
});

test('completion rate is calculated from scheduled dates due since start_date', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $habitService = app(HabitService::class);
    $streakService = app(HabitStreakService::class);

    // Daily habit from Dec 1 to Dec 5 = 5 due days
    $habit = $habitService->create($user, [
        'name' => 'Meditation',
        'frequency' => HabitFrequency::Daily->value,
        'start_date' => '2026-12-01',
    ]);

    foreach (['2026-12-01', '2026-12-02', '2026-12-04'] as $date) {
        $streakService->checkIn($habit, $user, $date);
    }

    // 3 of 5 due days = 60%
    $rate = $streakService->calculateCompletionRate($habit->refresh(), '2026-12-05');
    expect($rate)->toBe(60);
});

test('archiving a habit excludes it from active habits while preserving check-in history', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $habitService = app(HabitService::class);
    $streakService = app(HabitStreakService::class);

    $habit = $habitService->create($user, [
        'name' => 'Journaling',
        'frequency' => HabitFrequency::Daily->value,
        'start_date' => '2026-12-10',
    ]);
    $streakService->checkIn($habit, $user, '2026-12-10');

    $habitService->archiveHabit($habit);

    expect($habit->refresh()->status)->toBe(HabitStatus::Archived)
        ->and($habit->is_archived)->toBeTrue()
        ->and($habit->archived_at)->not->toBeNull()
        ->and($habitService->quotaSummary($user)['used'])->toBe(0)
        ->and($habit->logs()->count())->toBe(1);
});

test('free plan limits active habits to 3 and downgrade from Pro to Free does not delete existing habits', function (): void {
    $freeUser = User::factory()->create(['plan' => UserPlan::Free]);
    $habitService = app(HabitService::class);

    $habitService->create($freeUser, ['name' => 'Habit 1', 'frequency' => 'daily']);
    $habitService->create($freeUser, ['name' => 'Habit 2', 'frequency' => 'daily']);
    $habitService->create($freeUser, ['name' => 'Habit 3', 'frequency' => 'daily']);

    expect(fn () => $habitService->create($freeUser, ['name' => 'Habit 4', 'frequency' => 'daily']))
        ->toThrow(AuthorizationException::class);

    // Pro user creates 5 habits, then downgrades to Free -> all 5 remain intact
    $proUser = User::factory()->create(['plan' => UserPlan::Pro]);
    for ($i = 1; $i <= 5; $i++) {
        $habitService->create($proUser, ['name' => "Pro Habit {$i}", 'frequency' => 'daily']);
    }

    $proUser->plan = UserPlan::Free;
    $proUser->save();

    expect(Habit::query()->where('user_id', $proUser->id)->count())->toBe(5)
        ->and($habitService->canActivateHabit($proUser->refresh()))->toBeFalse();
});

test('user cannot view, check in, edit, or delete another users habit', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $habitB = Habit::factory()->for($userB)->create(['name' => 'Private Habit B']);

    $this->actingAs($userA);

    // UserScope hides User B's habit from User A
    expect(Habit::query()->find($habitB->id))->toBeNull();

    // Policy denies all actions
    expect($userA->can('view', $habitB))->toBeFalse()
        ->and($userA->can('update', $habitB))->toBeFalse()
        ->and($userA->can('checkIn', $habitB))->toBeFalse()
        ->and($userA->can('delete', $habitB))->toBeFalse();

    $this->get(route('habits.show', $habitB))->assertNotFound();
});

test('habit detail component renders overview, calendar heatmap, and analytics tabs', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $habit = Habit::factory()->for($user)->create([
        'name' => 'Drink Water',
        'category' => HabitCategory::Wellbeing,
        'start_date' => '2026-12-01',
    ]);

    $this->actingAs($user);

    Livewire::test(HabitDetail::class, ['habit' => $habit])
        ->assertSee('Drink Water')
        ->call('setTab', 'calendar')
        ->assertSet('activeTab', 'calendar')
        ->call('setTab', 'analytics')
        ->assertSet('activeTab', 'analytics');
});
