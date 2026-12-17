<?php

declare(strict_types=1);

use App\Enums\MilestoneStatus;
use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\UserPlan;
use App\Livewire\Projects\ProjectDetail;
use App\Livewire\Projects\ProjectWorkspace;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectAnalyticsService;
use App\Services\ProjectService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('user can create a project with objective, dates, priority, color, and notes', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(ProjectWorkspace::class)
        ->call('openCreateModal')
        ->set('name', 'Q4 Launch Campaign')
        ->set('description', 'Coordinate marketing & product launch')
        ->set('objective', 'Reach 10,000 signups in 30 days')
        ->set('status', ProjectStatus::Active->value)
        ->set('priority', ProjectPriority::High->value)
        ->set('color', '#25B987')
        ->set('startDate', '2026-12-01')
        ->set('dueDate', '2026-12-31')
        ->set('notes', 'Weekly sync every Tuesday')
        ->call('saveProject')
        ->assertHasNoErrors();

    $project = Project::query()->where('name', 'Q4 Launch Campaign')->first();

    expect($project)->not->toBeNull()
        ->and($project->description)->toBe('Coordinate marketing & product launch')
        ->and($project->objective)->toBe('Reach 10,000 signups in 30 days')
        ->and($project->status)->toBe(ProjectStatus::Active)
        ->and($project->priority)->toBe(ProjectPriority::High)
        ->and($project->color)->toBe('#25B987')
        ->and($project->start_date?->toDateString())->toBe('2026-12-01')
        ->and($project->due_date?->toDateString())->toBe('2026-12-31')
        ->and($project->notes)->toBe('Weekly sync every Tuesday')
        ->and($project->status_changed_at)->not->toBeNull();
});

test('project progress calculates 0% Not Started when empty and 60% when 3 of 5 tasks are completed', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    $analytics = app(ProjectAnalyticsService::class);

    $emptyProgress = $analytics->calculateProgress(0, 0);
    expect($emptyProgress['percentage'])->toBe(0)
        ->and($emptyProgress['is_not_started'])->toBeTrue()
        ->and($emptyProgress['label'])->toBe(__('ourtask.projects.not_started'));

    Task::factory()->for($user)->for($project)->count(3)->create([
        'status' => TaskStatus::Completed,
    ]);
    Task::factory()->for($user)->for($project)->count(2)->create([
        'status' => TaskStatus::Todo,
    ]);

    $progress = $analytics->calculateProgress(3, 5);
    expect($progress['percentage'])->toBe(60)
        ->and($progress['is_not_started'])->toBeFalse()
        ->and($progress['label'])->toBe('60%');

    $this->actingAs($user);
    Livewire::test(ProjectDetail::class, ['project' => $project])
        ->assertSee('60%');
});

test('user can create, update, cycle status, and delete project milestones', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    $this->actingAs($user);

    Livewire::test(ProjectDetail::class, ['project' => $project])
        ->call('setTab', 'milestones')
        ->call('openCreateMilestoneModal')
        ->set('milestoneTitle', 'Campaign Planning')
        ->set('milestoneDescription', 'Finalize messaging and budget')
        ->set('milestoneDueDate', '2026-12-10')
        ->set('milestoneStatus', MilestoneStatus::NotStarted->value)
        ->call('saveMilestone')
        ->assertHasNoErrors();

    $milestone = ProjectMilestone::query()->where('project_id', $project->id)->first();
    expect($milestone)->not->toBeNull()
        ->and($milestone->title)->toBe('Campaign Planning')
        ->and($milestone->status)->toBe(MilestoneStatus::NotStarted);

    Livewire::test(ProjectDetail::class, ['project' => $project])
        ->call('cycleMilestoneStatus', $milestone->id);

    expect($milestone->refresh()->status)->toBe(MilestoneStatus::InProgress);

    Livewire::test(ProjectDetail::class, ['project' => $project])
        ->call('cycleMilestoneStatus', $milestone->id);

    expect($milestone->refresh()->status)->toBe(MilestoneStatus::Completed)
        ->and($milestone->completed_at)->not->toBeNull();

    Livewire::test(ProjectDetail::class, ['project' => $project])
        ->call('deleteMilestone', $milestone->id);

    expect(ProjectMilestone::query()->find($milestone->id))->toBeNull();
});

