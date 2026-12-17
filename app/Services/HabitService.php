<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HabitCategory;
use App\Enums\HabitFrequency;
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
            ->where('is_archived', false)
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
            ->where(function ($query): void {
                $query->where('status', HabitStatus::Archived)
                    ->orWhere('is_archived', true);
            })
            ->with(['activeSchedule', 'schedules', 'logs'])
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * List habits filtered by status, category, frequency, and search query.
     *
     * @param  array{status?: string, category?: string, frequency?: string, search?: string}  $filters
     * @return \Illuminate\Support\Collection<int, Habit>
     */
    public function listFiltered(User $user, array $filters = []): \Illuminate\Support\Collection
    {
        $habits = Habit::query()
            ->where('user_id', $user->id)
            ->with(['activeSchedule', 'schedules', 'logs'])
            ->orderBy('created_at')
            ->get();

        $status = $filters['status'] ?? 'active';
        if ($status === 'active') {
            $habits = $habits->filter(fn (Habit $h): bool => ! $h->isArchived());
        } elseif ($status === 'archived') {
            $habits = $habits->filter(fn (Habit $h): bool => $h->isArchived());
        }

        $category = $filters['category'] ?? 'all';
        if ($category !== 'all') {
            $habits = $habits->filter(
                fn (Habit $h): bool => ($h->category?->value ?? HabitCategory::PersonalGrowth->value) === $category
            );
        }

        $frequency = $filters['frequency'] ?? 'all';
        if ($frequency !== 'all') {
            $habits = $habits->filter(function (Habit $h) use ($frequency): bool {
                $effectiveFreq = $h->activeSchedule?->frequency_type?->value
                    ?? $h->frequency?->value
                    ?? HabitFrequency::Daily->value;

                return $effectiveFreq === $frequency;
            });
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $habits = $habits->filter(
                fn (Habit $h): bool => str_contains(mb_strtolower($h->name), $needle)
                    || str_contains(mb_strtolower((string) $h->description), $needle)
            );
        }

        return $habits->values();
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
            ->where('is_archived', false)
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
            ->where('is_archived', false)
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

            $rawFrequency = $data['frequency'] ?? $data['frequency_type'] ?? HabitFrequency::Daily->value;
            $frequency = $rawFrequency instanceof HabitFrequency
                ? $rawFrequency
                : ($rawFrequency instanceof HabitFrequencyType
                    ? HabitFrequency::from($rawFrequency->value)
                    : HabitFrequency::from((string) $rawFrequency));

            $frequencyType = HabitFrequencyType::from($frequency->value);

            $rawDays = $data['schedule_days'] ?? $data['weekdays'] ?? null;
            $scheduleDays = $frequency === HabitFrequency::Daily
                ? null
                : array_values(array_map('intval', is_array($rawDays) && $rawDays !== [] ? $rawDays : ($frequency === HabitFrequency::Weekdays ? [1, 2, 3, 4, 5] : [])));

            $category = isset($data['category'])
                ? ($data['category'] instanceof HabitCategory ? $data['category'] : HabitCategory::from((string) $data['category']))
                : HabitCategory::PersonalGrowth;

            $habit = $user->habits()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'category' => $category,
                'frequency' => $frequency,
                'schedule_days' => $scheduleDays,
                'target_value' => $data['target_value'] ?? 1,
                'target_unit' => $data['target_unit'] ?? null,
                'status' => HabitStatus::Active,
                'start_date' => $startDate,
                'timezone_context' => $timezone,
                'reminder_time' => $data['reminder_time'] ?? null,
                'reminder_enabled' => (bool) ($data['reminder_enabled'] ?? false),
                'icon' => $data['icon'] ?? 'check_circle',
                'color' => $data['color'] ?? '#7655D9',
                'notes' => $data['notes'] ?? null,
                'current_streak' => 0,
                'best_streak' => 0,
                'is_archived' => false,
                'archived_at' => null,
            ]);

            $habit->schedules()->create([
                'frequency_type' => $frequencyType,
                'weekdays' => $scheduleDays,
                'effective_from' => $startDate,
                'effective_until' => null,
            ]);

            return $habit->load(['activeSchedule', 'schedules']);
        });
    }

    /**
     * Alias for create().
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     */
    public function createHabit(User $user, array $data): Habit
    {
        return $this->create($user, $data);
    }

    /**
     * Update a habit's details and optionally its forward schedule without altering past logs.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Habit $habit, array $data): Habit
    {
        return DB::transaction(function () use ($habit, $data): Habit {
            $category = array_key_exists('category', $data) && $data['category'] !== null
                ? ($data['category'] instanceof HabitCategory ? $data['category'] : HabitCategory::from((string) $data['category']))
                : $habit->category;

            $habit->fill([
                'name' => $data['name'] ?? $habit->name,
                'description' => array_key_exists('description', $data) ? $data['description'] : $habit->description,
                'category' => $category,
                'target_value' => array_key_exists('target_value', $data) ? ($data['target_value'] ?? 1) : $habit->target_value,
                'target_unit' => array_key_exists('target_unit', $data) ? $data['target_unit'] : $habit->target_unit,
                'reminder_time' => array_key_exists('reminder_time', $data) ? $data['reminder_time'] : $habit->reminder_time,
                'reminder_enabled' => array_key_exists('reminder_enabled', $data) ? (bool) $data['reminder_enabled'] : $habit->reminder_enabled,
                'icon' => array_key_exists('icon', $data) ? $data['icon'] : $habit->icon,
                'color' => $data['color'] ?? $habit->color,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $habit->notes,
            ]);
            $habit->save();

            if (array_key_exists('frequency_type', $data) || array_key_exists('frequency', $data)) {
                $this->updateSchedule($habit, $data);
            }

            return $habit->refresh()->load(['activeSchedule', 'schedules']);
        });
    }

    /**
     * Alias for update().
     *
     * @param  array<string, mixed>  $data
     */
    public function updateHabit(Habit $habit, array $data): Habit
    {
        return $this->update($habit, $data);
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

            $rawFreq = $data['frequency'] ?? $data['frequency_type'] ?? HabitFrequencyType::Daily->value;
            $frequencyType = $rawFreq instanceof HabitFrequencyType
                ? $rawFreq
                : ($rawFreq instanceof HabitFrequency
                    ? HabitFrequencyType::from($rawFreq->value)
                    : HabitFrequencyType::from((string) $rawFreq));

            $rawDays = $data['schedule_days'] ?? $data['weekdays'] ?? null;
            $weekdays = $frequencyType === HabitFrequencyType::Daily
                ? null
                : array_values(array_map('intval', is_array($rawDays) ? $rawDays : []));

            $habit->frequency = HabitFrequency::from($frequencyType->value);
            $habit->schedule_days = $weekdays;
            $habit->save();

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
     * Archive a habit (frees up an active slot for Free users while retaining history).
     */
    public function archive(Habit $habit): Habit
    {
        $habit->status = HabitStatus::Archived;
        $habit->is_archived = true;
        $habit->archived_at = now();
        $habit->save();

        return $habit->refresh();
    }

    /**
     * Alias for archive().
     */
    public function archiveHabit(Habit $habit): Habit
    {
        return $this->archive($habit);
    }

    /**
     * Unarchive a habit while enforcing the Free tier active habit limit inside a transaction.
     *
     * @throws AuthorizationException
     */
    public function unarchive(Habit $habit): Habit
    {
        return DB::transaction(function () use ($habit): Habit {
            $owner = $habit->user ?? User::query()->findOrFail($habit->user_id);

            if (! $this->canActivateHabit($owner)) {
                throw new AuthorizationException(__('ourtask.habits.free_limit_reached'));
            }

            $habit->status = HabitStatus::Active;
            $habit->is_archived = false;
            $habit->archived_at = null;
            $habit->save();

            return $habit->refresh();
        });
    }

    /**
     * Alias for unarchive().
     *
     * @throws AuthorizationException
     */
    public function unarchiveHabit(Habit $habit): Habit
    {
        return $this->unarchive($habit);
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

    /**
     * Alias for delete().
     */
    public function deleteHabit(Habit $habit): void
    {
        $this->delete($habit);
    }
}
