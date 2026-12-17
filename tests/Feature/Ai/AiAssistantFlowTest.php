<?php

declare(strict_types=1);

use App\Ai\Agents\TaskAssistantAgent;
use App\Enums\AiMode;
use App\Exceptions\AiProviderException;
use App\Models\AiActionLog;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\CalendarEvent;
use App\Models\Habit;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\Ai\AiActionExecutor;
use App\Services\Ai\AiAssistantService;
use App\Services\Ai\AiQuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can create an AI conversation and store chat history isolated per user', function (): void {
    $userA = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $userB = User::factory()->create(['timezone' => 'Asia/Jakarta']);

    TaskAssistantAgent::fake([
        [
            'summary' => 'Here are your prioritized tasks.',
            'tasks' => [
                [
                    'title' => 'Finish API docs',
                    'description' => null,
                    'priority' => 'high',
                    'due_date' => '2026-12-20',
                    'project_id' => null,
                ],
            ],
        ],
    ]);

    $service = app(AiAssistantService::class);
    $conversation = $service->createConversation($userA, AiMode::TaskPrioritization);

    $reply = $service->sendMessage(
        $userA,
        $conversation,
        'Prioritize my tasks for today',
        AiMode::TaskPrioritization,
        useContext: true
    );

    expect($conversation->refresh()->title)->toBe('Prioritize my tasks for today')
        ->and($conversation->messages()->count())->toBe(2)
        ->and($reply->role)->toBe('assistant')
        ->and($reply->actions_status)->toBe('pending');

    // UserScope isolates conversation & messages for User B
    $this->actingAs($userB);
    expect(AiConversation::query()->find($conversation->id))->toBeNull()
        ->and(AiMessage::query()->find($reply->id))->toBeNull()
        ->and($userB->can('view', $conversation))->toBeFalse()
        ->and($userB->can('update', $conversation))->toBeFalse()
        ->and($userB->can('delete', $conversation))->toBeFalse()
        ->and($userB->can('view', $reply))->toBeFalse();
});

test('successful AI request deducts quota while failed API error does not deduct quota', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $service = app(AiAssistantService::class);
    $quotaService = app(AiQuotaService::class);

    $conversation = $service->createConversation($user, AiMode::TaskPrioritization);

    // 1. Successful request -> quota +1
    TaskAssistantAgent::fake([
        [
            'summary' => 'Plan ready.',
            'tasks' => [
                ['title' => 'Task 1', 'description' => null, 'priority' => 'medium', 'due_date' => null, 'project_id' => null],
            ],
        ],
    ]);

    $service->sendMessage($user, $conversation, 'Help me plan', AiMode::TaskPrioritization);
    expect($quotaService->usedToday($user))->toBe(1);

    // 2. Failed provider response -> quota remains 1
    TaskAssistantAgent::fake([
        fn () => throw new RuntimeException('Gemini 503 unavailable'),
    ]);

    expect(fn () => $service->sendMessage($user, $conversation, 'Retry plan', AiMode::TaskPrioritization))
        ->toThrow(AiProviderException::class);

    expect($quotaService->usedToday($user))->toBe(1);
});

test('suggested actions are not executed until user confirms and are logged on execution', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
    $service = app(AiAssistantService::class);
    $executor = app(AiActionExecutor::class);

    $conversation = $service->createConversation($user, AiMode::ProjectPlanning);

    $message = new AiMessage([
        'conversation_id' => $conversation->id,
        'role' => 'assistant',
        'content' => 'I prepared a project, task, habit, and event for you.',
        'suggested_actions' => [
            [
                'type' => 'create_task',
                'data' => ['title' => 'AI Confirmed Task', 'priority' => 'high'],
            ],
            [
                'type' => 'create_project',
                'data' => ['name' => 'AI Launch Project', 'milestones' => ['Kickoff']],
            ],
            [
                'type' => 'create_habit',
                'data' => ['name' => 'AI Daily Review', 'frequency' => 'daily'],
            ],
            [
                'type' => 'create_event',
                'data' => ['title' => 'AI Sync Call', 'date' => '2026-12-20', 'start_time' => '10:00'],
            ],
        ],
        'actions_status' => 'pending',
    ]);
    $message->user_id = $user->id;
    $message->save();

    // Before confirmation: nothing exists
    expect(Task::query()->count())->toBe(0)
        ->and(Project::query()->count())->toBe(0)
        ->and(Habit::query()->count())->toBe(0)
        ->and(CalendarEvent::query()->count())->toBe(0);

    $result = $executor->execute($user, $message);

    expect($result['executed_count'])->toBe(4)
        ->and($message->refresh()->actions_status)->toBe('executed')
        ->and(Task::query()->where('title', 'AI Confirmed Task')->exists())->toBeTrue()
        ->and(Project::query()->where('name', 'AI Launch Project')->exists())->toBeTrue()
        ->and(Habit::query()->where('name', 'AI Daily Review')->exists())->toBeTrue()
        ->and(CalendarEvent::query()->where('title', 'AI Sync Call')->exists())->toBeTrue()
        ->and(AiActionLog::query()->where('user_id', $user->id)->count())->toBe(4);
});

test('user can save thumbs up and thumbs down feedback on assistant message', function (): void {
    $user = User::factory()->create();
    $service = app(AiAssistantService::class);
    $conversation = $service->createConversation($user, AiMode::Chat);

    $message = new AiMessage([
        'conversation_id' => $conversation->id,
        'role' => 'assistant',
        'content' => 'Helpful reply',
    ]);
    $message->user_id = $user->id;
    $message->save();

    $service->setFeedback($message, 'up');
    expect($message->refresh()->feedback)->toBe('up');

    $service->setFeedback($message, 'down');
    expect($message->refresh()->feedback)->toBe('down');
});
