<?php

declare(strict_types=1);

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskViewService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('task view service computes today, overdue, and upcoming based on user timezone', function (): void {
    // 2026-12-15 20:00:00 UTC is 2026-12-16 03:00:00 in Asia/Jakarta (+07:00)
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 20:00:00', 'UTC'));

    try {
        $jakartaUser = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $nyUser = User::factory()->create(['timezone' => 'America/New_York']); // 2026-12-15 15:00:00

        $service = app(TaskViewService::class);

        expect($service->userLocalToday($jakartaUser))->toBe('2026-12-16')
            ->and($service->userLocalToday($nyUser))->toBe('2026-12-15');

        $overdueTask = Task::factory()->for($jakartaUser)->create([
            'title' => 'Overdue for Jakarta',
            'due_date' => '2026-12-15',
        ]);
        $todayTask = Task::factory()->for($jakartaUser)->create([
            'title' => 'Due Today for Jakarta',
            'due_date' => '2026-12-16',
        ]);
        $upcomingTask = Task::factory()->for($jakartaUser)->create([
            'title' => 'Upcoming for Jakarta',
            'due_date' => '2026-12-17',
        ]);

        $todayData = $service->today($jakartaUser);
        $upcomingData = $service->upcoming($jakartaUser);

        expect($todayData['overdue']->pluck('id')->all())->toBe([$overdueTask->id])
            ->and($todayData['today']->pluck('id')->all())->toBe([$todayTask->id])
            ->and($upcomingData->keys()->all())->toBe(['2026-12-17'])
            ->and($upcomingData->get('2026-12-17')->pluck('id')->all())->toBe([$upcomingTask->id]);
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('archived project tasks are excluded from today, upcoming, and all tasks', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

    try {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $activeProject = Project::factory()->for($user)->create(['status' => ProjectStatus::Active]);
        $archivedProject = Project::factory()->for($user)->archived()->create();

        $inboxTask = Task::factory()->for($user)->create(['title' => 'Inbox Task']);
        $activeToday = Task::factory()->for($user)->for($activeProject)->create([
            'title' => 'Active Today',
            'due_date' => '2026-12-15',
        ]);
        $archivedToday = Task::factory()->for($user)->for($archivedProject)->create([
            'title' => 'Archived Today',
            'due_date' => '2026-12-15',
        ]);
        $archivedUpcoming = Task::factory()->for($user)->for($archivedProject)->create([
            'title' => 'Archived Upcoming',
            'due_date' => '2026-12-20',
        ]);
        $completedTask = Task::factory()->for($user)->completed()->create([
            'title' => 'Completed Task',
            'status' => TaskStatus::Completed,
        ]);

        $service = app(TaskViewService::class);

        expect($service->inbox($user)->pluck('id')->all())->toBe([$inboxTask->id])
            ->and($service->today($user)['today']->pluck('id')->all())->toBe([$activeToday->id])
            ->and($service->upcoming($user)->isEmpty())->toBeTrue()
            ->and($service->allTasks($user)->pluck('id')->sort()->values()->all())
            ->toBe([$inboxTask->id, $activeToday->id])
            ->and($service->allTasks($user, ['show_completed' => true])->pluck('id')->all())
            ->toContain($completedTask->id)
            ->not->toContain($archivedToday->id)
            ->not->toContain($archivedUpcoming->id);
    } finally {
        CarbonImmutable::setTestNow();
    }
});
