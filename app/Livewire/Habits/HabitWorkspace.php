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

class HabitWorkspace extends Component
{
    public string $activeTab = 'overview';

    public int $calendarYear = 2026;

    public int $calendarMonth = 12;

    public string $editName = '';

    // Filters
    public string $search = '';

    public string $categoryFilter = 'all';

    public string $frequencyFilter = 'all';

    public string $statusFilter = 'active';

    // Modals
    public bool $showModal = false;

    public bool $showUpgradeModal = false;

    public bool $showDeleteModal = false;

    public ?int $deletingHabitId = null;

    public string $deletingHabitName = '';

    public ?int $editingHabitId = null;

    // Form fields
    public string $name = '';

    public string $description = '';

    public string $category = 'personal_growth';

    public string $frequencyType = 'daily';

    /** @var array<int, int|string> */
    public array $weekdays = [1, 2, 3, 4, 5];

    public int $targetValue = 1;

    public string $targetUnit = '';

    public string $startDate = '';

    public bool $reminderEnabled = false;

    public string $reminderTime = '08:00';

    public string $color = '#7655D9';

    public string $icon = 'check_circle';

    public string $notes = '';

    public function mount(TaskViewService $taskViewService): void
    {
        $localToday = $taskViewService->userLocalToday(Auth::user());
        $parsed = CarbonImmutable::parse($localToday);
        $this->startDate = $localToday;
        $this->calendarYear = $parsed->year;
        $this->calendarMonth = $parsed->month;
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['overview', 'my_habits', 'calendar', 'analytics'], true) ? $tab : 'overview';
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

    public function createHabit(HabitService $habitService, TaskViewService $taskViewService): void
    {
        $this->editingHabitId = null;
        $this->saveHabit($habitService, $taskViewService);
    }

    public function checkIn(int $habitId, HabitStreakService $streakService, TaskViewService $taskViewService): void
    {
        $this->quickCheckIn($habitId, $streakService, $taskViewService);
    }

    public function startEdit(int $habitId): void
    {
        $this->openEditModal($habitId);
        $this->editName = $this->name;
    }

    public function updateHabit(HabitService $habitService, TaskViewService $taskViewService): void
    {
        if ($this->editName !== '') {
            $this->name = $this->editName;
        }
        $this->saveHabit($habitService, $taskViewService);
    }

    public function openCreateModal(HabitService $habitService, TaskViewService $taskViewService): void
    {
        $user = Auth::user();

        if (! $habitService->canActivateHabit($user)) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: __('ourtask.habits.free_limit_reached'));

