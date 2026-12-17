<?php

declare(strict_types=1);

use App\Enums\TaskPriority;
use App\Enums\TaskRecurrence;
use App\Enums\TaskStatus;
use App\Livewire\Tasks\TaskWorkspace;
use App\Models\Task;
use App\Models\User;
use Livewire\Livewire;

test('creates task with urgent priority, scheduled_date, due_date, labels, and notes', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    Livewire::actingAs($user)
        ->test(TaskWorkspace::class, ['view' => 'today'])
        ->call('openQuickAdd')
        ->set('newTitle', 'Urgent release prep')
        ->set('newDescription', 'Prepare changelog')
        ->set('newScheduledDate', '2026-12-17')
        ->set('newDueDate', '2026-12-20')
        ->set('newPriority', TaskPriority::Urgent->value)
        ->call('createTask')
        ->assertDispatched('notify', type: 'success');

    $task = Task::query()->where('title', 'Urgent release prep')->firstOrFail();

    Livewire::actingAs($user)
        ->test(TaskWorkspace::class, ['view' => 'today'])
        ->call('openDetail', $task->id)
        ->set('detailNotes', 'Double check migrations')
        ->set('newDetailLabel', 'Release')
        ->call('addDetailLabel')
        ->assertDispatched('notify', type: 'success');

    $task->refresh();

    expect($task->priority)->toBe(TaskPriority::Urgent)
        ->and($task->scheduled_date?->toDateString())->toBe('2026-12-17')
        ->and($task->due_date?->toDateString())->toBe('2026-12-20')
        ->and($task->notes)->toBe('Double check migrations')
        ->and($task->labels)->toBe(['Release']);
});

test('filters across unscheduled, today, upcoming, completed, and board views accurately', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $today = now('Asia/Jakarta')->toDateString();
    $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

    Task::factory()->for($user)->create([
        'title' => 'Backlog task',
        'scheduled_date' => null,
        'due_date' => null,
        'status' => TaskStatus::Todo,
    ]);

    Task::factory()->for($user)->create([
        'title' => 'Scheduled today task',
        'scheduled_date' => $today,
        'due_date' => null,
        'status' => TaskStatus::InProgress,
    ]);

    Task::factory()->for($user)->create([
        'title' => 'Future due task',
        'scheduled_date' => null,
        'due_date' => $tomorrow,
        'status' => TaskStatus::Todo,
    ]);

    Task::factory()->for($user)->completed()->create([
        'title' => 'Finished task',
    ]);

    Livewire::actingAs($user)
        ->test(TaskWorkspace::class, ['view' => 'unscheduled'])
        ->assertSee('Backlog task')
        ->assertDontSee('Scheduled today task')
        ->assertDontSee('Finished task')
        ->call('setTab', 'today')
        ->assertSee('Scheduled today task')
        ->assertDontSee('Backlog task')
        ->call('setTab', 'upcoming')
        ->assertSee('Future due task')
        ->assertDontSee('Scheduled today task')
        ->call('setTab', 'completed')
        ->assertSee('Finished task')
        ->assertDontSee('Backlog task')
        ->call('setTab', 'board')
        ->assertSet('viewMode', 'board')
        ->assertSee('Backlog task')
        ->assertSee('Scheduled today task')
        ->assertSee('Finished task');
});

test('completing a task sets completed_at and reopening clears completed_at', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $task = Task::factory()->for($user)->create([
        'title' => 'Toggleable task',
        'scheduled_date' => now('Asia/Jakarta')->toDateString(),
        'status' => TaskStatus::Todo,
    ]);

    Livewire::actingAs($user)
        ->test(TaskWorkspace::class, ['view' => 'today'])
        ->call('toggleComplete', $task->id)
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::Completed)
        ->and($task->completed_at)->not->toBeNull();

    Livewire::actingAs($user)
        ->test(TaskWorkspace::class, ['view' => 'completed'])
        ->call('toggleComplete', $task->id)
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::Todo)
        ->and($task->completed_at)->toBeNull();
});

