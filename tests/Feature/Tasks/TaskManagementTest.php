<?php

declare(strict_types=1);

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('quick capture creates an inbox task and supports complete and reopen', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/tasks', ['title' => 'Buy groceries'])
        ->assertRedirect();

    $task = Task::query()->first();
    expect($task)->not->toBeNull()
        ->and($task->project_id)->toBeNull()
        ->and($task->status)->toBe(TaskStatus::Todo);

    $this->actingAs($user)
        ->patch("/tasks/{$task->id}/complete")
        ->assertRedirect();

    expect($task->refresh()->status)->toBe(TaskStatus::Completed)
        ->and($task->completed_at)->not->toBeNull();

    $this->actingAs($user)
        ->patch("/tasks/{$task->id}/reopen")
        ->assertRedirect();

    expect($task->refresh()->status)->toBe(TaskStatus::Todo)
        ->and($task->completed_at)->toBeNull();
});

test('AC-01: user cannot access another users task or attach task to another users project or parent', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $projectB = Project::factory()->for($userB)->create();
    $taskB = Task::factory()->for($userB)->create();

    // Route access isolation
    $this->actingAs($userA)->get("/tasks/{$taskB->id}")->assertNotFound();
    $this->actingAs($userA)->patch("/tasks/{$taskB->id}", ['title' => 'Hijack'])->assertNotFound();
    $this->actingAs($userA)->patch("/tasks/{$taskB->id}/complete")->assertNotFound();
    $this->actingAs($userA)->delete("/tasks/{$taskB->id}")->assertNotFound();

    // FormRequest Rule::exists user_id isolation for project_id
    $this->actingAs($userA)
        ->postJson('/tasks', [
            'title' => 'Cross-tenant project attach',
            'project_id' => $projectB->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['project_id']);

    // FormRequest Rule::exists user_id isolation for parent_task_id
    $this->actingAs($userA)
        ->postJson('/tasks', [
            'title' => 'Cross-tenant parent attach',
            'parent_task_id' => $taskB->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['parent_task_id']);
});

test('AC-02: today view shows tasks due today in user timezone and excludes upcoming and archived project tasks', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 20:00:00', 'UTC'));

    try {
        // Local date is 2026-12-16 in Asia/Jakarta
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $archivedProject = Project::factory()->for($user)->archived()->create();

        Task::factory()->for($user)->create([
            'title' => 'Jakarta Today Task',
            'due_date' => '2026-12-16',
        ]);
        Task::factory()->for($user)->create([
            'title' => 'Jakarta Upcoming Task',
            'due_date' => '2026-12-17',
        ]);
        Task::factory()->for($user)->for($archivedProject)->create([
            'title' => 'Archived Project Task',
            'due_date' => '2026-12-16',
        ]);

        $this->actingAs($user)
            ->get('/tasks?view=today')
            ->assertOk()
            ->assertSee('Jakarta Today Task')
            ->assertDontSee('Jakarta Upcoming Task')
            ->assertDontSee('Archived Project Task');

        $this->actingAs($user)
            ->get('/tasks?view=upcoming')
            ->assertOk()
            ->assertSee('Jakarta Upcoming Task')
            ->assertDontSee('Jakarta Today Task')
            ->assertDontSee('Archived Project Task');
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('AC-03: level 2 subtask creation is rejected with 422 and parent completion is independent', function (): void {
    $user = User::factory()->create();
    $parent = Task::factory()->for($user)->create(['title' => 'Parent Task']);
    $subtask = Task::factory()->for($user)->create([
        'title' => 'Subtask Level 1',
        'parent_task_id' => $parent->id,
    ]);

    // Level 2 subtask rejected
    $this->actingAs($user)
        ->postJson('/tasks', [
            'title' => 'Subtask Level 2',
            'parent_task_id' => $subtask->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['parent_task_id']);

    // Completing parent does not complete subtask
    $this->actingAs($user)->patch("/tasks/{$parent->id}/complete")->assertRedirect();
    expect($parent->refresh()->status)->toBe(TaskStatus::Completed)
        ->and($subtask->refresh()->status)->toBe(TaskStatus::Todo);

    // Deleting parent cascades to subtask
    $this->actingAs($user)->delete("/tasks/{$parent->id}")->assertRedirect();
    expect(Task::query()->find($parent->id))->toBeNull()
        ->and(Task::query()->find($subtask->id))->toBeNull();
});
