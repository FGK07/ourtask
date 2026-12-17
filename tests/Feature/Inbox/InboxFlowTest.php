<?php

declare(strict_types=1);

use App\Enums\InboxItemStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Livewire\Inbox\InboxWorkspace;
use App\Models\InboxItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\InboxConversionService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('quick add creates an unprocessed InboxItem and does not create a Task', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    Livewire::actingAs($user)
        ->test(InboxWorkspace::class)
        ->call('openQuickAdd')
        ->set('quickTitle', 'Capture raw idea')
        ->set('quickDescription', 'Initial thought')
        ->set('quickPriority', TaskPriority::Medium->value)
        ->call('createQuickItem')
        ->assertDispatched('inbox-count-updated', count: 1)
        ->assertDispatched('notify', type: 'success');

    $item = InboxItem::query()->where('title', 'Capture raw idea')->first();

    expect($item)->not->toBeNull()
        ->and($item->status)->toBe(InboxItemStatus::Unprocessed)
        ->and($item->converted_task_id)->toBeNull()
        ->and(Task::query()->where('title', 'Capture raw idea')->exists())->toBeFalse();
});

test('inbox tabs, search, priority filter, and sort work accurately', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    InboxItem::factory()->for($user)->create([
        'title' => 'Alpha unprocessed',
        'notes' => 'Important context',
        'status' => InboxItemStatus::Unprocessed,
        'priority' => TaskPriority::Low,
        'created_at' => now()->subHours(3),
    ]);

    InboxItem::factory()->for($user)->create([
        'title' => 'Beta processed',
        'status' => InboxItemStatus::Processed,
        'priority' => TaskPriority::High,
        'converted_at' => now()->subHour(),
        'created_at' => now()->subHours(2),
    ]);

    InboxItem::factory()->for($user)->create([
        'title' => 'Gamma archived',
        'status' => InboxItemStatus::Archived,
        'priority' => TaskPriority::None,
        'archived_at' => now(),
        'created_at' => now()->subHour(),
    ]);

    $component = Livewire::actingAs($user)
        ->test(InboxWorkspace::class)
        ->assertSee('Alpha unprocessed')
        ->assertSee('Beta processed')
        ->assertSee('Gamma archived')
        ->call('setInboxFilter', 'unprocessed')
        ->assertSee('Alpha unprocessed')
        ->assertDontSee('Beta processed')
        ->assertDontSee('Gamma archived')
        ->call('setInboxFilter', 'processed')
        ->assertSee('Beta processed')
        ->assertDontSee('Alpha unprocessed')
        ->call('setInboxFilter', 'archived')
        ->assertSee('Gamma archived')
        ->assertDontSee('Alpha unprocessed')
        ->call('setInboxFilter', 'all')
        ->set('search', 'Important context')
        ->assertSee('Alpha unprocessed')
        ->assertDontSee('Beta processed')
        ->set('search', '')
        ->set('inboxSort', 'priority')
        ->assertSeeInOrder(['Beta processed', 'Alpha unprocessed', 'Gamma archived']);

    $component->set('priorityFilter', TaskPriority::High->value)
        ->assertSee('Beta processed')
        ->assertDontSee('Alpha unprocessed');
});

test('move to tasks copies fields and draft subtasks into tasks table and marks item processed', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    $item = InboxItem::factory()->for($user)->create([
        'title' => 'Prepare quarterly review',
        'description' => 'Gather Q1 metrics',
        'notes' => 'Include team velocity chart',
        'due_date' => '2026-12-20',
        'priority' => TaskPriority::High,
        'labels' => ['work', 'metrics'],
        'subtasks' => [
            ['title' => 'Export CSV', 'is_completed' => true],
            ['title' => 'Build slides', 'is_completed' => false],
        ],
    ]);

    Livewire::actingAs($user)
        ->test(InboxWorkspace::class)
        ->call('selectItem', $item->id)
        ->call('moveToTasks')
        ->assertDispatched('notify', type: 'success');

    $item->refresh();
    $task = Task::query()->with('subtasks')->findOrFail($item->converted_task_id);

    expect($item->status)->toBe(InboxItemStatus::Processed)
        ->and($item->converted_at)->not->toBeNull()
        ->and($task->project_id)->toBeNull()
        ->and($task->title)->toBe('Prepare quarterly review')
        ->and($task->description)->toContain('Gather Q1 metrics')
        ->and($task->description)->toContain('Include team velocity chart')
        ->and($task->due_date?->toDateString())->toBe('2026-12-20')
        ->and($task->priority)->toBe(TaskPriority::High)
        ->and($task->subtasks)->toHaveCount(2)
        ->and($task->subtasks->firstWhere('title', 'Export CSV')?->status)->toBe(TaskStatus::Completed)
        ->and($task->subtasks->firstWhere('title', 'Build slides')?->status)->toBe(TaskStatus::Todo);
});

