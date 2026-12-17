<?php

declare(strict_types=1);

use App\Ai\Agents\GeneralChatAgent;
use App\Ai\Agents\TaskAssistantAgent;
use App\Enums\AiDraftStatus;
use App\Enums\HabitFrequencyType;
use App\Enums\InboxItemStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserPlan;
use App\Livewire\Ai\AiWorkspace;
use App\Livewire\Calendar\CalendarWorkspace;
use App\Livewire\Dashboard\DashboardInteractive;
use App\Livewire\Habits\HabitWorkspace;
use App\Livewire\Inbox\InboxWorkspace;
use App\Livewire\Projects\ProjectDetail;
use App\Livewire\Projects\ProjectWorkspace;
use App\Livewire\Reports\ReportsWorkspace;
use App\Livewire\Tasks\QuickCreateTaskModal;
use App\Livewire\Tasks\TaskWorkspace;
use App\Models\AiActionDraft;
use App\Models\Habit;
use App\Models\InboxItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Laravel\Ai\Exceptions\RateLimitedException;
use Livewire\Livewire;

it('allows creating, completing, editing, subtasking, and deleting tasks reactively in TaskWorkspace', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    $component = Livewire::actingAs($user)
        ->test(TaskWorkspace::class, ['view' => 'all'])
        ->set('newTitle', 'Livewire Reactive Task')
        ->set('newPriority', TaskPriority::High->value)
        ->call('createTask')
        ->assertDispatched('notify', type: 'success');

    $task = Task::query()->where('title', 'Livewire Reactive Task')->firstOrFail();

    $component
        ->call('toggleComplete', $task->id)
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::Completed);

    $component
        ->call('toggleComplete', $task->id)
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::Todo);

    $component
        ->call('startEdit', $task->id)
        ->set('editTitle', 'Updated Livewire Task')
        ->call('updateTask')
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->title)->toBe('Updated Livewire Task');

    $component
        ->set("subtaskTitles.{$task->id}", 'Subtask One')
        ->call('addSubtask', $task->id)
        ->assertDispatched('notify', type: 'success');

    $subtask = Task::query()->where('parent_task_id', $task->id)->firstOrFail();
    expect($subtask->title)->toBe('Subtask One');

    $component
        ->call('deleteTask', $task->id)
        ->assertDispatched('notify', type: 'success');

    expect(Task::query()->find($task->id))->toBeNull();
});

it('prevents TaskWorkspace from mutating another users task', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $task = Task::factory()->for($owner)->create(['title' => 'Owner Only']);

    Livewire::actingAs($other)
        ->test(TaskWorkspace::class, ['view' => 'all'])
        ->call('toggleComplete', $task->id)
        ->assertDispatched('notify', type: 'error');

    expect($task->refresh()->status)->toBe(TaskStatus::Todo);
});

it('allows toggling tasks and checking in habits in DashboardInteractive', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $task = Task::factory()->for($user)->create([
        'title' => 'Dashboard Task',
        'due_date' => now('Asia/Jakarta')->toDateString(),
        'status' => TaskStatus::Todo,
    ]);
    $habit = Habit::factory()->for($user)->create(['name' => 'Drink Water']);

    Livewire::actingAs($user)
        ->test(DashboardInteractive::class)
        ->call('toggleTask', $task->id)
        ->assertDispatched('notify', type: 'success')
        ->call('checkInHabit', $habit->id)
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::Completed);
    expect($habit->logs()->count())->toBe(1);
});

