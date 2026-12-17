<?php

declare(strict_types=1);

namespace App\Livewire\Calendar;

use App\Enums\CalendarEventCategory;
use App\Enums\HabitLogStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\CalendarEvent;
use App\Models\Habit;
use App\Models\Project;
use App\Models\Task;
use App\Services\CalendarInsightsService;
use App\Services\CalendarService;
use App\Services\HabitStreakService;
use App\Services\TaskService;
use App\Services\TaskViewService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class CalendarWorkspace extends Component
{
    public string $viewMode = 'day';

    public string $category = 'all';

    /** @var array<int, string> */
    public array $enabledSources = ['task', 'project_deadline', 'milestone', 'habit', 'event'];

    public string $search = '';

    public string $selectedDate = '';

    public bool $showDayModal = false;

    public int $miniMonthYear = 2026;

    public int $miniMonth = 12;

    // Quick Add / Edit Modal
    public bool $showAddModal = false;

    public string $modalTab = 'event';

    public ?int $editingEventId = null;

    // Event Form Fields
    public string $eventTitle = '';

    public string $eventDescription = '';

    public string $eventCategory = 'event';

    public string $eventDate = '';

    public string $eventStartTime = '09:00';

    public string $eventEndTime = '10:00';

    public bool $eventIsAllDay = false;

    public string $eventLocation = '';

    public string $eventColor = '#7655D9';

    public string $eventRecurrenceRule = '';

    public string $eventRecurrenceEndDate = '';

    public string $eventReminderMinutes = '15';

    // Schedule Existing Task Form Fields
    public string $scheduleTaskId = '';

    public string $scheduleDate = '';

    public string $scheduleStartTime = '09:00';

    public string $scheduleEndTime = '10:00';

    // Legacy Quick Create Task Fields (backwards compatible)
    public string $newTitle = '';

    public string $newDueDate = '';

    public string $newPriority = 'none';

    public string $newProjectId = '';

    // Detail & Upgrade Modals
    public bool $showDetailModal = false;

    /** @var array<string, mixed>|null */
    public ?array $detailItem = null;

    public bool $showUpgradeModal = false;

    public function mount(TaskViewService $taskViewService): void
    {
        $user = Auth::user();
        $today = $taskViewService->userLocalToday($user);
        $parsed = CarbonImmutable::parse($today);

        $requestedView = request()->query('view');
        $preferredView = $user?->default_calendar_view;
        $allowedViews = ['day', 'week', 'month', 'agenda'];

        if (is_string($requestedView) && in_array($requestedView, $allowedViews, true)) {
            $this->viewMode = $requestedView;
        } elseif (is_string($preferredView) && in_array($preferredView, $allowedViews, true)) {
            $this->viewMode = $preferredView;
        } else {
            $this->viewMode = 'day';
        }

        $this->selectedDate = $today;
        $this->newDueDate = $today;
        $this->eventDate = $today;
        $this->scheduleDate = $today;
        $this->miniMonthYear = $parsed->year;
        $this->miniMonth = $parsed->month;
    }

    #[On('task-created')]
    public function refreshCalendar(): void
    {
        // Re-render triggered automatically
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['day', 'week', 'month', 'agenda'], true) ? $mode : 'day';
    }

    public function setCategory(string $category): void
    {
        $this->category = in_array($category, ['all', 'tasks', 'projects', 'habits', 'events'], true) ? $category : 'all';

        $this->enabledSources = match ($this->category) {
            'tasks' => ['task'],
            'projects' => ['project_deadline', 'milestone'],
            'habits' => ['habit'],
            'events' => ['event'],
            default => ['task', 'project_deadline', 'milestone', 'habit', 'event'],
        };
    }

    public function toggleSource(string $source): void
    {
        $valid = ['task', 'project_deadline', 'milestone', 'habit', 'event'];
        if (! in_array($source, $valid, true)) {
            return;
        }

        if (in_array($source, $this->enabledSources, true)) {
            $this->enabledSources = array_values(array_diff($this->enabledSources, [$source]));
        } else {
            $this->enabledSources[] = $source;
        }

        $this->category = count($this->enabledSources) === 5 ? 'all' : 'custom';
    }

    public function goToday(TaskViewService $taskViewService): void
    {
        $today = $taskViewService->userLocalToday(Auth::user());
        $parsed = CarbonImmutable::parse($today);

        $this->selectedDate = $today;
        $this->miniMonthYear = $parsed->year;
        $this->miniMonth = $parsed->month;
    }

    public function selectDate(string $date): void
    {
        $parsed = CarbonImmutable::parse($date);
        $this->selectedDate = $parsed->toDateString();
        $this->miniMonthYear = $parsed->year;
        $this->miniMonth = $parsed->month;
    }

    public function openDayModal(string $date): void
    {
        $this->selectDate($date);
        $this->showDayModal = true;
    }

    public function previousPeriod(): void
    {
        $current = CarbonImmutable::parse($this->selectedDate);
        $next = match ($this->viewMode) {
            'day', 'agenda' => $current->subDay(),
            'month' => $current->subMonth(),
            default => $current->subWeek(),
        };

        $this->selectedDate = $next->toDateString();
        $this->miniMonthYear = $next->year;
        $this->miniMonth = $next->month;
    }

    public function nextPeriod(): void
    {
        $current = CarbonImmutable::parse($this->selectedDate);
        $next = match ($this->viewMode) {
            'day', 'agenda' => $current->addDay(),
            'month' => $current->addMonth(),
            default => $current->addWeek(),
        };

        $this->selectedDate = $next->toDateString();
        $this->miniMonthYear = $next->year;
        $this->miniMonth = $next->month;
    }

    public function previousMiniMonth(): void
    {
        $date = CarbonImmutable::create($this->miniMonthYear, $this->miniMonth, 1)->subMonth();
        $this->miniMonthYear = $date->year;
        $this->miniMonth = $date->month;
    }

    public function nextMiniMonth(): void
    {
        $date = CarbonImmutable::create($this->miniMonthYear, $this->miniMonth, 1)->addMonth();
        $this->miniMonthYear = $date->year;
        $this->miniMonth = $date->month;
    }

    public function openAddModal(?string $date = null, ?string $time = null): void
    {
        $this->resetValidation();
        $targetDate = $date ?: $this->selectedDate;
        $this->editingEventId = null;
        $this->modalTab = 'event';
        $this->eventTitle = '';
        $this->eventDescription = '';
        $this->eventCategory = CalendarEventCategory::Event->value;
        $this->eventDate = $targetDate;
        $this->eventStartTime = $time ?: '09:00';
        $this->eventEndTime = $time
            ? CarbonImmutable::parse('2026-01-01 '.$time)->addHour()->format('H:i')
            : '10:00';
        $this->eventIsAllDay = false;
        $this->eventLocation = '';
        $this->eventColor = '#7655D9';
        $this->eventRecurrenceRule = '';
        $this->eventRecurrenceEndDate = '';
        $this->eventReminderMinutes = '15';

        $this->scheduleTaskId = '';
        $this->scheduleDate = $targetDate;
        $this->scheduleStartTime = $this->eventStartTime;
        $this->scheduleEndTime = $this->eventEndTime;

        $this->newDueDate = $targetDate;
        $this->showAddModal = true;
    }

    public function openEditEventModal(int $eventId, CalendarService $calendarService): void
    {
        try {
            $event = CalendarEvent::query()->findOrFail($eventId);
            Gate::authorize('update', $event);

            $timezone = $calendarService->userTimezone(Auth::user());
            $localStart = CarbonImmutable::instance($event->start_at)->setTimezone($timezone);
            $localEnd = $event->end_at ? CarbonImmutable::instance($event->end_at)->setTimezone($timezone) : null;

            $this->resetValidation();
            $this->showDetailModal = false;
            $this->editingEventId = $event->id;
            $this->modalTab = 'event';
            $this->eventTitle = $event->title;
            $this->eventDescription = (string) ($event->description ?? '');
            $this->eventCategory = $event->category?->value ?? CalendarEventCategory::Event->value;
            $this->eventDate = $localStart->toDateString();
            $this->eventStartTime = $localStart->format('H:i');
            $this->eventEndTime = $localEnd ? $localEnd->format('H:i') : $localStart->addHour()->format('H:i');
            $this->eventIsAllDay = (bool) $event->is_all_day;
            $this->eventLocation = (string) ($event->location ?? '');
            $this->eventColor = $event->color ?: '#7655D9';
            $this->eventRecurrenceRule = (string) ($event->recurrence_rule ?? '');
            $this->eventRecurrenceEndDate = $event->recurrence_end_date?->format('Y-m-d') ?? '';
            $this->eventReminderMinutes = $event->reminder_minutes_before !== null ? (string) $event->reminder_minutes_before : '';
            $this->showAddModal = true;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function saveEvent(CalendarService $calendarService): void
    {
        $user = Auth::user();

        try {
            $validated = $this->validate([
                'eventTitle' => ['required', 'string', 'max:180'],
                'eventDescription' => ['nullable', 'string', 'max:2000'],
                'eventCategory' => ['required', Rule::enum(CalendarEventCategory::class)],
                'eventDate' => ['required', 'date_format:Y-m-d'],
                'eventStartTime' => ['nullable', 'date_format:H:i'],
                'eventEndTime' => ['nullable', 'date_format:H:i'],
                'eventIsAllDay' => ['boolean'],
                'eventLocation' => ['nullable', 'string', 'max:255'],
                'eventColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'eventRecurrenceRule' => ['nullable', Rule::in(['', 'daily', 'weekdays', 'weekly', 'monthly'])],
                'eventRecurrenceEndDate' => ['nullable', 'date_format:Y-m-d'],
                'eventReminderMinutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
            ], [
                'eventTitle.required' => __('ourtask.validation.event_title_required'),
            ]);

            $payload = [
                'title' => $validated['eventTitle'],
                'description' => $validated['eventDescription'] !== '' ? $validated['eventDescription'] : null,
                'category' => $validated['eventCategory'],
                'date' => $validated['eventDate'],
                'start_time' => $validated['eventStartTime'] ?: '09:00',
                'end_time' => $validated['eventEndTime'] ?: null,
                'is_all_day' => (bool) $validated['eventIsAllDay'],
                'location' => $validated['eventLocation'] !== '' ? $validated['eventLocation'] : null,
                'color' => $validated['eventColor'],
                'recurrence_rule' => $validated['eventRecurrenceRule'] ?: null,
                'recurrence_end_date' => $validated['eventRecurrenceEndDate'] ?: null,
                'reminder_minutes_before' => $validated['eventReminderMinutes'] !== '' && $validated['eventReminderMinutes'] !== null
                    ? (int) $validated['eventReminderMinutes']
                    : null,
            ];

            if ($this->editingEventId !== null) {
                $event = CalendarEvent::query()->findOrFail($this->editingEventId);
                Gate::authorize('update', $event);
                $calendarService->updateEvent($event, $payload);
                $this->dispatch('notify', type: 'success', message: __('ourtask.calendar.event_updated'));
            } else {
                Gate::authorize('create', CalendarEvent::class);
                $calendarService->createEvent($user, $payload);
                $this->dispatch('notify', type: 'success', message: __('ourtask.calendar.event_created'));
            }

            $this->showAddModal = false;
            $this->editingEventId = null;
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteEvent(int $eventId, CalendarService $calendarService): void
    {
        try {
            $event = CalendarEvent::query()->findOrFail($eventId);
            Gate::authorize('delete', $event);

            $calendarService->deleteEvent($event);
            $this->showDetailModal = false;
            $this->detailItem = null;
            $this->dispatch('notify', type: 'success', message: __('ourtask.calendar.event_deleted'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function scheduleExistingTask(CalendarService $calendarService): void
    {
        $user = Auth::user();

        try {
            $validated = $this->validate([
                'scheduleTaskId' => ['required', Rule::exists('tasks', 'id')->where('user_id', $user->id)],
                'scheduleDate' => ['required', 'date_format:Y-m-d'],
                'scheduleStartTime' => ['nullable', 'date_format:H:i'],
                'scheduleEndTime' => ['nullable', 'date_format:H:i'],
            ]);

            $task = Task::query()->findOrFail((int) $validated['scheduleTaskId']);
            Gate::authorize('update', $task);

            $calendarService->scheduleTask(
                $task,
                $user,
                $validated['scheduleDate'],
                $validated['scheduleStartTime'] ?: null,
                $validated['scheduleEndTime'] ?: null,
            );

            $this->showAddModal = false;
            $this->dispatch('notify', type: 'success', message: __('ourtask.calendar.task_scheduled'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function createTask(TaskService $taskService): void
    {
        $user = Auth::user();

        try {
            Gate::authorize('create', Task::class);

            $validated = $this->validate([
                'newTitle' => ['required', 'string', 'max:255'],
                'newDueDate' => ['nullable', 'date_format:Y-m-d'],
                'newPriority' => ['required', Rule::enum(TaskPriority::class)],
                'newProjectId' => [
                    'nullable',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'newTitle.required' => __('ourtask.validation.task_title_required'),
                'newTitle.max' => __('ourtask.validation.task_title_max'),
                'newDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
            ]);

            $dueDate = $validated['newDueDate'] !== '' ? $validated['newDueDate'] : $this->selectedDate;

            $taskService->create($user, [
                'title' => $validated['newTitle'],
                'due_date' => $dueDate,
                'scheduled_date' => $dueDate,
                'priority' => $validated['newPriority'],
                'project_id' => $validated['newProjectId'] !== '' ? (int) $validated['newProjectId'] : null,
            ]);

            $this->showAddModal = false;
            $this->reset(['newTitle', 'newProjectId']);
            $this->newPriority = TaskPriority::None->value;
            $this->dispatch('task-created');
            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.created'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function rescheduleItem(
        string $source,
        int $sourceId,
        string $targetDate,
        ?string $targetTime,
        CalendarService $calendarService,
    ): void {
        $user = Auth::user();

        try {
            if ($source === 'event') {
                $model = CalendarEvent::query()->findOrFail($sourceId);
                Gate::authorize('update', $model);
            } elseif ($source === 'task') {
                $model = Task::query()->findOrFail($sourceId);
                Gate::authorize('update', $model);
            } elseif ($source === 'project_deadline') {
                $model = Project::query()->findOrFail($sourceId);
                Gate::authorize('update', $model);
            } else {
                return;
            }

            $calendarService->rescheduleItem($user, $source, $sourceId, $targetDate, $targetTime);
            $this->dispatch('notify', type: 'success', message: __('ourtask.calendar.rescheduled'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleTask(int $taskId, TaskService $taskService): void
    {
        try {
            $task = Task::query()->findOrFail($taskId);
            Gate::authorize('update', $task);

            if ($task->isCompleted()) {
                $taskService->reopen($task);
                $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.reopened_notice'));
            } else {
                $taskService->complete($task);
                $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.completed_notice'));
            }
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleHabit(int $habitId, HabitStreakService $streakService, TaskViewService $taskViewService): void
    {
        $user = Auth::user();

        try {
            $habit = Habit::query()->with(['schedules', 'logs'])->findOrFail($habitId);
            Gate::authorize('checkIn', $habit);

            $localToday = $taskViewService->userLocalToday($user);
            $alreadyDone = $habit->logs->contains(
                fn ($log): bool => $log->scheduled_local_date->toDateString() === $localToday
                    && $log->status === HabitLogStatus::Completed
            );

            if ($alreadyDone) {
                $streakService->uncheckIn($habit, $user, $localToday);
                $this->dispatch('notify', type: 'success', message: __('ourtask.habits.unchecked_in'));
            } else {
                $streakService->checkIn($habit, $user, $localToday, HabitLogStatus::Completed);
                $this->dispatch('notify', type: 'success', message: __('ourtask.habits.checked_in'));
            }
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleEvent(int $eventId, CalendarService $calendarService): void
    {
        try {
            $event = CalendarEvent::query()->findOrFail($eventId);
            Gate::authorize('update', $event);

            $calendarService->toggleEventComplete($event);
            $this->dispatch('notify', type: 'success', message: __('ourtask.calendar.event_updated'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function openItemDetail(string $source, int $sourceId, string $date, CalendarService $calendarService): void
    {
        $user = Auth::user();
        $day = CarbonImmutable::parse($date);
        $items = $calendarService->getActivitiesInRange($user, $day, $day, ['sources' => [$source]]);

        $found = $items->first(fn (array $item): bool => (int) $item['source_id'] === $sourceId);
        if ($found !== null) {
            $this->detailItem = $found;
            $this->showDetailModal = true;
        }
    }

    public function render(CalendarService $calendarService, CalendarInsightsService $insightsService): View
    {
        $user = Auth::user();
        $selected = CarbonImmutable::parse($this->selectedDate);

        [$rangeStart, $rangeEnd] = match ($this->viewMode) {
            'day' => [$selected->startOfDay(), $selected->endOfDay()],
            'month' => [$selected->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY), $selected->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)],
            'agenda' => [$selected->startOfDay(), $selected->addDays(13)->endOfDay()],
            default => [$selected->startOfWeek(CarbonImmutable::MONDAY), $selected->endOfWeek(CarbonImmutable::SUNDAY)],
        };

        $activities = $calendarService->getActivitiesInRange($user, $rangeStart, $rangeEnd, [
            'sources' => $this->enabledSources,
            'search' => $this->search,
        ]);

        $insights = $insightsService->summarizePeriod($activities, $rangeStart, $rangeEnd);

        // Mini calendar month indicators
        $miniStart = CarbonImmutable::create($this->miniMonthYear, $this->miniMonth, 1)->startOfMonth();
        $miniGridStart = $miniStart->startOfWeek(CarbonImmutable::MONDAY);
        $miniGridEnd = $miniStart->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $miniActivities = $calendarService->getActivitiesInRange($user, $miniGridStart, $miniGridEnd, [
            'sources' => $this->enabledSources,
        ]);
        $datesWithActivities = $miniActivities->pluck('date')->unique()->flip()->all();

        $miniCells = [];
        for ($c = $miniGridStart; $c->lte($miniGridEnd); $c = $c->addDay()) {
            $dStr = $c->toDateString();
            $miniCells[] = [
                'date' => $dStr,
                'day' => $c->day,
                'in_month' => $c->month === $this->miniMonth,
                'is_selected' => $dStr === $this->selectedDate,
                'has_items' => isset($datesWithActivities[$dStr]),
            ];
        }

        // Week days for Weekly view
        $weekStart = $selected->startOfWeek(CarbonImmutable::MONDAY);
        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $weekStart->addDays($i);
            $dStr = $d->toDateString();
            $weekDays[] = [
                'date' => $dStr,
                'label' => $d->translatedFormat('D'),
                'day_num' => $d->format('d'),
                'is_selected' => $dStr === $this->selectedDate,
                'items' => $activities->where('date', $dStr)->values()->all(),
            ];
        }

        // Month cells for Monthly view
        $monthStart = $selected->startOfMonth();
        $monthGridStart = $monthStart->startOfWeek(CarbonImmutable::MONDAY);
        $monthGridEnd = $monthStart->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $monthCells = [];
        for ($c = $monthGridStart; $c->lte($monthGridEnd); $c = $c->addDay()) {
            $dStr = $c->toDateString();
            $monthCells[] = [
                'date' => $dStr,
                'day' => $c->day,
                'in_month' => $c->month === $selected->month,
                'is_selected' => $dStr === $this->selectedDate,
                'items' => $activities->where('date', $dStr)->values()->all(),
            ];
        }

        // Unscheduled tasks for Schedule Task modal tab
        $unscheduledTasks = Task::query()
            ->where('user_id', $user->id)
            ->whereNull('parent_task_id')
            ->where('status', '!=', TaskStatus::Completed)
            ->whereNull('scheduled_start_at')
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(fn (Task $t): array => ['value' => (string) $t->id, 'label' => $t->title])
            ->all();

        $periodLabel = match ($this->viewMode) {
            'day' => $selected->translatedFormat('l, d M Y'),
            'month' => $selected->translatedFormat('F Y'),
            'agenda' => $selected->translatedFormat('d M').' – '.$selected->addDays(13)->translatedFormat('d M Y'),
            default => $weekStart->translatedFormat('d M').' – '.$weekStart->addDays(6)->translatedFormat('d M Y'),
        };

        $eventCategoryOptions = array_map(
            fn (CalendarEventCategory $c): array => ['value' => $c->value, 'label' => $c->label()],
            CalendarEventCategory::cases()
        );

        $recurrenceOptions = [
            ['value' => '', 'label' => __('ourtask.calendar.recurrence_none')],
            ['value' => 'daily', 'label' => __('ourtask.calendar.recurrence_daily')],
            ['value' => 'weekdays', 'label' => __('ourtask.calendar.recurrence_weekdays')],
            ['value' => 'weekly', 'label' => __('ourtask.calendar.recurrence_weekly')],
            ['value' => 'monthly', 'label' => __('ourtask.calendar.recurrence_monthly')],
        ];

        $reminderOptions = [
            ['value' => '', 'label' => __('ourtask.calendar.reminder_none')],
            ['value' => '5', 'label' => __('ourtask.calendar.reminder_5m')],
            ['value' => '15', 'label' => __('ourtask.calendar.reminder_15m')],
            ['value' => '30', 'label' => __('ourtask.calendar.reminder_30m')],
            ['value' => '60', 'label' => __('ourtask.calendar.reminder_1h')],
        ];

        $colorPalette = ['#7655D9', '#25B987', '#3B82F6', '#F59E0B', '#EF4444', '#EC4899'];

        return view('livewire.calendar.calendar-workspace', [
            'periodLabel' => $periodLabel,
            'miniMonthLabel' => $miniStart->translatedFormat('F Y'),
            'miniCells' => $miniCells,
            'weekDays' => $weekDays,
            'monthCells' => $monthCells,
            'activities' => $activities,
            'dayItems' => $activities->where('date', $this->selectedDate)->values(),
            'insights' => $insights,
            'unscheduledTasks' => $unscheduledTasks,
            'eventCategoryOptions' => $eventCategoryOptions,
            'recurrenceOptions' => $recurrenceOptions,
            'reminderOptions' => $reminderOptions,
            'colorPalette' => $colorPalette,
            'isPro' => $user->isPro(),
        ]);
    }
}
