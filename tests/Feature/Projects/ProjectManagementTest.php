<?php

declare(strict_types=1);

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can create, update, archive, and unarchive their own project', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/projects', [
        'name' => 'Work Roadmap',
        'description' => 'Q1 deliverables',
        'color' => '#25B987',
    ]);

    $project = Project::query()->first();
    expect($project)->not->toBeNull()
        ->and($project->name)->toBe('Work Roadmap')
        ->and($project->color)->toBe('#25B987')
        ->and($project->status)->toBe(ProjectStatus::Active);

    $response->assertRedirect(route('projects.show', $project));

    $this->actingAs($user)->patch("/projects/{$project->id}", [
        'name' => 'Work Roadmap v2',
    ])->assertRedirect();

    expect($project->refresh()->name)->toBe('Work Roadmap v2');

    $this->actingAs($user)->patch("/projects/{$project->id}/archive")
        ->assertRedirect(route('projects.archived'));

    expect($project->refresh()->status)->toBe(ProjectStatus::Archived);

    $this->actingAs($user)->patch("/projects/{$project->id}/unarchive")
        ->assertRedirect(route('projects.show', $project));

    expect($project->refresh()->status)->toBe(ProjectStatus::Active);
});

test('AC-02: deleting a project moves its tasks to inbox instead of deleting them', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $task = Task::factory()->for($user)->for($project)->create([
        'title' => 'Keep me in Inbox',
    ]);

    $this->actingAs($user)
        ->delete("/projects/{$project->id}")
        ->assertRedirect(route('tasks.index', ['view' => 'inbox']));

    expect(Project::query()->find($project->id))->toBeNull();

    $task->refresh();
    expect($task->project_id)->toBeNull();
});

test('AC-01: user cannot view, update, archive, or delete another users project', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $projectB = Project::factory()->for($userB)->create(['name' => 'Secret B']);

    // Because of UserScope global scope, route model binding returns 404 when User A tries to access User B's project
    $this->actingAs($userA)->get("/projects/{$projectB->id}")->assertNotFound();
    $this->actingAs($userA)->patch("/projects/{$projectB->id}", ['name' => 'Hacked'])->assertNotFound();
    $this->actingAs($userA)->patch("/projects/{$projectB->id}/archive")->assertNotFound();
    $this->actingAs($userA)->delete("/projects/{$projectB->id}")->assertNotFound();

    expect(Project::withoutGlobalScopes()->find($projectB->id)->name)->toBe('Secret B');
});
