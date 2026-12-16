<?php

declare(strict_types=1);

namespace App\Livewire\Calendar;

use App\Enums\HabitLogStatus;
use App\Enums\HabitStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Models\Habit;
use App\Models\Project;
use App\Models\Task;
use App\Services\HabitStreakService;
use App\Services\ProjectService;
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
    public string $viewMode = 'week';

    public string $category = 'all';

    public string $selectedDate = '';

    public int $miniMonthYear = 2026;

    public int $miniMonth = 1;

    public bool $showAddModal = false;

    public string $newTitle = '';

    public string $newDueDate = '';

    public string $newPriority = 'none';

    public string $newProjectId = '';

    public function mount(TaskViewService $taskViewService): void
    {
        $today = $taskViewService->userLocalToday(Auth::user());
        $parsed = CarbonImmutable::parse($today);

        $this->selectedDate = $today;
        $this->newDueDate = $today;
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
        $this->viewMode = in_array($mode, ['day', 'week', 'month', 'agenda'], true) ? $mode : 'week';
    }

    public function setCategory(string $category): void
    {
        $this->category = in_array($category, ['all', 'tasks', 'projects', 'habits'], true) ? $category : 'all';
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

    public function openAddModal(): void
    {
        $this->resetValidation();
        $this->newDueDate = $this->selectedDate;
        $this->showAddModal = true;
    }

    public function closeAddModal(): void
    {
        $this->showAddModal = false;
        $this->resetValidation();
    }

    public function createTask(TaskService $taskService): void
    {
        $user = Auth::user();

        try {
            Gate::authorize('create', Task::class);

            $validated = $this->validate([
                'newTitle' => ['required', 'string', 'max:255'],
                'newDueDate' => ['required', 'date_format:Y-m-d'],
                'newPriority' => ['required', Rule::enum(TaskPriority::class)],
                'newProjectId' => [
                    'nullable',
                    Rule::exists('projects', 'id')->where('user_id', $user->id),
                ],
            ], [
                'newTitle.required' => __('ourtask.validation.task_title_required'),
                'newTitle.max' => __('ourtask.validation.task_title_max'),
                'newDueDate.date_format' => __('ourtask.validation.task_due_date_invalid'),
                'newPriority.enum' => __('ourtask.validation.task_priority_invalid'),
                'newProjectId.exists' => __('ourtask.validation.project_not_found'),
            ]);

            $taskService->create($user, [
                'title' => $validated['newTitle'],
                'due_date' => $validated['newDueDate'],
                'priority' => $validated['newPriority'],
                'project_id' => $validated['newProjectId'] !== '' && $validated['newProjectId'] !== null
                    ? (int) $validated['newProjectId']
                    : null,
            ]);

            $this->reset(['newTitle', 'newPriority', 'newProjectId']);
            $this->newPriority = TaskPriority::None->value;
            $this->showAddModal = false;

            $this->dispatch('task-created');
            $this->dispatch('notify', type: 'success', message: __('ourtask.tasks.created'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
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

    public function checkInHabit(int $habitId, HabitStreakService $habitStreakService): void
    {
        try {
            $habit = Habit::query()->findOrFail($habitId);
            Gate::authorize('update', $habit);

            $habitStreakService->checkIn($habit, Auth::user(), $this->selectedDate);
            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.checked_in'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(TaskViewService $taskViewService, ProjectService $projectService): View
    {
        $user = Auth::user();
        $localToday = $taskViewService->userLocalToday($user);
        $selectedCarbon = CarbonImmutable::parse($this->selectedDate);

        $weekStart = $selectedCarbon->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addDays(6);

        $miniStart = CarbonImmutable::create($this->miniMonthYear, $this->miniMonth, 1);
        $miniEnd = $miniStart->endOfMonth();

        $rangeStart = $weekStart->lt($miniStart) ? $weekStart : $miniStart;
        $rangeEnd = $weekEnd->gt($miniEnd) ? $weekEnd : $miniEnd;

        // Tasks in visible range
        $tasks = Task::query()
            ->with('project')
            ->whereNull('parent_task_id')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $rangeStart->toDateString())
            ->whereDate('due_date', '<=', $rangeEnd->toDateString())
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get();

        // Active projects (mapped to their created_at date in visible range so no DB migration is required)
        $projects = Project::query()
            ->where('status', ProjectStatus::Active)
            ->orderBy('name')
            ->get();

        // Active habits with schedules & logs
        $habits = Habit::query()
            ->where('status', HabitStatus::Active)
            ->with(['schedules', 'logs'])
            ->orderBy('name')
            ->get();

        $buildItemsForDate = function (CarbonImmutable $date) use ($tasks, $projects, $habits): array {
            $dateStr = $date->toDateString();
            $items = [];

            if ($this->category === 'all' || $this->category === 'habits') {
                foreach ($habits as $habit) {
                    $schedule = $habit->schedules
                        ->filter(function ($s) use ($dateStr): bool {
                            $from = $s->effective_from->toDateString();
                            $until = $s->effective_until?->toDateString();

                            return $from <= $dateStr && ($until === null || $until >= $dateStr);
                        })
                        ->sortByDesc(fn ($s): string => $s->effective_from->toDateString())
                        ->first();

                    if ($schedule !== null && $schedule->isScheduledOn($date)) {
                        $checked = $habit->logs->contains(
                            fn ($log): bool => $log->scheduled_local_date->toDateString() === $dateStr
                                && $log->status === HabitLogStatus::Completed
                        );

                        $items[] = [
                            'kind' => 'habit',
                            'id' => $habit->id,
                            'title' => $habit->name,
                            'done' => $checked,
                            'slot' => 'morning',
                            'time' => '07:00',
                        ];
                    }
                }
            }

            if ($this->category === 'all' || $this->category === 'tasks') {
                foreach ($tasks as $task) {
                    if ($task->due_date?->toDateString() === $dateStr) {
                        $items[] = [
                            'kind' => 'task',
                            'id' => $task->id,
                            'title' => $task->title,
                            'done' => $task->isCompleted(),
                            'priority' => $task->priority->value,
                            'project_name' => $task->project?->name,
                            'slot' => $task->priority === TaskPriority::High ? 'midday' : 'afternoon',
                            'time' => $task->priority === TaskPriority::High ? '09:00' : '14:00',
                        ];
                    }
                }
            }

            if ($this->category === 'all' || $this->category === 'projects') {
                foreach ($projects as $project) {
                    if ($project->created_at?->toDateString() === $dateStr) {
                        $items[] = [
                            'kind' => 'project',
                            'id' => $project->id,
                            'title' => $project->name,
                            'done' => false,
                            'color' => $project->color,
                            'slot' => 'afternoon',
                            'time' => '16:00',
                        ];
                    }
                }
            }

            return $items;
        };

        // 7-day week array
        $weekDays = [];
        $weekTaskCount = 0;
        $weekProjectCount = 0;
        $weekHabitCount = 0;

        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->addDays($i);
            $dayStr = $day->toDateString();
            $dayItems = $buildItemsForDate($day);

            foreach ($dayItems as $item) {
                if ($item['kind'] === 'task') {
                    $weekTaskCount++;
                } elseif ($item['kind'] === 'project') {
                    $weekProjectCount++;
                } elseif ($item['kind'] === 'habit') {
                    $weekHabitCount++;
                }
            }

            $weekDays[] = [
                'date' => $dayStr,
                'dayName' => $day->translatedFormat('D'),
                'dayNum' => $day->day,
                'isToday' => $dayStr === $localToday,
                'isSelected' => $dayStr === $this->selectedDate,
                'items' => $dayItems,
            ];
        }

        // Mini Month Calendar cells
        $leadingBlanks = $miniStart->dayOfWeekIso - 1;
        $miniCells = [];
        for ($i = 0; $i < $leadingBlanks; $i++) {
            $miniCells[] = ['day' => null, 'date' => null, 'hasTask' => false, 'hasHabit' => false, 'isToday' => false, 'isSelected' => false];
        }
        for ($d = 1; $d <= $miniStart->daysInMonth; $d++) {
            $cellDate = $miniStart->day($d);
            $cellStr = $cellDate->toDateString();
            $cellItems = $buildItemsForDate($cellDate);

            $miniCells[] = [
                'day' => $d,
                'date' => $cellStr,
                'hasTask' => collect($cellItems)->contains('kind', 'task'),
                'hasHabit' => collect($cellItems)->contains('kind', 'habit'),
                'isToday' => $cellStr === $localToday,
                'isSelected' => $cellStr === $this->selectedDate,
                'items' => $cellItems,
            ];
        }

        $agendaItems = $buildItemsForDate($selectedCarbon);

        return view('livewire.calendar.calendar-workspace', [
            'localToday' => $localToday,
            'selectedLabel' => $selectedCarbon->translatedFormat('D, d M Y'),
            'weekRangeLabel' => $weekStart->translatedFormat('M j').' – '.$weekEnd->translatedFormat('M j, Y'),
            'weekDays' => $weekDays,
            'miniMonthLabel' => $miniStart->translatedFormat('F Y'),
            'miniCells' => $miniCells,
            'agendaItems' => $agendaItems,
            'insights' => [
                'total' => $weekTaskCount + $weekProjectCount + $weekHabitCount,
                'tasks' => $weekTaskCount,
                'projects' => $weekProjectCount,
                'habits' => $weekHabitCount,
            ],
            'activeProjects' => $projectService->listActive($user),
        ]);
    }
}
