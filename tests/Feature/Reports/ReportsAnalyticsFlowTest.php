<?php

declare(strict_types=1);

use App\Enums\HabitFrequency;
use App\Enums\HabitFrequencyType;
use App\Enums\HabitLogStatus;
use App\Enums\HabitStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Livewire\Reports\ReportsWorkspace;
use App\Models\CalendarEvent;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\HabitSchedule;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\ReportAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('aggregates metrics from tasks, projects, habits, and calendar events across all 5 periods', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

    $user = User::factory()->create([
        'plan' => 'pro',
        'timezone' => 'Asia/Jakarta',
    ]);

    $this->actingAs($user);

    $project = Project::factory()->create([
        'user_id' => $user->id,
        'name' => 'Website Launch',
        'status' => ProjectStatus::Active,
        'due_date' => '2026-12-25',
    ]);

    Task::factory()->create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'title' => 'Completed task',
        'status' => TaskStatus::Completed,
        'completed_at' => CarbonImmutable::parse('2026-12-15 14:00:00', 'Asia/Jakarta'),
        'created_at' => CarbonImmutable::parse('2026-12-14 09:00:00', 'Asia/Jakarta'),
    ]);

    Task::factory()->create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'title' => 'Open task',
        'status' => TaskStatus::Todo,
        'due_date' => '2026-12-18',
        'created_at' => CarbonImmutable::parse('2026-12-14 10:00:00', 'Asia/Jakarta'),
    ]);

    $habit = Habit::create([
        'user_id' => $user->id,
        'name' => 'Morning Walk',
        'category' => 'health_fitness',
        'frequency' => HabitFrequency::Daily,
        'start_date' => '2026-12-14',
        'timezone_context' => 'Asia/Jakarta',
        'status' => HabitStatus::Active,
        'is_archived' => false,
    ]);

    HabitSchedule::create([
        'habit_id' => $habit->id,
        'frequency_type' => HabitFrequencyType::Daily,
        'effective_from' => '2026-12-14',
    ]);

    HabitLog::create([
        'habit_id' => $habit->id,
        'user_id' => $user->id,
        'scheduled_local_date' => '2026-12-14',
        'completed_at' => CarbonImmutable::parse('2026-12-14 08:00:00', 'Asia/Jakarta'),
        'status' => HabitLogStatus::Completed,
    ]);

    CalendarEvent::create([
        'user_id' => $user->id,
        'title' => 'Design Sync',
        'category' => 'meeting',
        'start_at' => CarbonImmutable::parse('2026-12-16 13:00:00', 'Asia/Jakarta'),
        'end_at' => CarbonImmutable::parse('2026-12-16 14:00:00', 'Asia/Jakarta'),
    ]);

    $component = Livewire::test(ReportsWorkspace::class)
        ->assertStatus(200)
        ->assertViewHas('totalTasks', 2)
        ->assertViewHas('completedTasks', 1)
        ->assertViewHas('taskCompletionRate', 50)
        ->assertViewHas('activeProjectsCount', 1)
        ->assertViewHas('eventsCount', 1);

    foreach (['month', 'quarter', 'year'] as $period) {
        $component->call('setTimeframe', $period)
            ->assertSet('timeframe', $period)
            ->assertViewHas('totalTasks', 2)
            ->assertViewHas('completedTasks', 1);
    }

    $component->set('customStart', '2026-12-14')
        ->set('customEnd', '2026-12-20')
        ->call('applyCustomRange')
        ->assertSet('timeframe', 'custom')
        ->assertViewHas('totalTasks', 2)
        ->assertViewHas('completedTasks', 1)
        ->assertViewHas('eventsCount', 1);

    CarbonImmutable::setTestNow();
});

it('never counts tasks without a due_date as overdue', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $this->actingAs($user);

    // Old open task with NO due_date — must NOT be counted as overdue
    Task::factory()->create([
        'user_id' => $user->id,
        'title' => 'No deadline task',
        'status' => TaskStatus::Todo,
        'due_date' => null,
        'created_at' => CarbonImmutable::parse('2026-11-01 09:00:00', 'Asia/Jakarta'),
    ]);

    // Open task with past due_date — SHOULD be counted as overdue
    Task::factory()->create([
        'user_id' => $user->id,
        'title' => 'Past due task',
        'status' => TaskStatus::Todo,
        'due_date' => '2026-12-10',
        'created_at' => CarbonImmutable::parse('2026-12-15 09:00:00', 'Asia/Jakarta'),
    ]);

    $report = app(ReportAnalyticsService::class)->buildReport($user, 'week');

    expect($report['overdueTasksCount'])->toBe(1)
        ->and($report['overdueTasks']->pluck('title')->all())->toBe(['Past due task']);

    CarbonImmutable::setTestNow();
});

