<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Models\Habit;
use App\Models\Task;
use App\Services\DashboardService;
use App\Services\HabitStreakService;
use App\Services\TaskService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class DashboardInteractive extends Component
{
    #[On('task-created')]
    public function refreshDashboard(): void
    {
        // Re-render triggered automatically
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

            $habitStreakService->checkIn($habit, Auth::user());
            $this->dispatch('notify', type: 'success', message: __('ourtask.habits.checked_in'));
        } catch (Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render(DashboardService $dashboardService): View
    {
        $data = $dashboardService->getDashboardData(Auth::user());

        return view('livewire.dashboard.dashboard-interactive', $data);
    }
}