            return;
        }

        $this->resetValidation();
        $this->editingHabitId = null;
        $this->name = '';
        $this->description = '';
        $this->category = HabitCategory::PersonalGrowth->value;
        $this->frequencyType = HabitFrequency::Daily->value;
        $this->weekdays = [1, 2, 3, 4, 5];
        $this->targetValue = 1;
        $this->targetUnit = '';
        $this->startDate = $taskViewService->userLocalToday($user);
        $this->reminderEnabled = false;
        $this->reminderTime = '08:00';
        $this->color = '#7655D9';
        $this->icon = 'check_circle';
        $this->notes = '';
        $this->showModal = true;
    }

    public function openEditModal(int $habitId): void
    {
        try {
            $habit = Habit::query()->with('activeSchedule')->findOrFail($habitId);
            Gate::authorize('update', $habit);

            $this->resetValidation();
            $this->editingHabitId = $habit->id;
            $this->name = $habit->name;
            $this->description = (string) ($habit->description ?? '');
            $this->category = $habit->category?->value ?? HabitCategory::PersonalGrowth->value;
            $this->frequencyType = $habit->activeSchedule?->frequency_type?->value
                ?? $habit->frequency?->value
                ?? HabitFrequency::Daily->value;
            $this->weekdays = $habit->activeSchedule?->weekdays
                ?? $habit->schedule_days
                ?? [1, 2, 3, 4, 5];
            $this->targetValue = (int) ($habit->target_value ?? 1);
            $this->targetUnit = (string) ($habit->target_unit ?? '');
            $this->startDate = $habit->start_date?->format('Y-m-d') ?? '';
            $this->reminderEnabled = (bool) $habit->reminder_enabled;
            $this->reminderTime = $habit->reminder_time ? substr((string) $habit->reminder_time, 0, 5) : '08:00';
            $this->color = $habit->color ?: '#7655D9';
            $this->icon = $habit->icon ?: 'check_circle';
            $this->notes = (string) ($habit->notes ?? '');
            $this->showModal = true;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function toggleWeekday(int $day): void
    {
        $days = array_map('intval', $this->weekdays);
        if (in_array($day, $days, true)) {
            $days = array_values(array_diff($days, [$day]));
        } else {
            $days[] = $day;
            sort($days);
        }
        $this->weekdays = $days;
    }

    public function saveHabit(HabitService $habitService, TaskViewService $taskViewService): void
    {
        $user = Auth::user();

        if ($this->editingHabitId === null && ! $habitService->canActivateHabit($user)) {
            $this->showModal = false;
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: __('ourtask.habits.free_limit_reached'));

            return;
        }

        try {
            $requiresDays = in_array($this->frequencyType, [
                HabitFrequency::Weekdays->value,
                HabitFrequency::Weekly->value,
                HabitFrequency::Custom->value,
            ], true);

            $validated = $this->validate([
                'name' => ['required', 'string', 'max:150'],
                'description' => ['nullable', 'string', 'max:2000'],
                'category' => ['required', Rule::enum(HabitCategory::class)],
                'frequencyType' => ['required', Rule::enum(HabitFrequency::class)],
                'weekdays' => [Rule::requiredIf($requiresDays), 'array'],
                'weekdays.*' => ['integer', 'between:1,7'],
                'targetValue' => ['nullable', 'integer', 'min:1', 'max:1000000'],
                'targetUnit' => ['nullable', 'string', 'max:40'],
                'startDate' => ['nullable', 'date_format:Y-m-d'],
                'reminderEnabled' => ['boolean'],
                'reminderTime' => ['nullable', 'date_format:H:i'],
                'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'icon' => ['nullable', 'string', 'max:50'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ], [
                'name.required' => __('ourtask.validation.habit_name_required'),
                'name.max' => __('ourtask.validation.habit_name_max'),
                'frequencyType.required' => __('ourtask.validation.habit_frequency_required'),
                'weekdays.required' => __('ourtask.validation.habit_weekdays_required'),
            ]);

            $payload = [
                'name' => $validated['name'],
                'description' => $validated['description'] !== '' ? $validated['description'] : null,
                'category' => $validated['category'],
                'frequency_type' => $validated['frequencyType'],
                'weekdays' => $requiresDays ? array_map('intval', $validated['weekdays'] ?? []) : [],
                'target_value' => $validated['targetValue'] ?? 1,
                'target_unit' => $validated['targetUnit'] !== '' ? $validated['targetUnit'] : null,
                'start_date' => $validated['startDate'] !== '' ? $validated['startDate'] : null,
                'reminder_enabled' => (bool) $validated['reminderEnabled'],
                'reminder_time' => $validated['reminderEnabled'] ? ($validated['reminderTime'] ?: '08:00') : null,
                'color' => $validated['color'],
                'icon' => $validated['icon'] ?: 'check_circle',
                'notes' => $validated['notes'] !== '' ? $validated['notes'] : null,
            ];

            if ($this->editingHabitId !== null) {
                $habit = Habit::query()->findOrFail($this->editingHabitId);
                Gate::authorize('update', $habit);

                $habitService->update($habit, $payload);
                $this->dispatch('notify', type: 'success', message: __('ourtask.habits.updated'));
            } else {
                Gate::authorize('create', Habit::class);

                $habitService->create($user, $payload);
                $this->dispatch('notify', type: 'success', message: __('ourtask.habits.created'));
            }

            $this->showModal = false;
            $this->editingHabitId = null;
            $this->startDate = $taskViewService->userLocalToday($user);
        } catch (AuthorizationException $e) {
            $this->showModal = false;
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function quickCheckIn(int $habitId, HabitStreakService $streakService, TaskViewService $taskViewService): void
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
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function archiveHabit(int $habitId, HabitService $habitService): void
    {
        try {
            $habit = Habit::query()->findOrFail($habitId);
            Gate::authorize('update', $habit);

            $habitService->archive($habit);
            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.archived_notice'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function unarchiveHabit(int $habitId, HabitService $habitService): void
    {
        try {
            $habit = Habit::query()->findOrFail($habitId);
            Gate::authorize('update', $habit);

            $habitService->unarchive($habit);
            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.unarchived_notice'));
        } catch (AuthorizationException $e) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function confirmDeleteHabit(int $habitId): void
    {
        try {
            $habit = Habit::query()->findOrFail($habitId);
            Gate::authorize('delete', $habit);

            $this->deletingHabitId = $habit->id;
            $this->deletingHabitName = $habit->name;
            $this->showDeleteModal = true;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function deleteHabit(HabitService $habitService): void
    {
        if ($this->deletingHabitId === null) {
            return;
        }

        try {
            $habit = Habit::query()->findOrFail($this->deletingHabitId);
            Gate::authorize('delete', $habit);

            $habitService->delete($habit);
            $this->showDeleteModal = false;
            $this->reset(['deletingHabitId', 'deletingHabitName']);
            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.deleted'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(
        HabitService $habitService,
        HabitStreakService $streakService,
        HabitAnalyticsService $analyticsService,
        TaskViewService $taskViewService,
    ): View {
        $user = Auth::user();
        $localToday = $taskViewService->userLocalToday($user);
        $todayDate = CarbonImmutable::parse($localToday, $user->timezone ?: 'Asia/Jakarta')->startOfDay();

        $habits = $habitService->listFiltered($user, [
            'status' => $this->statusFilter,
            'category' => $this->categoryFilter,
            'frequency' => $this->frequencyFilter,
            'search' => $this->search,
        ]);

        $stats = $analyticsService->overviewStats($user, $localToday);
        $quota = $habitService->quotaSummary($user);

        $habitCards = $habits->map(function (Habit $habit) use ($user, $streakService, $analyticsService, $localToday, $todayDate): array {
            $streaks = $streakService->calculateStreaks($habit, $localToday);
            $weekly = $analyticsService->weeklyStrip($habit, $user, $localToday);
            $isScheduledToday = $streakService->isScheduledOnDate($habit, $todayDate);
            $checkedInToday = $habit->logs->contains(
                fn ($log): bool => $log->scheduled_local_date->toDateString() === $localToday
                    && $log->status === HabitLogStatus::Completed
            );

            return [
                'habit' => $habit,
                'streaks' => $streaks,
                'weekly' => $weekly,
                'is_scheduled_today' => $isScheduledToday,
                'checked_in_today' => $checkedInToday,
            ];
        });

        $categoryOptions = [
            ['value' => 'all', 'label' => __('ourtask.habits.all_categories')],
        ];
        foreach (HabitCategory::cases() as $cat) {
            $categoryOptions[] = ['value' => $cat->value, 'label' => $cat->label()];
        }

        $frequencyOptions = [
            ['value' => 'all', 'label' => __('ourtask.habits.all_frequencies')],
        ];
        foreach (HabitFrequency::cases() as $freq) {
            $frequencyOptions[] = ['value' => $freq->value, 'label' => $freq->label()];
        }

        $statusOptions = [
            ['value' => 'active', 'label' => __('ourtask.habits.status_active'), 'dot' => 'bg-[#25B987]'],
            ['value' => 'archived', 'label' => __('ourtask.habits.status_archived'), 'dot' => 'bg-gray-400'],
            ['value' => 'all', 'label' => __('ourtask.habits.status_all')],
        ];

        $formCategoryOptions = array_slice($categoryOptions, 1);
        $formFrequencyOptions = array_slice($frequencyOptions, 1);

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

        $scheduledTodayCount = $habitCards->where('is_scheduled_today', true)->count();
        $checkedTodayCount = $habitCards->where('is_scheduled_today', true)->where('checked_in_today', true)->count();
        $todayProgressPct = $scheduledTodayCount > 0 ? (int) round(($checkedTodayCount / $scheduledTodayCount) * 100) : 0;

        return view('livewire.habits.habit-workspace', [
            'habitCards' => $habitCards,
            'stats' => $stats,
            'quota' => $quota,
            'todayProgressPct' => $todayProgressPct,
            'localToday' => $localToday,
            'categoryOptions' => $categoryOptions,
            'frequencyOptions' => $frequencyOptions,
            'statusOptions' => $statusOptions,
            'formCategoryOptions' => $formCategoryOptions,
            'formFrequencyOptions' => $formFrequencyOptions,
            'colorPalette' => $colorPalette,
            'iconPalette' => $iconPalette,
        ]);
    }
}
