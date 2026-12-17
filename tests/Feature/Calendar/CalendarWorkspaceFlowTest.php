<?php

declare(strict_types=1);

use App\Enums\CalendarEventCategory;
use App\Enums\HabitFrequency;
use App\Enums\MilestoneStatus;
use App\Enums\TaskStatus;
use App\Livewire\Calendar\CalendarWorkspace;
use App\Models\CalendarEvent;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Task;
use App\Models\User;
use App\Services\CalendarService;
use App\Services\HabitService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('user can create, edit, and delete a calendar event including recurring expansion', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $this->actingAs($user);

    Livewire::test(CalendarWorkspace::class)
        ->call('openAddModal', '2026-12-14')
        ->set('eventTitle', 'Weekly Sprint Sync')
        ->set('eventCategory', CalendarEventCategory::Meeting->value)
        ->set('eventDate', '2026-12-14')
        ->set('eventStartTime', '10:00')
        ->set('eventEndTime', '11:00')
        ->set('eventLocation', 'Zoom Room')
        ->set('eventRecurrenceRule', 'weekly')
        ->call('saveEvent')
        ->assertHasNoErrors();

    $event = CalendarEvent::query()->where('title', 'Weekly Sprint Sync')->first();
    expect($event)->not->toBeNull()
        ->and($event->category)->toBe(CalendarEventCategory::Meeting)
        ->and($event->recurrence_rule)->toBe('weekly');

    // Recurring event expands virtually across 2 weeks without duplicating DB rows
    $calendarService = app(CalendarService::class);
    $items = $calendarService->getActivitiesInRange(
        $user,
        CarbonImmutable::parse('2026-12-14', 'Asia/Jakarta'),
        CarbonImmutable::parse('2026-12-22', 'Asia/Jakarta'),
        ['sources' => ['event']]
    );

    expect($items->where('source_id', $event->id)->count())->toBe(2)
        ->and(CalendarEvent::query()->count())->toBe(1);

    // Edit & Delete
    Livewire::test(CalendarWorkspace::class)
        ->call('openEditEventModal', $event->id)
        ->set('eventTitle', 'Updated Sprint Sync')
        ->call('saveEvent')
        ->assertHasNoErrors();

    expect($event->refresh()->title)->toBe('Updated Sprint Sync');

    Livewire::test(CalendarWorkspace::class)
        ->call('deleteEvent', $event->id);

    expect(CalendarEvent::query()->find($event->id))->toBeNull();
});

test('calendar aggregates all 5 activity sources without duplicating database rows', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $date = '2026-12-17';

    $project = Project::factory()->for($user)->create([
        'name' => 'Year End Launch',
        'due_date' => $date,
    ]);

    ProjectMilestone::factory()->for($user)->for($project)->create([
        'title' => 'Beta Freeze',
        'due_date' => $date,
        'status' => MilestoneStatus::InProgress,
    ]);

    Task::factory()->for($user)->for($project)->create([
        'title' => 'Deploy Production',
        'scheduled_date' => $date,
        'scheduled_start_at' => CarbonImmutable::parse($date.' 14:00', 'Asia/Jakarta')->utc(),
    ]);

    app(HabitService::class)->create($user, [
        'name' => 'Evening Review',
        'frequency' => HabitFrequency::Daily->value,
        'start_date' => $date,
    ]);

    app(CalendarService::class)->createEvent($user, [
        'title' => 'Team Dinner',
        'date' => $date,
        'start_time' => '19:00',
    ]);

    $items = app(CalendarService::class)->getActivitiesInRange(
        $user,
        CarbonImmutable::parse($date, 'Asia/Jakarta'),
        CarbonImmutable::parse($date, 'Asia/Jakarta'),
    );

    expect($items->pluck('source')->sort()->values()->all())->toBe([
        'event',
        'habit',
        'milestone',
        'project_deadline',
        'task',
    ]);
});

test('rescheduling task or event from calendar updates its source model directly', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $this->actingAs($user);

    $task = Task::factory()->for($user)->create([
        'title' => 'Write Docs',
        'scheduled_date' => '2026-12-17',
        'scheduled_start_at' => CarbonImmutable::parse('2026-12-17 09:00', 'Asia/Jakarta')->utc(),
    ]);

    $event = app(CalendarService::class)->createEvent($user, [
        'title' => 'Design Review',
        'date' => '2026-12-17',
        'start_time' => '11:00',
    ]);

    Livewire::test(CalendarWorkspace::class)
        ->call('rescheduleItem', 'task', $task->id, '2026-12-19', '15:00')
        ->call('rescheduleItem', 'event', $event->id, '2026-12-20', '16:30');

    $task->refresh();
    $event->refresh();

    expect($task->scheduled_date?->toDateString())->toBe('2026-12-19')
        ->and(CarbonImmutable::instance($task->scheduled_start_at)->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('15:00')
        ->and(CarbonImmutable::instance($event->start_at)->setTimezone('Asia/Jakarta')->toDateString())->toBe('2026-12-20')
        ->and(CarbonImmutable::instance($event->start_at)->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('16:30')
        ->and(Task::query()->count())->toBe(1)
        ->and(CalendarEvent::query()->count())->toBe(1);
});

test('user can quick complete task and quick check in habit directly from calendar', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $today = CarbonImmutable::now('Asia/Jakarta')->toDateString();

    $task = Task::factory()->for($user)->create([
        'title' => 'Calendar Quick Task',
        'scheduled_date' => $today,
    ]);

    $habit = app(HabitService::class)->create($user, [
        'name' => 'Calendar Quick Habit',
        'frequency' => HabitFrequency::Daily->value,
        'start_date' => $today,
    ]);

    $this->actingAs($user);

    Livewire::test(CalendarWorkspace::class)
        ->call('toggleTask', $task->id)
        ->call('toggleHabit', $habit->id);

    expect($task->refresh()->status)->toBe(TaskStatus::Completed)
        ->and($habit->logs()->count())->toBe(1);
});

test('deleted tasks disappear from calendar while completed tasks remain visible in history', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $date = '2026-12-17';

    $completedTask = Task::factory()->for($user)->create([
        'title' => 'Finished Task',
        'scheduled_date' => $date,
        'status' => TaskStatus::Completed,
        'completed_at' => now(),
    ]);

    $deletedTask = Task::factory()->for($user)->create([
        'title' => 'To Be Deleted',
        'scheduled_date' => $date,
    ]);
    $deletedTask->delete();

    $items = app(CalendarService::class)->getActivitiesInRange(
        $user,
        CarbonImmutable::parse($date, 'Asia/Jakarta'),
        CarbonImmutable::parse($date, 'Asia/Jakarta'),
        ['sources' => ['task']]
    );

    expect($items)->toHaveCount(1)
        ->and($items->first()['title'])->toBe('Finished Task')
        ->and($items->first()['is_completed'])->toBeTrue();
});

test('user cannot view, edit, or delete another users calendar events', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $eventB = CalendarEvent::factory()->for($userB)->create(['title' => 'Private Event B']);

    $this->actingAs($userA);

    expect(CalendarEvent::query()->find($eventB->id))->toBeNull()
        ->and($userA->can('view', $eventB))->toBeFalse()
        ->and($userA->can('update', $eventB))->toBeFalse()
        ->and($userA->can('delete', $eventB))->toBeFalse();
});