it('enforces free tier 3-habit limit and supports check-in and edit in HabitWorkspace', function (): void {
    $user = User::factory()->create(['plan' => 'free', 'timezone' => 'Asia/Jakarta']);
    Habit::factory()->count(3)->for($user)->create();

    Livewire::actingAs($user)
        ->test(HabitWorkspace::class)
        ->set('name', 'Fourth Habit')
        ->call('createHabit')
        ->assertSet('showUpgradeModal', true)
        ->assertDispatched('notify', type: 'error');

    expect(Habit::query()->where('user_id', $user->id)->count())->toBe(3);

    $habit = Habit::query()->where('user_id', $user->id)->firstOrFail();

    Livewire::actingAs($user)
        ->test(HabitWorkspace::class)
        ->call('checkIn', $habit->id)
        ->assertDispatched('notify', type: 'success')
        ->call('startEdit', $habit->id)
        ->set('editName', 'Renamed Habit')
        ->call('updateHabit')
        ->assertDispatched('notify', type: 'success');

    expect($habit->refresh()->name)->toBe('Renamed Habit');
});

it('creates a task via QuickCreateTaskModal, closes modal, and dispatches events', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    Livewire::actingAs($user)
        ->test(QuickCreateTaskModal::class)
        ->call('openModal')
        ->assertSet('open', true)
        ->set('title', '')
        ->call('save')
        ->assertHasErrors(['title'])
        ->assertSet('open', true)
        ->assertDispatched('notify', type: 'error')
        ->set('title', 'Global Modal Task')
        ->set('priority', TaskPriority::High->value)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('open', false)
        ->assertSet('title', '')
        ->assertDispatched('task-created')
        ->assertDispatched('notify', type: 'success');

    expect(Task::query()->where('user_id', $user->id)->where('title', 'Global Modal Task')->exists())->toBeTrue();
});

it('switches cleanly from completed to board tab without keeping completed active', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    Livewire::actingAs($user)
        ->test(TaskWorkspace::class, ['view' => 'all', 'filters' => ['show_completed' => true]])
        ->assertSet('tab', 'completed')
        ->assertSet('viewMode', 'list')
        ->call('setTab', 'board')
        ->assertSet('tab', 'board')
        ->assertSet('viewMode', 'board')
        ->call('setTab', 'inbox')
        ->assertSet('tab', 'inbox')
        ->assertSet('viewMode', 'list')
        ->assertSet('showCompleted', false);
});

it('moves tasks across Kanban columns via moveTask and enforces authorization', function (): void {
    $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $other = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $task = Task::factory()->for($owner)->create([
        'title' => 'Kanban Task',
        'status' => TaskStatus::Todo,
    ]);

    Livewire::actingAs($owner)
        ->test(TaskWorkspace::class, ['view' => 'today'])
        ->call('setTab', 'board')
        ->call('moveTask', $task->id, 'in_progress')
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::InProgress);

    Livewire::actingAs($owner)
        ->test(TaskWorkspace::class, ['view' => 'today'])
        ->call('moveTask', $task->id, 'completed')
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::Completed);
    expect($task->completed_at)->not->toBeNull();

    Livewire::actingAs($owner)
        ->test(TaskWorkspace::class, ['view' => 'today'])
        ->call('moveTask', $task->id, 'todo')
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::Todo);
    expect($task->completed_at)->toBeNull();

    Livewire::actingAs($other)
        ->test(TaskWorkspace::class, ['view' => 'today'])
        ->call('moveTask', $task->id, 'completed')
        ->assertDispatched('notify', type: 'error');

    expect($task->refresh()->status)->toBe(TaskStatus::Todo);
});

it('creates, edits, archives, unarchives, and deletes projects reactively in ProjectWorkspace', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    $component = Livewire::actingAs($user)
        ->test(ProjectWorkspace::class)
        ->call('openCreateModal')
        ->assertSet('showModal', true)
        ->set('name', 'Stitch Project Alpha')
        ->set('description', 'Project description')
        ->set('color', '#7655D9')
        ->call('saveProject')
        ->assertSet('showModal', false)
        ->assertDispatched('notify', type: 'success');

    $project = Project::query()->where('user_id', $user->id)->where('name', 'Stitch Project Alpha')->firstOrFail();

    $component
        ->call('openEditModal', $project->id)
        ->set('name', 'Stitch Project Beta')
        ->call('saveProject')
        ->assertDispatched('notify', type: 'success');

    expect($project->refresh()->name)->toBe('Stitch Project Beta');

    $component
        ->call('archiveProject', $project->id)
        ->assertDispatched('notify', type: 'success');

    expect($project->refresh()->isArchived())->toBeTrue();

    $component
        ->call('unarchiveProject', $project->id)
        ->assertDispatched('notify', type: 'success');

    expect($project->refresh()->isArchived())->toBeFalse();

    $component
        ->call('deleteProject', $project->id)
        ->assertDispatched('notify', type: 'success');

    expect(Project::query()->find($project->id))->toBeNull();
});