it('excludes unscheduled habit days when calculating habit consistency', function (): void {
    // Wednesday 2026-12-16
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $this->actingAs($user);

    // Scheduled only on Monday (1) and Wednesday (3)
    $habit = Habit::create([
        'user_id' => $user->id,
        'name' => 'Gym MW',
        'category' => 'health_fitness',
        'frequency' => HabitFrequency::Custom,
        'schedule_days' => [1, 3],
        'start_date' => '2026-12-14', // Monday
        'timezone_context' => 'Asia/Jakarta',
        'status' => HabitStatus::Active,
        'is_archived' => false,
    ]);

    HabitSchedule::create([
        'habit_id' => $habit->id,
        'frequency_type' => HabitFrequencyType::Custom,
        'weekdays' => [1, 3],
        'effective_from' => '2026-12-14',
    ]);

    // Completed on Monday 2026-12-14 and Wednesday 2026-12-16 (Tuesday 15 is unscheduled)
    foreach (['2026-12-14', '2026-12-16'] as $date) {
        HabitLog::create([
            'habit_id' => $habit->id,
            'user_id' => $user->id,
            'scheduled_local_date' => $date,
            'completed_at' => CarbonImmutable::parse($date.' 09:00:00', 'Asia/Jakarta'),
            'status' => HabitLogStatus::Completed,
        ]);
    }

    $report = app(ReportAnalyticsService::class)->buildReport($user, 'week');

    // Only 2 scheduled days (Mon & Wed) fell due, and both are completed => 100%
    expect($report['habitConsistency'])->toBe(100);

    CarbonImmutable::setTestNow();
});

it('compares against an equal-duration previous period', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $this->actingAs($user);

    // Previous week (Dec 7 - Dec 13): 1 of 2 completed => 50%
    Task::factory()->create([
        'user_id' => $user->id,
        'status' => TaskStatus::Completed,
        'created_at' => CarbonImmutable::parse('2026-12-08 10:00:00', 'Asia/Jakarta'),
        'completed_at' => CarbonImmutable::parse('2026-12-08 12:00:00', 'Asia/Jakarta'),
    ]);
    Task::factory()->create([
        'user_id' => $user->id,
        'status' => TaskStatus::Todo,
        'created_at' => CarbonImmutable::parse('2026-12-09 10:00:00', 'Asia/Jakarta'),
    ]);

    // Current week (Dec 14 - Dec 20): 1 of 1 completed => 100% (+50% delta)
    Task::factory()->create([
        'user_id' => $user->id,
        'status' => TaskStatus::Completed,
        'created_at' => CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'),
        'completed_at' => CarbonImmutable::parse('2026-12-15 12:00:00', 'Asia/Jakarta'),
    ]);

    $service = app(ReportAnalyticsService::class);
    $bounds = $service->periodBounds('custom', CarbonImmutable::now('Asia/Jakarta'), 0, '2026-12-14', '2026-12-16');

    expect($bounds['prevStart']->toDateString())->toBe('2026-12-11')
        ->and($bounds['prevEnd']->toDateString())->toBe('2026-12-13');

    $report = $service->buildReport($user, 'week');

    expect($report['taskCompletionRate'])->toBe(100)
        ->and($report['taskRateDelta'])->toBe(50);

    CarbonImmutable::setTestNow();
});

it('allows csv export for pro users and gates custom range and export for free users', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

    $freeUser = User::factory()->create(['plan' => 'free', 'timezone' => 'Asia/Jakarta']);
    $this->actingAs($freeUser);

    Livewire::test(ReportsWorkspace::class)
        ->call('setTimeframe', 'custom')
        ->assertSet('showUpgradeModal', true)
        ->assertSet('timeframe', 'week')
        ->set('showUpgradeModal', false)
        ->call('exportCsv')
        ->assertSet('showUpgradeModal', true)
        ->set('showUpgradeModal', false)
        ->call('exportPdf')
        ->assertSet('showUpgradeModal', true);

    $proUser = User::factory()->create(['plan' => 'pro', 'timezone' => 'Asia/Jakarta']);
    $this->actingAs($proUser);

    Task::factory()->create([
        'user_id' => $proUser->id,
        'title' => 'Pro Report Task',
        'status' => TaskStatus::Completed,
        'created_at' => CarbonImmutable::parse('2026-12-15 09:00:00', 'Asia/Jakarta'),
        'completed_at' => CarbonImmutable::parse('2026-12-15 11:00:00', 'Asia/Jakarta'),
    ]);

    Livewire::test(ReportsWorkspace::class)
        ->call('exportCsv')
        ->assertSet('showUpgradeModal', false)
        ->assertFileDownloaded();

    CarbonImmutable::setTestNow();
});

it('isolates reports data per user', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

    $userA = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $userB = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    $this->actingAs($userB);

    Project::factory()->create([
        'user_id' => $userB->id,
        'name' => 'Secret Project B',
        'status' => ProjectStatus::Active,
    ]);

    Task::factory()->create([
        'user_id' => $userB->id,
        'title' => 'Secret Task B',
        'status' => TaskStatus::Completed,
        'created_at' => CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'),
        'completed_at' => CarbonImmutable::parse('2026-12-15 12:00:00', 'Asia/Jakarta'),
    ]);

    CalendarEvent::create([
        'user_id' => $userB->id,
        'title' => 'Secret Event B',
        'category' => 'meeting',
        'start_at' => CarbonImmutable::parse('2026-12-16 13:00:00', 'Asia/Jakarta'),
    ]);

    $this->actingAs($userA);

    Livewire::test(ReportsWorkspace::class)
        ->assertViewHas('totalTasks', 0)
        ->assertViewHas('completedTasks', 0)
        ->assertViewHas('activeProjectsCount', 0)
        ->assertViewHas('eventsCount', 0)
        ->assertDontSee('Secret Project B')
        ->assertDontSee('Secret Task B');

    CarbonImmutable::setTestNow();
});
