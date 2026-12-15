<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HabitFrequencyType;
use App\Enums\HabitStatus;
use App\Models\Habit;
use App\Models\HabitSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use NoDiscard;

class HabitService
{
    public const int FREE_ACTIVE_HABIT_LIMIT = 3;

    /**
     * List active habits for the user with their active schedule and logs.
     *
     * @return Collection<int, Habit>
     */
    public function listActive(User $user): Collection
    {
        return Habit::query()
            ->where('user_id', $user->id)
            ->where('status', HabitStatus::Active)
            ->with(['activeSchedule', 'schedules', 'logs'])
            ->orderBy('created_at')
            ->get();
    }

    /**
     * List archived habits for the user.
     *
     * @return Collection<int, Habit>
     */
    public function listArchived(User $user): Collection
    {
        return Habit::query()
            ->where('user_id', $user->id)
            ->where('status', HabitStatus::Archived)
            ->with(['activeSchedule', 'logs'])
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * Check whether the user is allowed to create or unarchive an active habit.
     */
    #[NoDiscard]
    public function canActivateHabit(User $user): bool
    {
        if ($user->isPro()) {
            return true;
        }

        $activeCount = Habit::query()
            ->where('user_id', $user->id)
            ->where('status', HabitStatus::Active)
            ->count();

        return $activeCount < self::FREE_ACTIVE_HABIT_LIMIT;
    }

    /**
     * Return Freemium quota summary for the UI.
     *
     * @return array{used: int, limit: int|null, is_pro: bool, can_create: bool}
     */
    public function quotaSummary(User $user): array
    {
        $used = Habit::query()
            ->where('user_id', $user->id)
            ->where('status', HabitStatus::Active)
            ->count();

        $isPro = $user->isPro();

        return [
            'used' => $used,
            'limit' => $isPro ? null : self::FREE_ACTIVE_HABIT_LIMIT,
            'is_pro' => $isPro,
            'can_create' => $isPro || $used < self::FREE_ACTIVE_HABIT_LIMIT,
        ];
    }

    /**
     * Create a new habit and its initial schedule inside a transaction.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function create(User $user, array $data): Habit
    {
        return DB::transaction(function () use ($user, $data): Habit {
            if (! $this->canActivateHabit($user)) {
                throw new AuthorizationException(__('ourtask.habits.free_limit_reached'));
            }

            $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
            $startDate = $data['start_date'] ?? CarbonImmutable::now($timezone)->toDateString();

            $habit = $user->habits()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => HabitStatus::Active,
                'start_date' => $startDate,
                'timezone_context' => $timezone,
            ]);

            $frequencyType = $data['frequency_type'] instanceof HabitFrequencyType
                ? $data['frequency_type']
                : HabitFrequencyType::from((string) $data['frequency_type']);

            $habit->schedules()->create([
                'frequency_type' => $frequencyType,
                'weekdays' => $frequencyType === HabitFrequencyType::Weekdays
                    ? array_values(array_map('intval', $data['weekdays'] ?? []))
                    : null,
                'effective_from' => $startDate,
                'effective_until' => null,
            ]);

            return $habit->load(['activeSchedule', 'schedules']);
        });
    }

    /**
     * Update a habit's details and optionally its forward schedule.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Habit $habit, array $data): Habit
    {
        return DB::transaction(function () use ($habit, $data): Habit {
            $habit->fill([
                'name' => $data['name'] ?? $habit->name,
                'description' => array_key_exists('description', $data) ? $data['description'] : $habit->description,
            ]);
            $habit->save();

            if (array_key_exists('frequency_type', $data)) {
                $this->updateSchedule($habit, $data);
            }

            return $habit->refresh()->load(['activeSchedule', 'schedules']);
        });
    }

    /**
     * Close the previous schedule and create a new forward-effective schedule without altering past logs.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSchedule(Habit $habit, array $data): HabitSchedule
    {
        return DB::transaction(function () use ($habit, $data): HabitSchedule {
            $timezone = $habit->timezone_context ?: (string) config('app.timezone', 'Asia/Jakarta');
            $effectiveFrom = CarbonImmutable::parse(
                (string) ($data['effective_from'] ?? CarbonImmutable::now($timezone)->toDateString())
            );

            $frequencyType = $data['frequency_type'] instanceof HabitFrequencyType
                ? $data['frequency_type']
                : HabitFrequencyType::from((string) $data['frequency_type']);

            $weekdays = $frequencyType === HabitFrequencyType::Weekdays
                ? array_values(array_map('intval', $data['weekdays'] ?? []))
                : null;

            $sameDaySchedule = $habit->schedules()
                ->whereDate('effective_from', $effectiveFrom->toDateString())
                ->first();

            if ($sameDaySchedule !== null) {
                $sameDaySchedule->update([
                    'frequency_type' => $frequencyType,
                    'weekdays' => $weekdays,
                    'effective_until' => null,
                ]);

                return $sameDaySchedule->refresh();
            }

            $habit->schedules()
                ->whereNull('effective_until')
                ->whereDate('effective_from', '<', $effectiveFrom->toDateString())
                ->update([
                    'effective_until' => $effectiveFrom->subDay()->toDateString(),
                ]);

            return $habit->schedules()->create([
                'frequency_type' => $frequencyType,
                'weekdays' => $weekdays,
                'effective_from' => $effectiveFrom->toDateString(),
                'effective_until' => null,
            ]);
        });
    }

    /**
     * Archive a habit (frees up an active slot for Free users).
     */
    public function archive(Habit $habit): Habit
    {
        $habit->status = HabitStatus::Archived;
        $habit->save();

        return $habit->refresh();
    }

    /**
     * Unarchive a habit while enforcing the Free tier active habit limit inside a transaction.
     *
     * @throws AuthorizationException
     */
    public function unarchive(Habit $habit): Habit
    {
        return DB::transaction(function () use ($habit): Habit {
            if (! $this->canActivateHabit($habit->user)) {
                throw new AuthorizationException(__('ourtask.habits.free_limit_reached'));
            }

            $habit->status = HabitStatus::Active;
            $habit->save();

            return $habit->refresh();
        });
    }

    /**
     * Delete a habit and its associated schedules and logs.
     */
    public function delete(Habit $habit): void
    {
        DB::transaction(function () use ($habit): void {
            $habit->delete();
        });
    }
}
