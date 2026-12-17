<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\HabitFrequency;
use App\Enums\TaskPriority;
use App\Models\AiActionLog;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\CalendarService;
use App\Services\HabitService;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Support\Facades\DB;

class AiActionExecutor
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly ProjectService $projectService,
        private readonly HabitService $habitService,
        private readonly CalendarService $calendarService,
    ) {}

    /**
     * Execute all suggested actions on an AI message inside a database transaction.
     *
     * @return array{executed_count: int, logs: array<int, AiActionLog>}
     */
    public function execute(User $user, AiMessage $message): array
    {
        $actions = $message->suggested_actions ?? [];

        return DB::transaction(function () use ($user, $message, $actions): array {
            $logs = [];

            foreach ($actions as $action) {
                $type = (string) ($action['type'] ?? 'create_task');
                $data = is_array($action['data'] ?? null) ? $action['data'] : $action;

                if ($type === 'create_task') {
                    $task = $this->taskService->create($user, [
                        'title' => (string) ($data['title'] ?? 'Untitled Task'),
                        'description' => $data['description'] ?? null,
                        'priority' => $data['priority'] ?? TaskPriority::Medium->value,
                        'due_date' => $data['due_date'] ?? null,
                        'scheduled_date' => $data['scheduled_date'] ?? null,
                        'project_id' => $data['project_id'] ?? null,
                    ]);

                    $logs[] = $this->recordLog($user, $message, 'create_task', 'task', $task->id, $task->title, $data);
                } elseif ($type === 'create_project') {
                    $project = $this->projectService->createProject($user, [
                        'name' => (string) ($data['name'] ?? $data['title'] ?? 'New Project'),
                        'description' => $data['description'] ?? null,
                        'objective' => $data['objective'] ?? null,
                        'due_date' => $data['due_date'] ?? null,
                    ]);

                    if (! empty($data['milestones']) && is_array($data['milestones'])) {
                        foreach ($data['milestones'] as $mTitle) {
                            $this->projectService->createMilestone($project, [
                                'title' => is_array($mTitle) ? (string) ($mTitle['title'] ?? 'Milestone') : (string) $mTitle,
                            ]);
                        }
                    }

                    $logs[] = $this->recordLog($user, $message, 'create_project', 'project', $project->id, $project->name, $data);
                } elseif ($type === 'create_habit') {
                    $habit = $this->habitService->create($user, [
                        'name' => (string) ($data['name'] ?? $data['title'] ?? 'New Habit'),
                        'description' => $data['description'] ?? null,
                        'frequency' => $data['frequency'] ?? HabitFrequency::Daily->value,
                        'schedule_days' => $data['schedule_days'] ?? [],
                    ]);

                    $logs[] = $this->recordLog($user, $message, 'create_habit', 'habit', $habit->id, $habit->name, $data);
                } elseif ($type === 'create_event') {
                    $event = $this->calendarService->createEvent($user, [
                        'title' => (string) ($data['title'] ?? 'New Event'),
                        'date' => (string) ($data['date'] ?? now($this->calendarService->userTimezone($user))->toDateString()),
                        'start_time' => $data['start_time'] ?? '09:00',
                        'end_time' => $data['end_time'] ?? null,
                    ]);

                    $logs[] = $this->recordLog($user, $message, 'create_event', 'calendar_event', $event->id, $event->title, $data);
                }
            }

            $message->actions_status = 'executed';
            $message->save();

            return [
                'executed_count' => count($logs),
                'logs' => $logs,
            ];
        });
    }

    /**
     * Dismiss suggested actions without executing them.
     */
    public function dismiss(AiMessage $message): void
    {
        $message->actions_status = 'dismissed';
        $message->save();
    }

    /**
     * Persist an audit log entry for an executed AI action.
     *
     * @param  array<string, mixed>  $payload
     */
    private function recordLog(
        User $user,
        AiMessage $message,
        string $actionType,
        string $targetType,
        int $targetId,
        string $summary,
        array $payload,
    ): AiActionLog {
        $log = new AiActionLog([
            'conversation_id' => $message->conversation_id,
            'message_id' => $message->id,
            'action_type' => $actionType,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'summary' => $summary,
            'payload' => $payload,
        ]);
        $log->user_id = $user->id;
        $log->save();

        return $log;
    }
}