it('adds and toggles tasks reactively in ProjectDetail and enforces authorization', function (): void {
    $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $other = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $project = Project::factory()->for($owner)->create(['name' => 'Detail Project']);

    $component = Livewire::actingAs($owner)
        ->test(ProjectDetail::class, ['project' => $project])
        ->set('newTaskTitle', 'Project Detail Task')
        ->call('addTask')
        ->assertDispatched('notify', type: 'success');

    $task = Task::query()->where('project_id', $project->id)->where('title', 'Project Detail Task')->firstOrFail();

    $component
        ->call('toggleTaskComplete', $task->id)
        ->assertDispatched('notify', type: 'success');

    expect($task->refresh()->status)->toBe(TaskStatus::Completed);

    Livewire::actingAs($other)
        ->test(ProjectDetail::class, ['project' => $project])
        ->assertNotFound();

    expect($task->refresh()->status)->toBe(TaskStatus::Completed);
});

it('switches tabs, navigates calendar, and computes progress in HabitWorkspace', function (): void {
    $user = User::factory()->create(['plan' => 'free', 'timezone' => 'Asia/Jakarta']);
    $habit = Habit::factory()->for($user)->create(['name' => 'Read a Book']);

    $component = Livewire::actingAs($user)
        ->test(HabitWorkspace::class)
        ->assertSet('activeTab', 'overview')
        ->assertViewHas('todayProgressPct', 0)
        ->call('setTab', 'calendar')
        ->assertSet('activeTab', 'calendar')
        ->call('previousMonth')
        ->call('nextMonth')
        ->call('setTab', 'overview')
        ->call('checkIn', $habit->id)
        ->assertDispatched('notify', type: 'success')
        ->assertViewHas('todayProgressPct', 100);
});

it('renders calendar page and supports navigation, category filters, task creation, and user isolation in CalendarWorkspace', function (): void {
    $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $other = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    $this->actingAs($owner)
        ->get(route('calendar.index'))
        ->assertOk()
        ->assertSeeLivewire(CalendarWorkspace::class);

    $otherTask = Task::factory()->for($other)->create([
        'title' => 'Secret Other Task',
        'due_date' => now('Asia/Jakarta')->toDateString(),
    ]);

    $habit = Habit::factory()->for($owner)->create(['name' => 'Morning Meditation']);
    $habit->schedules()->create([
        'frequency_type' => HabitFrequencyType::Daily,
        'effective_from' => now('Asia/Jakarta')->toDateString(),
    ]);

    $component = Livewire::actingAs($owner)
        ->test(CalendarWorkspace::class)
        ->assertDontSee('Secret Other Task')
        ->assertSee('Morning Meditation')
        ->call('setViewMode', 'month')
        ->assertSet('viewMode', 'month')
        ->call('setCategory', 'tasks')
        ->assertSet('category', 'tasks')
        ->call('previousPeriod')
        ->call('nextPeriod')
        ->call('goToday')
        ->call('openAddModal')
        ->assertSet('showAddModal', true)
        ->set('newTitle', 'Calendar Scheduled Task')
        ->call('createTask')
        ->assertSet('showAddModal', false)
        ->assertDispatched('task-created')
        ->assertDispatched('notify', type: 'success');

    expect(Task::query()->where('user_id', $owner->id)->where('title', 'Calendar Scheduled Task')->exists())->toBeTrue();

    $component
        ->call('toggleTask', $otherTask->id)
        ->assertDispatched('notify', type: 'error');
});