test('duplicating a project copies its structure and milestones', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create([
        'name' => 'Website Redesign',
        'objective' => 'Improve conversion by 20%',
        'priority' => ProjectPriority::Urgent,
        'color' => '#3B82F6',
        'notes' => 'Keep mobile-first',
    ]);

    ProjectMilestone::factory()->for($user)->for($project)->create([
        'title' => 'Wireframes',
        'status' => MilestoneStatus::Completed,
        'sort_order' => 1,
    ]);
    ProjectMilestone::factory()->for($user)->for($project)->create([
        'title' => 'Development',
        'status' => MilestoneStatus::InProgress,
        'sort_order' => 2,
    ]);

    $service = app(ProjectService::class);
    $copy = $service->duplicateProject($project);

    expect($copy->id)->not->toBe($project->id)
        ->and($copy->name)->toBe('Website Redesign (Copy)')
        ->and($copy->objective)->toBe('Improve conversion by 20%')
        ->and($copy->priority)->toBe(ProjectPriority::Urgent)
        ->and($copy->color)->toBe('#3B82F6')
        ->and($copy->notes)->toBe('Keep mobile-first')
        ->and($copy->status)->toBe(ProjectStatus::Active);

    $copiedMilestones = $copy->milestones()->get();
    expect($copiedMilestones)->toHaveCount(2)
        ->and($copiedMilestones->pluck('title')->all())->toBe(['Wireframes', 'Development'])
        ->and($copiedMilestones->every(fn (ProjectMilestone $m): bool => $m->status === MilestoneStatus::NotStarted))->toBeTrue();
});

test('archiving a project excludes it from active count while preserving its tasks', function (): void {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['status' => ProjectStatus::Active]);
    $task = Task::factory()->for($user)->for($project)->create(['title' => 'Historical task']);

    $service = app(ProjectService::class);
    $service->archive($project);

    expect($project->refresh()->status)->toBe(ProjectStatus::Archived)
        ->and($project->archived_at)->not->toBeNull()
        ->and($service->quotaSummary($user)['used'])->toBe(0)
        ->and($task->refresh()->project_id)->toBe($project->id);
});

test('deleting a project can either keep tasks detached or delete them together', function (): void {
    $user = User::factory()->create();
    $service = app(ProjectService::class);

    // Option 1: keep tasks (detach)
    $projectKeep = Project::factory()->for($user)->create();
    $keptTask = Task::factory()->for($user)->for($projectKeep)->create(['title' => 'Keep me']);

    $service->deleteProject($projectKeep, deleteTasks: false);

    expect(Project::query()->find($projectKeep->id))->toBeNull()
        ->and($keptTask->refresh()->project_id)->toBeNull();

    // Option 2: delete tasks with project
    $projectDelete = Project::factory()->for($user)->create();
    $deletedTask = Task::factory()->for($user)->for($projectDelete)->create(['title' => 'Delete me']);

    $service->deleteProject($projectDelete, deleteTasks: true);

    expect(Project::query()->find($projectDelete->id))->toBeNull()
        ->and(Task::query()->find($deletedTask->id))->toBeNull();
});

test('free plan limits active projects to 3 while pro plan allows unlimited', function (): void {
    $freeUser = User::factory()->create(['plan' => UserPlan::Free]);
    $service = app(ProjectService::class);

    $p1 = $service->createProject($freeUser, ['name' => 'Active 1']);
    $service->createProject($freeUser, ['name' => 'Active 2']);
    $service->createProject($freeUser, ['name' => 'Active 3']);

    expect(fn () => $service->createProject($freeUser, ['name' => 'Active 4']))
        ->toThrow(AuthorizationException::class);

    // Archiving one frees up an active slot
    $service->archive($p1);
    $p4 = $service->createProject($freeUser, ['name' => 'Active 4']);
    expect($p4->status)->toBe(ProjectStatus::Active);

    // Pro user can create > 3 active projects
    $proUser = User::factory()->create(['plan' => UserPlan::Pro]);
    for ($i = 1; $i <= 5; $i++) {
        $created = $service->createProject($proUser, ['name' => "Pro Project {$i}"]);
        expect($created->status)->toBe(ProjectStatus::Active);
    }
});

test('user cannot view, update, or delete another users project or milestones', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $projectB = Project::factory()->for($userB)->create(['name' => 'Private B']);
    $milestoneB = ProjectMilestone::factory()->for($userB)->for($projectB)->create(['title' => 'Secret Milestone']);

    $this->actingAs($userA);

    // UserScope isolates queries for User A
    expect(Project::query()->find($projectB->id))->toBeNull()
        ->and(ProjectMilestone::query()->find($milestoneB->id))->toBeNull();

    // Policy also denies direct model checks
    expect($userA->can('view', $projectB))->toBeFalse()
        ->and($userA->can('update', $projectB))->toBeFalse()
        ->and($userA->can('delete', $projectB))->toBeFalse()
        ->and($userA->can('view', $milestoneB))->toBeFalse()
        ->and($userA->can('update', $milestoneB))->toBeFalse()
        ->and($userA->can('delete', $milestoneB))->toBeFalse();
});
