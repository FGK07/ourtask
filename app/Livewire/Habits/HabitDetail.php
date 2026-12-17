<?php

declare(strict_types=1);

namespace App\Livewire\Habits;

use App\Enums\HabitCategory;
use App\Enums\HabitFrequency;
use App\Enums\HabitLogStatus;
use App\Models\Habit;
use App\Services\HabitAnalyticsService;
use App\Services\HabitService;
use App\Services\HabitStreakService;
use App\Services\TaskViewService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class HabitDetail extends Component
{
    public int $habitId;

    public string $activeTab = 'overview';

    public int $calendarYear = 2026;

    public int $calendarMonth = 12;

    // Modals
    public bool $showEditModal = false;

    public bool $showDeleteModal = false;

    public bool $showUpgradeModal = false;

    // Edit form
    public string $editName = '';

    public string $editDescription = '';

    public string $editCategory = 'personal_growth';

    public string $editFrequencyType = 'daily';

    /** @var array<int, int|string> */
    public array $editWeekdays = [1, 2, 3, 4, 5];

    public int $editTargetValue = 1;

    public string $editTargetUnit = '';

    public bool $editReminderEnabled = false;

    public string $editReminderTime = '08:00';

    public string $editColor = '#7655D9';

    public string $editIcon = 'check_circle';

    public string $editNotes = '';

    public function mount(Habit $habit, TaskViewService $taskViewService): void
    {
        $this->habitId = $habit->id;
        $localToday = CarbonImmutable::parse($taskViewService->userLocalToday(Auth::user()));
        $this->calendarYear = $localToday->year;
        $this->calendarMonth = $localToday->month;
        $this->syncEditFields($habit);
    }

    private function syncEditFields(Habit $habit): void
    {
        $this->editName = $habit->name;
        $this->editDescription = (string) ($habit->description ?? '');
        $this->editCategory = $habit->category?->value ?? HabitCategory::PersonalGrowth->value;
        $this->editFrequencyType = $habit->activeSchedule?->frequency_type?->value
            ?? $habit->frequency?->value
            ?? HabitFrequency::Daily->value;
        $this->editWeekdays = $habit->activeSchedule?->weekdays
            ?? $habit->schedule_days
            ?? [1, 2, 3, 4, 5];
        $this->editTargetValue = (int) ($habit->target_value ?? 1);
        $this->editTargetUnit = (string) ($habit->target_unit ?? '');
        $this->editReminderEnabled = (bool) $habit->reminder_enabled;
        $this->editReminderTime = $habit->reminder_time ? substr((string) $habit->reminder_time, 0, 5) : '08:00';
        $this->editColor = $habit->color ?: '#7655D9';
        $this->editIcon = $habit->icon ?: 'check_circle';
        $this->editNotes = (string) ($habit->notes ?? '');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['overview', 'calendar', 'analytics'], true) ? $tab : 'overview';
    }

    public function previousMonth(): void
    {
        $date = CarbonImmutable::create($this->calendarYear, $this->calendarMonth, 1)->subMonth();
        $this->calendarYear = $date->year;
        $this->calendarMonth = $date->month;
    }

    public function nextMonth(): void
    {
        $date = CarbonImmutable::create($this->calendarYear, $this->calendarMonth, 1)->addMonth();
        $this->calendarYear = $date->year;
        $this->calendarMonth = $date->month;
    }

    public function openEditModal(): void
    {
        $habit = Habit::query()->with('activeSchedule')->findOrFail($this->habitId);
        Gate::authorize('update', $habit);

        $this->resetValidation();
        $this->syncEditFields($habit);
        $this->showEditModal = true;
    }

    public function toggleEditWeekday(int $day): void
    {
        $days = array_map('intval', $this->editWeekdays);
        if (in_array($day, $days, true)) {
            $days = array_values(array_diff($days, [$day]));
        } else {
            $days[] = $day;
            sort($days);
        }
        $this->editWeekdays = $days;
    }

    public function updateHabit(HabitService $habitService): void
    {
        try {
            $habit = Habit::query()->findOrFail($this->habitId);
            Gate::authorize('update', $habit);

            $requiresDays = in_array($this->editFrequencyType, [
                HabitFrequency::Weekdays->value,
                HabitFrequency::Weekly->value,
                HabitFrequency::Custom->value,
            ], true);

            $validated = $this->validate([
                'editName' => ['required', 'string', 'max:150'],
                'editDescription' => ['nullable', 'string', 'max:2000'],
                'editCategory' => ['required', Rule::enum(HabitCategory::class)],
                'editFrequencyType' => ['required', Rule::enum(HabitFrequency::class)],
                'editWeekdays' => [Rule::requiredIf($requiresDays), 'array'],
                'editWeekdays.*' => ['integer', 'between:1,7'],
                'editTargetValue' => ['nullable', 'integer', 'min:1', 'max:1000000'],
                'editTargetUnit' => ['nullable', 'string', 'max:40'],
                'editReminderEnabled' => ['boolean'],
                'editReminderTime' => ['nullable', 'date_format:H:i'],
                'editColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'editIcon' => ['nullable', 'string', 'max:50'],
                'editNotes' => ['nullable', 'string', 'max:5000'],
            ], [
                'editName.required' => __('ourtask.validation.habit_name_required'),
                'editName.max' => __('ourtask.validation.habit_name_max'),
                'editWeekdays.required' => __('ourtask.validation.habit_weekdays_required'),
            ]);

            $habitService->update($habit, [
                'name' => $validated['editName'],
                'description' => $validated['editDescription'] !== '' ? $validated['editDescription'] : null,
                'category' => $validated['editCategory'],
                'frequency_type' => $validated['editFrequencyType'],
                'weekdays' => $requiresDays ? array_map('intval', $validated['editWeekdays'] ?? []) : [],
                'target_value' => $validated['editTargetValue'] ?? 1,
                'target_unit' => $validated['editTargetUnit'] !== '' ? $validated['editTargetUnit'] : null,
                'reminder_enabled' => (bool) $validated['editReminderEnabled'],
                'reminder_time' => $validated['editReminderEnabled'] ? ($validated['editReminderTime'] ?: '08:00') : null,
                'color' => $validated['editColor'],
                'icon' => $validated['editIcon'] ?: 'check_circle',
                'notes' => $validated['editNotes'] !== '' ? $validated['editNotes'] : null,
            ]);

            $this->showEditModal = false;
            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.updated'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleCheckInToday(HabitStreakService $streakService, TaskViewService $taskViewService): void
    {
        $user = Auth::user();

        try {
            $habit = Habit::query()->with(['schedules', 'logs'])->findOrFail($this->habitId);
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
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function toggleArchive(HabitService $habitService): void
    {
        try {
            $habit = Habit::query()->findOrFail($this->habitId);
            Gate::authorize('update', $habit);

            if ($habit->isArchived()) {
                $habitService->unarchive($habit);
                $this->dispatch('notify', type: 'success', message: __('ourtask.habits.unarchived_notice'));
            } else {
                $habitService->archive($habit);
                $this->dispatch('notify', type: 'success', message: __('ourtask.habits.archived_notice'));
            }
        } catch (AuthorizationException $e) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteHabit(HabitService $habitService): void
    {
        try {
            $habit = Habit::query()->findOrFail($this->habitId);
            Gate::authorize('delete', $habit);

            $habitService->delete($habit);
            session()->flash('status', __('ourtask.habits.deleted'));
            $this->redirect(route('habits.index'), navigate: false);
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(
        HabitStreakService $streakService,
        HabitAnalyticsService $analyticsService,
        TaskViewService $taskViewService,
    ): View {
        $user = Auth::user();
        $habit = Habit::query()->with(['activeSchedule', 'schedules', 'logs'])->findOrFail($this->habitId);
        $localToday = $taskViewService->userLocalToday($user);
        $todayDate = CarbonImmutable::parse($localToday, $user->timezone ?: 'Asia/Jakarta')->startOfDay();

        $analytics = $analyticsService->habitAnalytics($habit, $user, $localToday);
        $weekly = $analyticsService->weeklyStrip($habit, $user, $localToday);
        $heatmap = $analyticsService->monthlyHeatmap($habit, $this->calendarYear, $this->calendarMonth, $user);

        $isScheduledToday = $streakService->isScheduledOnDate($habit, $todayDate);
        $checkedInToday = $habit->logs->contains(
            fn ($log): bool => $log->scheduled_local_date->toDateString() === $localToday
                && $log->status === HabitLogStatus::Completed
        );

        $recentLogs = $habit->logs->sortByDesc('scheduled_local_date')->take(10)->values();

        $categoryOptions = array_map(
            fn (HabitCategory $c): array => ['value' => $c->value, 'label' => $c->label()],
            HabitCategory::cases()
        );

        $frequencyOptions = array_map(
            fn (HabitFrequency $f): array => ['value' => $f->value, 'label' => $f->label()],
            HabitFrequency::cases()
        );

        $colorPalette = [
            '#7655D9',
            '#25B987',
            '#3B82F6',
            '#F59E0B',
            '#EF4444',
            '#EC4899',
            '#8B5CF6',
            '#14B8A6',
        ];

        $iconPalette = [
            'check_circle',
            'fitness_center',
            'menu_book',
            'bolt',
            'self_improvement',
            'savings',
            'water_drop',
            'bedtime',
        ];

        return view('livewire.habits.habit-detail', [
            'habit' => $habit,
            'analytics' => $analytics,
            'weekly' => $weekly,
            'heatmap' => $heatmap,
            'isScheduledToday' => $isScheduledToday,
            'checkedInToday' => $checkedInToday,
            'recentLogs' => $recentLogs,
            'isPro' => $user->isPro(),
            'categoryOptions' => $categoryOptions,
            'frequencyOptions' => $frequencyOptions,
            'colorPalette' => $colorPalette,
            'iconPalette' => $iconPalette,
        ]);
    }
}