it('renders AI assistant page, selects quick actions, generates draft with faked AI, and confirms or discards drafts in AiWorkspace', function (): void {
    $owner = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'en']);
    $other = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'en']);

    $this->actingAs($owner)
        ->get(route('ai.index'))
        ->assertOk()
        ->assertSeeLivewire(AiWorkspace::class);

    TaskAssistantAgent::fake([
        [
            'summary' => 'Generated 2 sprint tasks.',
            'tasks' => [
                [
                    'title' => 'Prepare release checklist',
                    'description' => 'Verify migrations and tests',
                    'priority' => 'high',
                    'due_date' => now()->toDateString(),
                    'project_id' => null,
                ],
                [
                    'title' => 'Draft release notes',
                    'description' => null,
                    'priority' => 'low',
                    'due_date' => null,
                    'project_id' => null,
                ],
            ],
        ],
    ]);

    $component = Livewire::actingAs($owner)
        ->test(AiWorkspace::class)
        ->call('selectQuickAction', 'daily_planner')
        ->assertSet('featureKey', 'daily_planner')
        ->call('selectQuickAction', 'other')
        ->assertSet('featureKey', 'other')
        ->call('selectQuickAction', 'task_assistant')
        ->assertSet('featureKey', 'task_assistant')
        ->call('useExample', 'Plan my release tasks for today')
        ->assertSet('prompt', 'Plan my release tasks for today')
        ->call('generate')
        ->assertSet('prompt', '')
        ->assertDispatched('notify', type: 'success');

    $draft = AiActionDraft::query()->where('user_id', $owner->id)->firstOrFail();
    expect($draft->status)->toBe(AiDraftStatus::Pending);
    expect(Task::query()->where('user_id', $owner->id)->count())->toBe(0);

    $component
        ->call('removeDraftItem', $draft->id, 1)
        ->call('confirmDraft', $draft->id)
        ->assertDispatched('notify', type: 'success');

    expect($draft->refresh()->status)->toBe(AiDraftStatus::Confirmed);
    expect(Task::query()->where('user_id', $owner->id)->where('title', 'Prepare release checklist')->exists())->toBeTrue();
    expect(Task::query()->where('user_id', $owner->id)->where('title', 'Draft release notes')->exists())->toBeFalse();

    $discardableDraft = AiActionDraft::factory()->for($owner)->create([
        'status' => AiDraftStatus::Pending,
        'expires_at' => now()->addHour(),
    ]);

    $component
        ->call('discardDraft', $discardableDraft->id)
        ->assertDispatched('notify', type: 'success');

    expect($discardableDraft->refresh()->status)->toBe(AiDraftStatus::Discarded);

    $otherDraft = AiActionDraft::factory()->for($other)->create([
        'status' => AiDraftStatus::Pending,
        'expires_at' => now()->addHour(),
    ]);

    Livewire::actingAs($owner)
        ->test(AiWorkspace::class)
        ->call('confirmDraft', $otherDraft->id)
        ->assertNotFound();

    expect($otherDraft->refresh()->status)->toBe(AiDraftStatus::Pending);
});

it('dispatches optimistic chat lifecycle events and restores prompt on failure in AiWorkspace', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'en']);

    TaskAssistantAgent::fake([
        [
            'summary' => 'Generated 1 task.',
            'tasks' => [
                [
                    'title' => 'Ship optimistic chat',
                    'description' => null,
                    'priority' => 'medium',
                    'due_date' => null,
                    'project_id' => null,
                ],
            ],
        ],
    ]);

    Livewire::actingAs($user)
        ->test(AiWorkspace::class)
        ->call('generate', 'Plan optimistic chat')
        ->assertSet('prompt', '')
        ->assertSet('lastPrompt', 'Plan optimistic chat')
        ->assertDispatched('ai-generate-finished', status: 'success');

    TaskAssistantAgent::fake(function (): never {
        throw RateLimitedException::forProvider('gemini');
    });

    Livewire::actingAs($user)
        ->test(AiWorkspace::class)
        ->call('generate', 'Preserve this failed prompt')
        ->assertSet('prompt', 'Preserve this failed prompt')
        ->assertDispatched('notify', type: 'error')
        ->assertDispatched('ai-generate-finished', status: 'error', restorePrompt: 'Preserve this failed prompt');
});