test('move to project creates a Task linked to the target project', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $project = Project::factory()->for($user)->create(['name' => 'Website Redesign']);

    $item = InboxItem::factory()->for($user)->create([
        'title' => 'Design hero section',
        'priority' => TaskPriority::Medium,
    ]);

    Livewire::actingAs($user)
        ->test(InboxWorkspace::class)
        ->call('selectItem', $item->id)
        ->set('targetProjectId', (string) $project->id)
        ->call('moveToProject')
        ->assertDispatched('notify', type: 'success');

    $item->refresh();
    $task = Task::query()->findOrFail($item->converted_task_id);

    expect($item->status)->toBe(InboxItemStatus::Processed)
        ->and($task->project_id)->toBe($project->id)
        ->and($task->title)->toBe('Design hero section');
});

test('converting an already processed InboxItem is rejected to prevent duplicates', function (): void {
    $user = User::factory()->create();
    $item = InboxItem::factory()->for($user)->create([
        'title' => 'One-time item',
    ]);

    $service = app(InboxConversionService::class);
    $task = $service->convertToTask($item);

    expect(fn () => $service->convertToTask($item->refresh()))
        ->toThrow(ValidationException::class);

    expect(Task::query()->where('title', 'One-time item')->count())->toBe(1)
        ->and($item->converted_task_id)->toBe($task->id);
});

test('archive and restore work without deleting data', function (): void {
    $user = User::factory()->create();
    $item = InboxItem::factory()->for($user)->create([
        'title' => 'Archiveable thought',
    ]);

    Livewire::actingAs($user)
        ->test(InboxWorkspace::class)
        ->call('selectItem', $item->id)
        ->call('archiveItem', $item->id)
        ->assertDispatched('inbox-count-updated', count: 0)
        ->assertDispatched('notify', type: 'success');

    expect($item->refresh()->status)->toBe(InboxItemStatus::Archived)
        ->and($item->archived_at)->not->toBeNull();

    Livewire::actingAs($user)
        ->test(InboxWorkspace::class)
        ->call('selectItem', $item->id)
        ->call('restoreItem', $item->id)
        ->assertDispatched('inbox-count-updated', count: 1)
        ->assertDispatched('notify', type: 'success');

    expect($item->refresh()->status)->toBe(InboxItemStatus::Unprocessed)
        ->and($item->archived_at)->toBeNull();
});

test('deleting a converted InboxItem does not delete the converted Task', function (): void {
    $user = User::factory()->create();
    $item = InboxItem::factory()->for($user)->create([
        'title' => 'Keep my task',
    ]);

    $task = app(InboxConversionService::class)->convertToTask($item);

    Livewire::actingAs($user)
        ->test(InboxWorkspace::class)
        ->call('selectItem', $item->id)
        ->call('deleteItem', $item->id)
        ->assertDispatched('notify', type: 'success');

    expect(InboxItem::query()->find($item->id))->toBeNull()
        ->and(Task::query()->find($task->id))->not->toBeNull();
});

test('user isolation prevents another user from viewing, editing, or converting someone else InboxItem', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $item = InboxItem::factory()->for($owner)->create([
        'title' => 'Private owner note',
    ]);

    $this->actingAs($other);
    expect(InboxItem::query()->find($item->id))->toBeNull();

    Livewire::actingAs($other)
        ->test(InboxWorkspace::class)
        ->assertDontSee('Private owner note')
        ->call('selectItem', $item->id)
        ->assertSet('selectedItemId', null)
        ->assertDispatched('notify', type: 'error');

    expect($other->can('view', $item))->toBeFalse()
        ->and($other->can('update', $item))->toBeFalse()
        ->and($other->can('delete', $item))->toBeFalse()
        ->and($other->can('convert', $item))->toBeFalse();
});
