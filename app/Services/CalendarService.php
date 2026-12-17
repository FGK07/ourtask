<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CalendarEventCategory;
use App\Enums\HabitLogStatus;
use App\Enums\HabitStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProjectStatus;
use App\Models\CalendarEvent;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CalendarService
{
    public function __construct(
        private readonly HabitStreakService $streakService,
    ) {}

    /**
     * Resolve user's local timezone string.
     */
    public function userTimezone(User $user): string
    {
        return $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
    }

    /**
     * Aggregate all 5 activity sources in real-time for a date range without duplication.
     *
     * @param  array{sources?: array<int, string>, search?: string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getActivitiesInRange(
        User $user,
        CarbonImmutable $start,
        CarbonImmutable $end,
        array $filters = [],
    ): Collection {
        $timezone = $this->userTimezone($user);
        $rangeStart = $start->startOfDay();
        $rangeEnd = $end->endOfDay();

        $enabledSources = $filters['sources'] ?? ['task', 'project_deadline', 'milestone', 'habit', 'event'];
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));

        $items = collect();

        if (in_array('task', $enabledSources, true)) {
            $items = $items->merge($this->collectTasks($user, $rangeStart, $rangeEnd, $timezone));
        }

        if (in_array('project_deadline', $enabledSources, true)) {
            $items = $items->merge($this->collectProjectDeadlines($user, $rangeStart, $rangeEnd));
        }

        if (in_array('milestone', $enabledSources, true)) {
            $items = $items->merge($this->collectMilestones($user, $rangeStart, $rangeEnd));
        }

        if (in_array('habit', $enabledSources, true)) {
            $items = $items->merge($this->collectHabits($user, $rangeStart, $rangeEnd));
        }

        if (in_array('event', $enabledSources, true)) {
            $items = $items->merge($this->collectEvents($user, $rangeStart, $rangeEnd, $timezone));
        }

        if ($search !== '') {
            $items = $items->filter(function (array $item) use ($search): bool {
                return str_contains(mb_strtolower((string) $item['title']), $search)
                    || str_contains(mb_strtolower((string) ($item['description'] ?? '')), $search)
                    || str_contains(mb_strtolower((string) ($item['location'] ?? '')), $search)
                    || str_contains(mb_strtolower((string) ($item['project_name'] ?? '')), $search);
            });
        }

        return $items->sortBy([
            ['date', 'asc'],
            ['is_all_day', 'desc'],
            ['start_time', 'asc'],
            ['title', 'asc'],
        ])->values();
    }

    /**
     * Collect tasks scheduled or due in the date range.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function collectTasks(User $user, CarbonImmutable $start, CarbonImmutable $end, string $timezone): Collection
    {
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereNull('parent_task_id')
            ->where(function ($q): void {
                $q->whereNull('project_id')
                    ->orWhereHas('project', fn ($pq) => $pq->where('status', '!=', ProjectStatus::Archived));
            })
            ->where(function ($q) use ($startStr, $endStr, $start, $end): void {
                $q->whereBetween('scheduled_start_at', [$start->utc(), $end->utc()])
                    ->orWhere(function ($sq) use ($startStr, $endStr): void {
                        $sq->whereDate('scheduled_date', '>=', $startStr)
                            ->whereDate('scheduled_date', '<=', $endStr);
                    })
                    ->orWhere(function ($dq) use ($startStr, $endStr): void {
                        $dq->whereDate('due_date', '>=', $startStr)
                            ->whereDate('due_date', '<=', $endStr);
                    });
            })
            ->with('project')
            ->get();

        return $tasks->map(function (Task $task) use ($timezone): array {
            $isDeadline = false;
            $startTime = null;
            $endTime = null;

            if ($task->scheduled_start_at !== null) {
                $localStart = CarbonImmutable::instance($task->scheduled_start_at)->setTimezone($timezone);
                $dateStr = $localStart->toDateString();
                $startTime = $localStart->format('H:i');
                $endTime = $task->scheduled_end_at
                    ? CarbonImmutable::instance($task->scheduled_end_at)->setTimezone($timezone)->format('H:i')
                    : null;
            } elseif ($task->scheduled_date !== null) {
                $dateStr = $task->scheduled_date->toDateString();
            } else {
                $dateStr = $task->due_date->toDateString();
                $isDeadline = true;
            }

            return [
                'uid' => "task:{$task->id}:{$dateStr}",
                'source' => 'task',
                'source_id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'date' => $dateStr,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'is_all_day' => $startTime === null,
                'is_deadline' => $isDeadline || ($task->due_date !== null && $task->due_date->toDateString() === $dateStr),
                'is_completed' => $task->isCompleted(),
                'color' => $task->project?->color ?: '#7655D9',
                'category_label' => __('ourtask.calendar.source_task'),
                'location' => null,
                'priority' => $task->priority?->value,
                'project_name' => $task->project?->name,
                'recurrence_rule' => null,
                'reminder_minutes_before' => null,
                'url' => route('tasks.show', $task),
            ];
        });
    }

    /**
     * Collect project deadlines in the date range.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function collectProjectDeadlines(User $user, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $projects = Project::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', ProjectStatus::Archived)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $start->toDateString())
            ->whereDate('due_date', '<=', $end->toDateString())
            ->get();

        return $projects->map(fn (Project $project): array => [
            'uid' => "project_deadline:{$project->id}:{$project->due_date->toDateString()}",
            'source' => 'project_deadline',
            'source_id' => $project->id,
            'title' => $project->name,
            'description' => $project->objective ?? $project->description,
            'date' => $project->due_date->toDateString(),
            'start_time' => null,
            'end_time' => null,
            'is_all_day' => true,
            'is_deadline' => true,
            'is_completed' => $project->isCompleted(),
            'color' => $project->color ?: '#7655D9',
            'category_label' => __('ourtask.calendar.source_project_deadline'),
            'location' => null,
            'priority' => $project->priority?->value,
            'project_name' => $project->name,
            'recurrence_rule' => null,
            'reminder_minutes_before' => null,
            'url' => route('projects.show', $project),
        ]);
    }

    /**
     * Collect project milestones due in the date range.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function collectMilestones(User $user, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $milestones = ProjectMilestone::query()
            ->where('user_id', $user->id)
            ->whereHas('project', fn ($q) => $q->where('status', '!=', ProjectStatus::Archived))
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $start->toDateString())
            ->whereDate('due_date', '<=', $end->toDateString())
            ->with('project')
            ->get();

        return $milestones->map(fn (ProjectMilestone $m): array => [
            'uid' => "milestone:{$m->id}:{$m->due_date->toDateString()}",
            'source' => 'milestone',
            'source_id' => $m->id,
            'title' => $m->title,
            'description' => $m->description,
            'date' => $m->due_date->toDateString(),
            'start_time' => null,
            'end_time' => null,
            'is_all_day' => true,
            'is_deadline' => true,
            'is_completed' => $m->status === MilestoneStatus::Completed,
            'color' => '#25B987',
            'category_label' => __('ourtask.calendar.source_milestone'),
            'location' => null,
            'priority' => null,
            'project_name' => $m->project?->name,
            'recurrence_rule' => null,
            'reminder_minutes_before' => null,
            'url' => $m->project ? route('projects.show', $m->project) : null,
        ]);
    }

    /**
     * Collect scheduled habit occurrences across each day in the range.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function collectHabits(User $user, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        $habits = Habit::query()
            ->where('user_id', $user->id)
            ->where('status', HabitStatus::Active)
            ->where('is_archived', false)
            ->with(['schedules', 'logs'])
            ->get();

        $items = collect();

        foreach ($habits as $habit) {
            $habitStartStr = $habit->start_date?->toDateString();
            $logsByDate = $habit->logs->keyBy(fn (HabitLog $l): string => $l->scheduled_local_date->toDateString());

            for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addDay()) {
                $dateStr = $cursor->toDateString();
                if ($habitStartStr !== null && $dateStr < $habitStartStr) {
                    continue;
                }

                if (! $this->streakService->isScheduledOnDate($habit, $cursor)) {
                    continue;
                }

                $log = $logsByDate->get($dateStr);
                $isCompleted = $log !== null && $log->status === HabitLogStatus::Completed;

                $items->push([
                    'uid' => "habit:{$habit->id}:{$dateStr}",
                    'source' => 'habit',
                    'source_id' => $habit->id,
                    'title' => $habit->name,
                    'description' => $habit->description,
                    'date' => $dateStr,
                    'start_time' => $habit->reminder_enabled && $habit->reminder_time
                        ? substr((string) $habit->reminder_time, 0, 5)
                        : null,
                    'end_time' => null,
                    'is_all_day' => ! ($habit->reminder_enabled && $habit->reminder_time),
                    'is_deadline' => false,
                    'is_completed' => $isCompleted,
                    'color' => $habit->color ?: '#25B987',
                    'category_label' => __('ourtask.calendar.source_habit'),
                    'location' => null,
                    'priority' => null,
                    'project_name' => null,
                    'recurrence_rule' => null,
                    'reminder_minutes_before' => null,
                    'url' => route('habits.show', $habit),
                ]);
            }
        }

        return $items;
    }

    /**
     * Collect calendar events (including virtual expansion of recurring events).
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function collectEvents(User $user, CarbonImmutable $start, CarbonImmutable $end, string $timezone): Collection
    {
        $events = CalendarEvent::query()
            ->where('user_id', $user->id)
            ->where(function ($q) use ($start, $end): void {
                $q->whereBetween('start_at', [$start->utc(), $end->utc()])
                    ->orWhere(function ($rq) use ($end): void {
                        $rq->whereNotNull('recurrence_rule')
                            ->where('start_at', '<=', $end->utc());
                    });
            })
            ->get();

        $items = collect();

        foreach ($events as $event) {
            $localStart = CarbonImmutable::instance($event->start_at)->setTimezone($timezone);
            $localEnd = $event->end_at ? CarbonImmutable::instance($event->end_at)->setTimezone($timezone) : null;
            $startTime = $event->is_all_day ? null : $localStart->format('H:i');
            $endTime = ($event->is_all_day || $localEnd === null) ? null : $localEnd->format('H:i');

            $buildItem = fn (string $dateStr): array => [
                'uid' => "event:{$event->id}:{$dateStr}",
                'source' => 'event',
                'source_id' => $event->id,
                'title' => $event->title,
                'description' => $event->description,
                'date' => $dateStr,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'is_all_day' => (bool) $event->is_all_day,
                'is_deadline' => false,
                'is_completed' => (bool) $event->is_completed,
                'color' => $event->color ?: '#7655D9',
                'category_label' => $event->category?->label() ?? __('ourtask.calendar.source_event'),
                'location' => $event->location,
                'priority' => null,
                'project_name' => null,
                'recurrence_rule' => $event->recurrence_rule,
                'reminder_minutes_before' => $event->reminder_minutes_before,
                'url' => null,
            ];

            if (! $event->recurrence_rule) {
                $d = $localStart->toDateString();
                if ($d >= $start->toDateString() && $d <= $end->toDateString()) {
                    $items->push($buildItem($d));
                }

                continue;
            }

            // Virtual expansion for recurring events
            $recEnd = $event->recurrence_end_date
                ? CarbonImmutable::instance($event->recurrence_end_date)->endOfDay()
                : $end;
            $effectiveEnd = $recEnd->lt($end) ? $recEnd : $end;
            $cursorStart = $localStart->startOfDay()->gt($start) ? $localStart->startOfDay() : $start;

            for ($cursor = $cursorStart; $cursor->lte($effectiveEnd); $cursor = $cursor->addDay()) {
                $matches = match ($event->recurrence_rule) {
                    'daily' => true,
                    'weekdays' => $cursor->dayOfWeekIso >= 1 && $cursor->dayOfWeekIso <= 5,
                    'weekly' => $cursor->dayOfWeekIso === $localStart->dayOfWeekIso,
                    'monthly' => $cursor->day === $localStart->day,
                    default => false,
                };

                if ($matches) {
                    $items->push($buildItem($cursor->toDateString()));
                }
            }
        }

        return $items;
    }

    /**
     * Create a new calendar event.
     *
     * @param  array<string, mixed>  $data
     */
    public function createEvent(User $user, array $data): CalendarEvent
    {
        return DB::transaction(function () use ($user, $data): CalendarEvent {
            $timezone = $this->userTimezone($user);
            $date = (string) $data['date'];
            $isAllDay = (bool) ($data['is_all_day'] ?? false);

            $startAt = $isAllDay
                ? CarbonImmutable::parse($date, $timezone)->startOfDay()
                : CarbonImmutable::parse($date.' '.($data['start_time'] ?? '09:00'), $timezone);

            $endAt = null;
            if (! $isAllDay && ! empty($data['end_time'])) {
                $endAt = CarbonImmutable::parse($date.' '.$data['end_time'], $timezone);
                if ($endAt->lte($startAt)) {
                    $endAt = $startAt->addHour();
                }
            }

            $category = isset($data['category'])
                ? ($data['category'] instanceof CalendarEventCategory ? $data['category'] : CalendarEventCategory::from((string) $data['category']))
                : CalendarEventCategory::Event;

            return $user->calendarEvents()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category' => $category,
                'start_at' => $startAt->utc(),
                'end_at' => $endAt?->utc(),
                'is_all_day' => $isAllDay,
                'location' => $data['location'] ?? null,
                'color' => $data['color'] ?? '#7655D9',
                'recurrence_rule' => ($data['recurrence_rule'] ?? '') !== '' ? $data['recurrence_rule'] : null,
                'recurrence_end_date' => ($data['recurrence_end_date'] ?? '') !== '' ? $data['recurrence_end_date'] : null,
                'reminder_minutes_before' => $data['reminder_minutes_before'] ?? null,
                'is_completed' => false,
                'completed_at' => null,
            ]);
        });
    }

    /**
     * Update an existing calendar event.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEvent(CalendarEvent $event, array $data): CalendarEvent
    {
        return DB::transaction(function () use ($event, $data): CalendarEvent {
            $owner = $event->user ?? User::query()->findOrFail($event->user_id);
            $timezone = $this->userTimezone($owner);
            $date = (string) ($data['date'] ?? CarbonImmutable::instance($event->start_at)->setTimezone($timezone)->toDateString());
            $isAllDay = array_key_exists('is_all_day', $data) ? (bool) $data['is_all_day'] : (bool) $event->is_all_day;

            $startAt = $isAllDay
                ? CarbonImmutable::parse($date, $timezone)->startOfDay()
                : CarbonImmutable::parse($date.' '.($data['start_time'] ?? CarbonImmutable::instance($event->start_at)->setTimezone($timezone)->format('H:i')), $timezone);

            $endAt = null;
            if (! $isAllDay && ! empty($data['end_time'])) {
                $endAt = CarbonImmutable::parse($date.' '.$data['end_time'], $timezone);
                if ($endAt->lte($startAt)) {
                    $endAt = $startAt->addHour();
                }
            }

            $category = array_key_exists('category', $data) && $data['category'] !== null
                ? ($data['category'] instanceof CalendarEventCategory ? $data['category'] : CalendarEventCategory::from((string) $data['category']))
                : $event->category;

            $event->fill([
                'title' => $data['title'] ?? $event->title,
                'description' => array_key_exists('description', $data) ? $data['description'] : $event->description,
                'category' => $category,
                'start_at' => $startAt->utc(),
                'end_at' => $endAt?->utc(),
                'is_all_day' => $isAllDay,
                'location' => array_key_exists('location', $data) ? $data['location'] : $event->location,
                'color' => $data['color'] ?? $event->color,
                'recurrence_rule' => array_key_exists('recurrence_rule', $data)
                    ? (($data['recurrence_rule'] ?? '') !== '' ? $data['recurrence_rule'] : null)
                    : $event->recurrence_rule,
                'recurrence_end_date' => array_key_exists('recurrence_end_date', $data)
                    ? (($data['recurrence_end_date'] ?? '') !== '' ? $data['recurrence_end_date'] : null)
                    : $event->recurrence_end_date,
                'reminder_minutes_before' => array_key_exists('reminder_minutes_before', $data)
                    ? $data['reminder_minutes_before']
                    : $event->reminder_minutes_before,
            ]);
            $event->save();

            return $event->refresh();
        });
    }

    /**
     * Toggle completion state of a calendar event.
     */
    public function toggleEventComplete(CalendarEvent $event): CalendarEvent
    {
        $event->is_completed = ! $event->is_completed;
        $event->completed_at = $event->is_completed ? now() : null;
        $event->save();

        return $event->refresh();
    }

    /**
     * Delete a calendar event.
     */
    public function deleteEvent(CalendarEvent $event): void
    {
        DB::transaction(function () use ($event): void {
            $event->delete();
        });
    }

    /**
     * Reschedule a calendar item directly on its source model (single source of truth, no duplication).
     */
    public function rescheduleItem(
        User $user,
        string $source,
        int $sourceId,
        string $targetDate,
        ?string $targetTime = null,
    ): void {
        $timezone = $this->userTimezone($user);

        DB::transaction(function () use ($source, $sourceId, $targetDate, $targetTime, $timezone): void {
            if ($source === 'event') {
                $event = CalendarEvent::query()->findOrFail($sourceId);
                $oldStart = CarbonImmutable::instance($event->start_at)->setTimezone($timezone);
                $durationMinutes = $event->end_at
                    ? max(30, (int) $event->start_at->diffInMinutes($event->end_at))
                    : 60;

                if ($event->is_all_day && $targetTime === null) {
                    $newStart = CarbonImmutable::parse($targetDate, $timezone)->startOfDay();
                    $event->start_at = $newStart->utc();
                    $event->end_at = null;
                } else {
                    $timeStr = $targetTime ?? $oldStart->format('H:i');
                    $newStart = CarbonImmutable::parse($targetDate.' '.$timeStr, $timezone);
                    $event->is_all_day = false;
                    $event->start_at = $newStart->utc();
                    $event->end_at = $newStart->addMinutes($durationMinutes)->utc();
                }

                $event->save();

                return;
            }

            if ($source === 'task') {
                $task = Task::query()->findOrFail($sourceId);
                $task->scheduled_date = $targetDate;

                if ($targetTime !== null) {
                    $newStart = CarbonImmutable::parse($targetDate.' '.$targetTime, $timezone);
                    $duration = ($task->scheduled_start_at && $task->scheduled_end_at)
                        ? max(30, (int) $task->scheduled_start_at->diffInMinutes($task->scheduled_end_at))
                        : 60;
                    $task->scheduled_start_at = $newStart->utc();
                    $task->scheduled_end_at = $newStart->addMinutes($duration)->utc();
                } elseif ($task->scheduled_start_at !== null) {
                    $oldTime = CarbonImmutable::instance($task->scheduled_start_at)->setTimezone($timezone)->format('H:i');
                    $newStart = CarbonImmutable::parse($targetDate.' '.$oldTime, $timezone);
                    $duration = $task->scheduled_end_at
                        ? max(30, (int) $task->scheduled_start_at->diffInMinutes($task->scheduled_end_at))
                        : 60;
                    $task->scheduled_start_at = $newStart->utc();
                    $task->scheduled_end_at = $newStart->addMinutes($duration)->utc();
                } elseif ($task->due_date !== null) {
                    $task->due_date = $targetDate;
                }

                $task->save();

                return;
            }

            if ($source === 'project_deadline') {
                $project = Project::query()->findOrFail($sourceId);
                $project->due_date = $targetDate;
                $project->save();

                return;
            }

            if ($source === 'milestone') {
                $milestone = ProjectMilestone::query()->findOrFail($sourceId);
                $milestone->due_date = $targetDate;
                $milestone->save();
            }
        });
    }

    /**
     * Schedule an existing unscheduled task onto a specific date and optional time window.
     */
    public function scheduleTask(
        Task $task,
        User $user,
        string $date,
        ?string $startTime = null,
        ?string $endTime = null,
    ): Task {
        return DB::transaction(function () use ($task, $user, $date, $startTime, $endTime): Task {
            $timezone = $this->userTimezone($user);
            $task->scheduled_date = $date;

            if ($startTime !== null && $startTime !== '') {
                $startAt = CarbonImmutable::parse($date.' '.$startTime, $timezone);
                $endAt = ($endTime !== null && $endTime !== '')
                    ? CarbonImmutable::parse($date.' '.$endTime, $timezone)
                    : $startAt->addHour();
                if ($endAt->lte($startAt)) {
                    $endAt = $startAt->addHour();
                }
                $task->scheduled_start_at = $startAt->utc();
                $task->scheduled_end_at = $endAt->utc();
            }

            $task->save();

            return $task->refresh();
        });
    }
}
