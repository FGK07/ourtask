<?php

declare(strict_types=1);

namespace App\Livewire\Habits;

use App\Enums\HabitFrequencyType;
use App\Enums\HabitLogStatus;
use App\Models\Habit;
use App\Services\HabitService;
use App\Services\HabitStreakService;
use App\Services\TaskViewService;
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
    public string $name = '';

    public string $description = '';

    public string $frequencyType = 'daily';

    /** @var array<int, int|string> */
    public array $weekdays = [1, 2, 3, 4, 5];

    public string $startDate = '';

    public bool $showUpgradeModal = false;

    public ?int $editingHabitId = null;

    public string $editName = '';

    public string $editDescription = '';

    public string $editFrequencyType = 'daily';

    /** @var array<int, int|string> */
    public array $editWeekdays = [1, 2, 3, 4, 5];

    public function mount(TaskViewService $taskViewService): void
    {
        $this->startDate = $taskViewService->userLocalToday(Auth::user());
    }

    public function createHabit(HabitService $habitService, TaskViewService $taskViewService): void
    {
        $user = Auth::user();

        if (! $habitService->canActivateHabit($user)) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: __('ourtask.habits.free_limit_reached'));

            return;
        }

        try {
            $validated = $this->validate([
                'name' => ['required', 'string', 'max:150'],
                'description' => ['nullable', 'string'],
                'frequencyType' => ['required', Rule::enum(HabitFrequencyType::class)],
                'weekdays' => [
                    Rule::requiredIf(fn (): bool => $this->frequencyType === HabitFrequencyType::Weekdays->value),
                    'array',
                ],
                'weekdays.*' => ['integer', 'between:1,7'],
                'startDate' => ['nullable', 'date_format:Y-m-d'],
            ], [
                'name.required' => __('ourtask.validation.habit_name_required'),
                'name.max' => __('ourtask.validation.habit_name_max'),
                'frequencyType.required' => __('ourtask.validation.habit_frequency_required'),
                'frequencyType.enum' => __('ourtask.validation.habit_frequency_invalid'),
                'weekdays.required' => __('ourtask.validation.habit_weekdays_required'),
                'weekdays.*.between' => __('ourtask.validation.habit_weekdays_invalid'),
            ]);

            $habitService->create($user, [
                'name' => $validated['name'],
                'description' => $validated['description'] !== '' ? $validated['description'] : null,
                'frequency_type' => $validated['frequencyType'],
                'weekdays' => $validated['weekdays'] ?? [],
                'start_date' => $validated['startDate'] !== '' ? $validated['startDate'] : null,
            ]);

            $this->reset(['name', 'description']);
            $this->frequencyType = HabitFrequencyType::Daily->value;
            $this->weekdays = [1, 2, 3, 4, 5];
            $this->startDate = $taskViewService->userLocalToday($user);

            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.created'));
        } catch (AuthorizationException $e) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function checkIn(int $habitId, HabitStreakService $habitStreakService, TaskViewService $taskViewService): void
    {
        $user = Auth::user();

        try {
            $habit = Habit::query()->findOrFail($habitId);
            Gate::authorize('update', $habit);

            $habitStreakService->checkIn($habit, $user, $taskViewService->userLocalToday($user));

            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.checked_in'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function startEdit(int $habitId): void
    {
        $habit = Habit::query()->with('activeSchedule')->findOrFail($habitId);
        Gate::authorize('view', $habit);

        $this->editingHabitId = $habit->id;
        $this->editName = $habit->name;
        $this->editDescription = (string) ($habit->description ?? '');
        $this->editFrequencyType = $habit->activeSchedule?->frequency_type?->value ?? HabitFrequencyType::Daily->value;
        $this->editWeekdays = $habit->activeSchedule?->weekdays ?? [1, 2, 3, 4, 5];
    }

    public function cancelEdit(): void
    {
        $this->editingHabitId = null;
    }

    public function updateHabit(HabitService $habitService): void
    {
        if ($this->editingHabitId === null) {
            return;
        }

        try {
            $habit = Habit::query()->findOrFail($this->editingHabitId);
            Gate::authorize('update', $habit);

            $validated = $this->validate([
                'editName' => ['required', 'string', 'max:150'],
                'editDescription' => ['nullable', 'string'],
                'editFrequencyType' => ['required', Rule::enum(HabitFrequencyType::class)],
                'editWeekdays' => [
                    Rule::requiredIf(fn (): bool => $this->editFrequencyType === HabitFrequencyType::Weekdays->value),
                    'array',
                ],
                'editWeekdays.*' => ['integer', 'between:1,7'],
            ], [
                'editName.required' => __('ourtask.validation.habit_name_required'),
                'editName.max' => __('ourtask.validation.habit_name_max'),
                'editFrequencyType.required' => __('ourtask.validation.habit_frequency_required'),
                'editFrequencyType.enum' => __('ourtask.validation.habit_frequency_invalid'),
                'editWeekdays.required' => __('ourtask.validation.habit_weekdays_required'),
                'editWeekdays.*.between' => __('ourtask.validation.habit_weekdays_invalid'),
            ]);

            $habitService->update($habit, [
                'name' => $validated['editName'],
                'description' => $validated['editDescription'] !== '' ? $validated['editDescription'] : null,
                'frequency_type' => $validated['editFrequencyType'],
                'weekdays' => $validated['editWeekdays'] ?? [],
            ]);

            $this->editingHabitId = null;
            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.updated'));
        } catch (ValidationException $e) {
            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first());
            throw $e;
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

    public function deleteHabit(int $habitId, HabitService $habitService): void
    {
        try {
            $habit = Habit::query()->findOrFail($habitId);
            Gate::authorize('delete', $habit);

            $habitService->delete($habit);

            if ($this->editingHabitId === $habitId) {
                $this->editingHabitId = null;
            }

            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.deleted'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(
        HabitService $habitService,
        HabitStreakService $habitStreakService,
        TaskViewService $taskViewService,
    ): View {
        $user = Auth::user();
        $localToday = $taskViewService->userLocalToday($user);
        $habits = $habitService->listActive($user);
        $quota = $habitService->quotaSummary($user);

        $streaks = [];
        $checkedInToday = [];

        foreach ($habits as $habit) {
            $streaks[$habit->id] = $habitStreakService->calculateStreaks($habit, $localToday);
            $checkedInToday[$habit->id] = $habit->logs->contains(
                fn ($log): bool => $log->scheduled_local_date->toDateString() === $localToday
                    && $log->status === HabitLogStatus::Completed
            );
        }

        return view('livewire.habits.habit-workspace', [
            'habits' => $habits,
            'quota' => $quota,
            'streaks' => $streaks,
            'checkedInToday' => $checkedInToday,
            'localToday' => $localToday,
        ]);
    }
}
