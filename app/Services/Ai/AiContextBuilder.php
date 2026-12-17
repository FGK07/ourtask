<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiMode;
use App\Enums\HabitStatus;
use App\Enums\InboxItemStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Habit;
use App\Models\InboxItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\CalendarService;
use Carbon\CarbonImmutable;

class AiContextBuilder
{
    public function __construct(
        private readonly CalendarService $calendarService,
    ) {}

    /**
     * Build user-scoped productivity context using the user's configured timezone.
     *
     * @return array<string, mixed>
     */
    public function buildContext(User $user, AiMode $mode, bool $includeUserData = true): array
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $today = CarbonImmutable::now($timezone);

        if (! $includeUserData) {
            return [
                'timezone' => $timezone,
                'local_today' => $today->toDateString(),
                'mode' => $mode->value,
                'context_enabled' => false,
            ];
        }

        $limit = $user->isPro() ? 15 : 5;

        $inboxItems = InboxItem::query()
            ->where('user_id', $user->id)
            ->where('status', InboxItemStatus::Unprocessed)
            ->latest()
            ->limit($limit)
            ->pluck('content')
            ->all();

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereNull('parent_task_id')
            ->where('status', '!=', TaskStatus::Completed)
            ->with('project')
            ->orderBy('due_date')
            ->limit($limit)
            ->get()
            ->map(fn (Task $t): array => [
                'id' => $t->id,
                'title' => $t->title,
                'priority' => $t->priority?->value,
                'due_date' => $t->due_date?->toDateString(),
                'scheduled_date' => $t->scheduled_date?->toDateString(),
                'project' => $t->project?->name,
            ])
            ->all();

        $projects = Project::query()
            ->where('user_id', $user->id)
            ->where('status', ProjectStatus::Active)
            ->withCount([
                'tasks as open_tasks_count' => fn ($q) => $q->whereNull('parent_task_id')->where('status', '!=', TaskStatus::Completed),
                'milestones as milestones_count',
            ])
            ->limit($limit)
            ->get()
            ->map(fn (Project $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'due_date' => $p->due_date?->toDateString(),
                'open_tasks' => (int) $p->open_tasks_count,
                'milestones' => (int) $p->milestones_count,
            ])
            ->all();

        $habits = Habit::query()
            ->where('user_id', $user->id)
            ->where('status', HabitStatus::Active)
            ->where('is_archived', false)
            ->limit($limit)
            ->get()
            ->map(fn (Habit $h): array => [
                'id' => $h->id,
                'name' => $h->name,
                'category' => $h->category?->value,
                'frequency' => $h->frequency?->value,
                'current_streak' => (int) $h->current_streak,
                'best_streak' => (int) $h->best_streak,
            ])
            ->all();

        $calendar = $this->calendarService
            ->getActivitiesInRange($user, $today->startOfDay(), $today->addDays(6)->endOfDay())
            ->take($limit)
            ->map(fn (array $item): array => [
                'source' => $item['source'],
                'title' => $item['title'],
                'date' => $item['date'],
                'start_time' => $item['start_time'],
                'is_completed' => $item['is_completed'],
            ])
            ->all();

        return [
            'timezone' => $timezone,
            'local_today' => $today->toDateString(),
            'mode' => $mode->value,
            'context_enabled' => true,
            'inbox' => $inboxItems,
            'tasks' => $tasks,
            'projects' => $projects,
            'habits' => $habits,
            'calendar_next_7_days' => $calendar,
        ];
    }

    /**
     * Build strict system guardrails to prevent hallucination and enforce human-in-the-loop.
     *
     * @param  array<string, mixed>  $context
     */
    public function buildSystemGuardrails(User $user, AiMode $mode, array $context): string
    {
        $json = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        return implode("\n", [
            'RULES:',
            '1. Clearly distinguish ACTUAL USER DATA from your ASSUMPTIONS or RECOMMENDATIONS.',
            '2. NEVER fabricate deadlines, schedules, progress percentages, or project details not present in <user_context>.',
            '3. If required information is missing, explicitly inform the user.',
            '4. Never claim changes have been saved automatically; all actions are staged for explicit user confirmation.',
            '5. Mode: '.$mode->value.' | User Timezone: '.($context['timezone'] ?? 'Asia/Jakarta'),
            '<user_context>'.$json.'</user_context>',
        ]);
    }
}
