<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\AiUsage;
use App\Models\User;
use Carbon\CarbonImmutable;
use NoDiscard;

class AiQuotaService
{
    /**
     * Get the daily AI quota limit for the given user's current plan.
     */
    public function dailyLimit(User $user): int
    {
        if ($user->isPro()) {
            return (int) config('ourtask.ai.pro_daily_quota', 100);
        }

        return (int) config('ourtask.ai.free_daily_quota', 10);
    }

    /**
     * Get the current reset period (YYYY-MM-DD) in the user's configured timezone.
     */
    public function currentPeriod(User $user): string
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');

        return CarbonImmutable::now($timezone)->toDateString();
    }

    /**
     * Get the next quota reset timestamp in the user's configured timezone.
     */
    public function nextResetAt(User $user): CarbonImmutable
    {
        $timezone = $user->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');

        return CarbonImmutable::now($timezone)->addDay()->startOfDay();
    }

    /**
     * Get total AI units used today by the user.
     */
    public function usedToday(User $user): int
    {
        return (int) AiUsage::query()
            ->where('user_id', $user->id)
            ->where('reset_period', $this->currentPeriod($user))
            ->sum('units_used');
    }

    /**
     * Check whether the user has enough remaining daily AI quota.
     */
    #[NoDiscard]
    public function hasRemainingQuota(User $user, int $units = 1): bool
    {
        return ($this->usedToday($user) + $units) <= $this->dailyLimit($user);
    }

    /**
     * Build a quota summary array for UI and API responses.
     *
     * @return array{used: int, limit: int, remaining: int, reset_period: string, resets_at: string, is_pro: bool}
     */
    public function quotaSummary(User $user): array
    {
        $used = $this->usedToday($user);
        $limit = $this->dailyLimit($user);

        return [
            'used' => $used,
            'limit' => $limit,
            'remaining' => max(0, $limit - $used),
            'reset_period' => $this->currentPeriod($user),
            'resets_at' => $this->nextResetAt($user)->toIso8601String(),
            'is_pro' => $user->isPro(),
        ];
    }

    /**
     * Record successful AI usage after a valid provider response.
     */
    public function recordUsage(
        User $user,
        string $featureKey,
        string $provider,
        string $model,
        int $units = 1,
    ): AiUsage {
        return $user->aiUsages()->create([
            'plan_snapshot' => $user->plan,
            'feature_key' => $featureKey,
            'units_used' => $units,
            'provider' => $provider,
            'model' => $model,
            'reset_period' => $this->currentPeriod($user),
        ]);
    }
}