it('keeps other mode selected after generate and renders conversational bubble without Confirm & Save', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'id']);

    GeneralChatAgent::fake([
        [
            'reply' => 'Halo! Ada yang bisa saya bantu hari ini untuk mengatur fokusmu?',
            'bullet_points' => ['Mulai dari satu tugas terpenting', 'Ambil jeda singkat tiap 25 menit'],
        ],
    ]);

    Livewire::actingAs($user)
        ->test(AiWorkspace::class)
        ->call('selectQuickAction', 'other')
        ->assertSet('featureKey', 'other')
        ->call('generate', 'Halo, lagi capek banget nih')
        ->assertSet('featureKey', 'other')
        ->assertSet('prompt', '')
        ->assertDispatched('ai-generate-finished', status: 'success')
        ->assertSee('Halo! Ada yang bisa saya bantu hari ini untuk mengatur fokusmu?')
        ->assertSee('Mulai dari satu tugas terpenting')
        ->assertSee(__('ourtask.ai.copy'))
        ->assertDontSee(__('ourtask.ai.confirm_save'));

    expect(Task::query()->where('user_id', $user->id)->count())->toBe(0);
});

it('persists chronological chat history in user session without duplicate responses and clears on clearHistory', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'en']);

    GeneralChatAgent::fake([
        [
            'reply' => 'Unique AI Reply One',
            'bullet_points' => [],
        ],
    ]);

    Livewire::actingAs($user)
        ->test(AiWorkspace::class)
        ->call('selectQuickAction', 'other')
        ->call('generate', 'First user question')
        ->assertSee('First user question')
        ->assertSee('Unique AI Reply One');

    $sessionsKey = "ai_chat_sessions_{$user->id}";
    $storedSessions = session()->get($sessionsKey);
    expect($storedSessions)->toHaveCount(1);
    expect($storedSessions[0]['messages'])->toHaveCount(2);

    // Re-mount component (simulating navigation away and back / page reload)
    $remounted = Livewire::actingAs($user)->test(AiWorkspace::class);
    $html = $remounted->html();

    expect(substr_count($html, '>First user question</p>'))->toBe(1);
    expect(substr_count($html, '>Unique AI Reply One</p>'))->toBe(1);

    // Clear history removes all sessions and resets view to welcome message
    $remounted
        ->call('clearHistory')
        ->assertSet('chatHistory', [])
        ->assertSet('sessions', [])
        ->assertDispatched('notify', type: 'success')
        ->assertDontSee('>First user question</p>', false)
        ->assertSee(__('ourtask.ai.welcome_message'));

    expect(session()->has($sessionsKey))->toBeFalse();
});

