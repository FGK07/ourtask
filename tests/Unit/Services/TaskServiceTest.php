<?php

declare(strict_types=1);

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('task service enforces 1-level subtask depth as defense in depth', function (): void {
    $user = User::factory()->create();
    $service = app(TaskService::class);

    $root = $service->create($user, ['title' => 'Root Task']);
    $subtask = $service->create($user, [
        'title' => 'Level 1 Subtask',
        'parent_task_id' => $root->id,
    ]);

    expect($subtask->parent_task_id)->toBe($root->id);

    expect(fn () => $service->create($user, [
        'title' => 'Level 2 Subtask',
        'parent_task_id' => $subtask->id,
    ]))->toThrow(ValidationException::class);
});

test('completing parent task does not complete subtasks and deleting parent cascades', function (): void {
    $user = User::factory()->create();
    $service = app(TaskService::class);

    $root = $service->create($user, ['title' => 'Root']);
    $sub = $service->create($user, ['title' => 'Sub', 'parent_task_id' => $root->id]);

    $completedRoot = $service->complete($root);
    $sub->refresh();

    expect($completedRoot->status)->toBe(TaskStatus::Completed)
        ->and($completedRoot->completed_at)->not->toBeNull()
        ->and($sub->status)->toBe(TaskStatus::Todo)
        ->and($sub->completed_at)->toBeNull();

    $reopenedRoot = $service->reopen($completedRoot);
    expect($reopenedRoot->status)->toBe(TaskStatus::Todo)
        ->and($reopenedRoot->completed_at)->toBeNull();

    $service->delete($reopenedRoot);

    expect(Task::query()->find($root->id))->toBeNull()
        ->and(Task::query()->find($sub->id))->toBeNull();
});