test('completing a recurring task automatically spawns the next occurrence', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $task = Task::factory()->for($user)->create([
        'title' => 'Weekly standup notes',
        'scheduled_date' => '2026-12-17',
        'due_date' => '2026-12-18',
        'recurrence_rule' => TaskRecurrence::Weekly,
        'priority' => TaskPriority::High,
        'labels' => ['team'],
        'status' => TaskStatus::Todo,
    ]);

    Livewire::actingAs($user)
        ->test(TaskWorkspace::class, ['view' => 'all'])
        ->call('toggleComplete', $task->id)
        ->assertDispatched('notify', type: 'success');

    $next = Task::query()
        ->where('title', 'Weekly standup notes')
        ->where('id', '!=', $task->id)
        ->first();

    expect($task->refresh()->status)->toBe(TaskStatus::Completed)
        ->and($next)->not->toBeNull()
        ->and($next->status)->toBe(TaskStatus::Todo)
        ->and($next->scheduled_date?->toDateString())->toBe('2026-12-24')
        ->and($next->due_date?->toDateString())->toBe('2026-12-25')
        ->and($next->recurrence_rule)->toBe(TaskRecurrence::Weekly)
        ->and($next->labels)->toBe(['team']);
});

test('bulk actions update status, priority, and delete only user-owned tasks', function (): void {
    $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $other = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    $task1 = Task::factory()->for($owner)->create(['title' => 'Owner Task 1', 'status' => TaskStatus::Todo]);
    $task2 = Task::factory()->for($owner)->create(['title' => 'Owner Task 2', 'status' => TaskStatus::Todo]);
    $otherTask = Task::factory()->for($other)->create(['title' => 'Other Task', 'status' => TaskStatus::Todo]);

    Livewire::actingAs($owner)
        ->test(TaskWorkspace::class, ['view' => 'unscheduled'])
        ->call('toggleSelectTask', $task1->id)
        ->call('toggleSelectTask', $task2->id)
        ->call('toggleSelectTask', $otherTask->id)
        ->set('bulkPriority', TaskPriority::Urgent->value)
        ->call('bulkSetPriority')
        ->assertDispatched('notify', type: 'success');

    expect($task1->refresh()->priority)->toBe(TaskPriority::Urgent)
        ->and($task2->refresh()->priority)->toBe(TaskPriority::Urgent)
        ->and($otherTask->refresh()->priority)->toBe(TaskPriority::None);

    Livewire::actingAs($owner)
        ->test(TaskWorkspace::class, ['view' => 'unscheduled'])
        ->call('toggleSelectTask', $task1->id)
        ->call('toggleSelectTask', $otherTask->id)
        ->call('bulkComplete')
        ->assertDispatched('notify', type: 'success');

    expect($task1->refresh()->status)->toBe(TaskStatus::Completed)
        ->and($otherTask->refresh()->status)->toBe(TaskStatus::Todo);

    Livewire::actingAs($owner)
        ->test(TaskWorkspace::class, ['view' => 'completed'])
        ->call('toggleSelectTask', $task1->id)
        ->call('bulkReopen')
        ->assertDispatched('notify', type: 'success');

    expect($task1->refresh()->status)->toBe(TaskStatus::Todo)
        ->and($task1->completed_at)->toBeNull();

    Livewire::actingAs($owner)
        ->test(TaskWorkspace::class, ['view' => 'unscheduled'])
        ->call('toggleSelectTask', $task2->id)
        ->call('toggleSelectTask', $otherTask->id)
        ->call('bulkDelete')
        ->assertDispatched('notify', type: 'success');

    expect(Task::query()->find($task2->id))->toBeNull()
        ->and(Task::query()->withoutGlobalScopes()->find($otherTask->id))->not->toBeNull();
});

test('user isolation prevents another user from viewing, updating, or deleting a task', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $task = Task::factory()->for($owner)->create(['title' => 'Private owner task']);

    Livewire::actingAs($other)
        ->test(TaskWorkspace::class, ['view' => 'unscheduled'])
        ->assertDontSee('Private owner task')
        ->call('openDetail', $task->id)
        ->assertSet('selectedTaskId', null)
        ->assertDispatched('notify', type: 'error')
        ->call('deleteTask', $task->id)
        ->assertDispatched('notify', type: 'error');

    expect(Task::query()->withoutGlobalScopes()->find($task->id))->not->toBeNull()
        ->and($other->can('view', $task))->toBeFalse()
        ->and($other->can('update', $task))->toBeFalse()
        ->and($other->can('delete', $task))->toBeFalse();
});