it('supports multi-session new, switch, rename, and delete actions in AiWorkspace', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'en']);

    GeneralChatAgent::fake([
        ['reply' => 'Reply in session one', 'bullet_points' => []],
    ]);

    TaskAssistantAgent::fake([
        [
            'summary' => 'Reply in session two',
            'tasks' => [
                [
                    'title' => 'Review roadmap',
                    'description' => null,
                    'priority' => 'high',
                    'due_date' => null,
                    'project_id' => null,
                ],
            ],
        ],
    ]);

    $component = Livewire::actingAs($user)
        ->test(AiWorkspace::class)
        ->call('selectQuickAction', 'other')
        ->call('generate', 'Session one prompt about focus')
        ->assertSee('Reply in session one');

    $firstSessionId = $component->get('activeSessionId');
    expect($component->get('activeSessionTitle'))->toBe('Session one prompt about focus');

    // 1. Rename first session
    $component
        ->call('renameSession', $firstSessionId, 'Focus Brainstorming')
        ->assertSet('activeSessionTitle', 'Focus Brainstorming')
        ->assertDispatched('notify', type: 'success');

    // 2. Create new session and switch it to task_assistant mode
    $component
        ->call('newSession')
        ->assertDispatched('notify', type: 'success')
        ->call('selectQuickAction', 'task_assistant')
        ->assertSet('chatHistory', [])
        ->assertSee(__('ourtask.ai.welcome_message'));

    $secondSessionId = $component->get('activeSessionId');
    expect($secondSessionId)->not->toBe($firstSessionId);

    $component
        ->call('generate', 'Create roadmap task')
        ->assertSee('Reply in session two');

    expect($component->get('sessions'))->toHaveCount(2);

    // 3. Switch back to first session (syncs mode back to 'other' and loads messages)
    $component
        ->call('switchSession', $firstSessionId)
        ->assertSet('activeSessionId', $firstSessionId)
        ->assertSet('activeSessionTitle', 'Focus Brainstorming')
        ->assertSet('featureKey', 'other')
        ->assertSee('Reply in session one')
        ->assertDontSee('Reply in session two');

    // 4. Delete active (first) session -> automatically switches to second session
    $component
        ->call('deleteSession', $firstSessionId)
        ->assertSet('activeSessionId', $secondSessionId)
        ->assertSet('featureKey', 'task_assistant')
        ->assertDispatched('notify', type: 'success')
        ->assertSee('Reply in session two')
        ->assertDontSee('Focus Brainstorming');

    expect($component->get('sessions'))->toHaveCount(1);
});

it('renders reports page, switches timeframes and sub-tabs, and enforces user isolation in ReportsWorkspace', function (): void {
    $owner = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'en']);
    $other = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'en']);

    $ownerProject = Project::factory()->for($owner)->create(['name' => 'Owner Analytics Project']);
    $otherProject = Project::factory()->for($other)->create(['name' => 'Secret Other Project']);

    Task::factory()->for($owner)->create([
        'title' => 'Owner Report Task',
        'project_id' => $ownerProject->id,
        'status' => TaskStatus::Completed,
        'due_date' => now('Asia/Jakarta')->toDateString(),
    ]);

    Task::factory()->for($other)->create([
        'title' => 'Other Secret Task',
        'project_id' => $otherProject->id,
        'status' => TaskStatus::Completed,
        'due_date' => now('Asia/Jakarta')->toDateString(),
    ]);

    $this->actingAs($owner)
        ->get(route('reports.index'))
        ->assertOk()
        ->assertSeeLivewire(ReportsWorkspace::class);

    Livewire::actingAs($owner)
        ->test(ReportsWorkspace::class)
        ->assertSet('timeframe', 'week')
        ->assertSet('activeTab', 'overview')
        ->assertSee('Owner Analytics Project')
        ->assertDontSee('Secret Other Project')
        ->assertViewHas('totalTasks', 1)
        ->assertViewHas('completedTasks', 1)
        ->assertViewHas('taskCompletionRate', 100)
        ->call('setTimeframe', 'month')
        ->assertSet('timeframe', 'month')
        ->call('setTimeframe', 'quarter')
        ->assertSet('timeframe', 'quarter')
        ->call('setTimeframe', 'year')
        ->assertSet('timeframe', 'year')
        ->call('previousPeriod')
        ->assertSet('periodOffset', -1)
        ->call('nextPeriod')
        ->assertSet('periodOffset', 0)
        ->call('setTab', 'tasks')
        ->assertSet('activeTab', 'tasks')
        ->assertSee('Owner Report Task')
        ->assertDontSee('Other Secret Task')
        ->call('setTab', 'projects')
        ->assertSet('activeTab', 'projects')
        ->call('setTab', 'habits')
        ->assertSet('activeTab', 'habits')
        ->call('setTab', 'productivity')
        ->assertSet('activeTab', 'productivity')
        ->call('setTab', 'insights')
        ->assertSet('activeTab', 'insights');
});

