<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\HabitLogStatus;
use App\Http\Requests\CheckInHabitRequest;
use App\Http\Requests\StoreHabitRequest;
use App\Http\Requests\UpdateHabitRequest;
use App\Http\Resources\HabitResource;
use App\Models\Habit;
use App\Services\HabitService;
use App\Services\HabitStreakService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HabitController extends Controller
{
    public function __construct(
        private readonly HabitService $habitService,
        private readonly HabitStreakService $streakService,
    ) {}

    /**
     * Display active habits with streaks and Freemium quota summary.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Habit::class);

        $user = $request->user();
        $habits = $this->habitService->listActive($user);
        $quota = $this->habitService->quotaSummary($user);
        $localToday = CarbonImmutable::now($user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta'))->toDateString();

        $streaks = [];
        $checkedInToday = [];

        foreach ($habits as $habit) {
            $streaks[$habit->id] = $this->streakService->calculateStreaks($habit, $localToday);
            $checkedInToday[$habit->id] = $habit->logs->contains(
                fn ($log): bool => $log->scheduled_local_date->toDateString() === $localToday
                    && $log->status === HabitLogStatus::Completed
            );
        }

        if ($request->wantsJson()) {
            return response()->json([
                'quota' => $quota,
                'local_today' => $localToday,
                'habits' => HabitResource::collection($habits),
                'streaks' => $streaks,
            ]);
        }

        return view('habits.index', [
            'habits' => $habits,
            'quota' => $quota,
            'streaks' => $streaks,
            'checkedInToday' => $checkedInToday,
            'localToday' => $localToday,
        ]);
    }

    /**
     * Display archived habits.
     */
    public function archived(Request $request): View|JsonResponse
    {
        $this->authorize('viewAny', Habit::class);

        $user = $request->user();
        $habits = $this->habitService->listArchived($user);
        $quota = $this->habitService->quotaSummary($user);

        if ($request->wantsJson()) {
            return response()->json([
                'quota' => $quota,
                'habits' => HabitResource::collection($habits),
            ]);
        }

        return view('habits.archived', [
            'habits' => $habits,
            'quota' => $quota,
        ]);
    }

    /**
     * Store a newly created habit (enforcing Free tier 3-active-habit limit).
     */
    public function store(StoreHabitRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Habit::class);

        $habit = $this->habitService->create($request->user(), $request->validated());

        if ($request->wantsJson()) {
            return (new HabitResource($habit))
                ->response()
                ->setStatusCode(201);
        }

        return redirect()
            ->route('habits.index')
            ->with('status', __('ourtask.habits.created'));
    }

    /**
     * Display habit details, schedule editor, and 30-day calendar history.
     */
    public function show(Request $request, Habit $habit): View|JsonResponse
    {
        $this->authorize('view', $habit);

        $habit->load(['activeSchedule', 'schedules', 'logs']);
        $localToday = CarbonImmutable::now($request->user()->timezone ?: (string) config('app.timezone', 'Asia/Jakarta'))->toDateString();
        $streaks = $this->streakService->calculateStreaks($habit, $localToday);
        $calendar = $this->streakService->getCalendarHistory($habit, 30, $localToday);

        if ($request->wantsJson()) {
            return response()->json([
                'habit' => new HabitResource($habit),
                'streaks' => $streaks,
                'calendar' => $calendar,
            ]);
        }

        return view('habits.show', [
            'habit' => $habit,
            'streaks' => $streaks,
            'calendar' => $calendar,
            'localToday' => $localToday,
        ]);
    }

    /**
     * Update the habit details and/or forward-effective schedule.
     */
    public function update(UpdateHabitRequest $request, Habit $habit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $habit);

        $updated = $this->habitService->update($habit, $request->validated());

        if ($request->wantsJson()) {
            return (new HabitResource($updated))->response();
        }

        return redirect()
            ->back()
            ->with('status', __('ourtask.habits.updated'));
    }

    /**
     * Idempotently check in on the habit for a local date.
     */
    public function checkIn(CheckInHabitRequest $request, Habit $habit): RedirectResponse|JsonResponse
    {
        $this->authorize('checkIn', $habit);

        $validated = $request->validated();
        $status = isset($validated['status'])
            ? HabitLogStatus::from((string) $validated['status'])
            : HabitLogStatus::Completed;

        $log = $this->streakService->checkIn(
            $habit,
            $request->user(),
            $validated['scheduled_local_date'] ?? null,
            $status,
        );

        if ($request->wantsJson()) {
            return response()->json([
                'log' => [
                    'id' => $log->id,
                    'habit_id' => $log->habit_id,
                    'scheduled_local_date' => $log->scheduled_local_date->toDateString(),
                    'status' => $log->status->value,
                ],
                'streaks' => $this->streakService->calculateStreaks($habit->refresh()),
            ]);
        }

        return redirect()
            ->back()
            ->with('status', __('ourtask.habits.checked_in'));
    }

    /**
     * Archive the specified habit.
     */
    public function archive(Request $request, Habit $habit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $habit);

        $archived = $this->habitService->archive($habit);

        if ($request->wantsJson()) {
            return (new HabitResource($archived))->response();
        }

        return redirect()
            ->route('habits.archived')
            ->with('status', __('ourtask.habits.archived_notice'));
    }

    /**
     * Unarchive the specified habit (enforcing Free tier active limit).
     */
    public function unarchive(Request $request, Habit $habit): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $habit);

        $active = $this->habitService->unarchive($habit);

        if ($request->wantsJson()) {
            return (new HabitResource($active))->response();
        }

        return redirect()
            ->route('habits.index')
            ->with('status', __('ourtask.habits.unarchived_notice'));
    }

    /**
     * Delete the specified habit.
     */
    public function destroy(Request $request, Habit $habit): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $habit);

        $this->habitService->delete($habit);

        if ($request->wantsJson()) {
            return response()->json(['message' => __('ourtask.habits.deleted')]);
        }

        return redirect()
            ->route('habits.index')
            ->with('status', __('ourtask.habits.deleted'));
    }
}