it('renders settings and billing subscription tabs on profile page', function (): void {
    $freeUser = User::factory()->create(['plan' => UserPlan::Free, 'locale' => 'en']);
    $proUser = User::factory()->create(['plan' => UserPlan::Pro, 'locale' => 'en']);

    $this->actingAs($freeUser)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Settings &amp; Subscription', false)
        ->assertSee('Account &amp; Profile', false)
        ->assertSee('Billing &amp; Subscription', false);

    $this->actingAs($freeUser)
        ->get(route('profile.edit', ['tab' => 'billing']))
        ->assertOk()
        ->assertSee('Free Plan')
        ->assertSee('Rp29.000')
        ->assertSee('Rp249.000')
        ->assertSee('OurTask Pro Checkout')
        ->assertSee('QRIS');

    $this->actingAs($proUser)
        ->get(route('profile.edit', ['tab' => 'billing']))
        ->assertOk()
        ->assertSee('OurTask Pro')
        ->assertSee('You are currently enjoying all OurTask Pro features.');
});

it('renders split-view InboxWorkspace with filter tabs, search, inspector, draft subtasks, and move to project', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta', 'locale' => 'en']);
    $project = Project::factory()->for($user)->create(['name' => 'Launch Q2']);

    $unprocessedItem = InboxItem::factory()->for($user)->create([
        'title' => 'Triage client email',
        'priority' => TaskPriority::High,
        'created_at' => now('Asia/Jakarta'),
    ]);

    $processedItem = InboxItem::factory()->for($user)->create([
        'title' => 'Processed note',
        'status' => InboxItemStatus::Processed,
        'converted_at' => now('Asia/Jakarta'),
        'created_at' => now('Asia/Jakarta')->subDay(),
    ]);

    $this->actingAs($user)
        ->get(route('tasks.index', ['view' => 'inbox']))
        ->assertOk()
        ->assertSeeLivewire(InboxWorkspace::class)
        ->assertSee(__('ourtask.inbox.select_prompt_title'));

    $component = Livewire::actingAs($user)
        ->test(InboxWorkspace::class)
        ->assertSee('Triage client email')
        ->assertSee('Processed note')
        ->call('setInboxFilter', 'unprocessed')
        ->assertSee('Triage client email')
        ->assertDontSee('Processed note')
        ->call('setInboxFilter', 'processed')
        ->assertSee('Processed note')
        ->assertDontSee('Triage client email')
        ->call('setInboxFilter', 'all')
        ->set('search', 'Triage')
        ->assertSee('Triage client email')
        ->assertDontSee('Processed note')
        ->set('search', '')
        ->call('selectItem', $unprocessedItem->id)
        ->assertSet('selectedItemId', $unprocessedItem->id)
        ->assertSet('inspectorTitle', 'Triage client email')
        ->set('inspectorTitle', 'Triage urgent client email')
        ->set('inspectorDescription', 'Reply before noon')
        ->call('saveInspector')
        ->assertDispatched('notify', type: 'success');

    expect($unprocessedItem->refresh()->title)->toBe('Triage urgent client email');
    expect($unprocessedItem->description)->toBe('Reply before noon');

    $component
        ->set('newSubtaskTitle', 'Draft response')
        ->call('addDraftSubtask')
        ->assertDispatched('notify', type: 'success')
        ->assertSee('Draft response');

    $component
        ->set('targetProjectId', (string) $project->id)
        ->call('moveToProject')
        ->assertDispatched('notify', type: 'success');

    $unprocessedItem->refresh();
    expect($unprocessedItem->status)->toBe(InboxItemStatus::Processed)
        ->and($unprocessedItem->convertedTask)->not->toBeNull()
        ->and($unprocessedItem->convertedTask->project_id)->toBe($project->id);
});
