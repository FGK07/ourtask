<?php

declare(strict_types=1);

use App\Enums\UserPlan;
use App\Models\User;
use App\Services\Ai\AiQuotaService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('free and pro users receive configured daily AI quota limits', function (): void {
    $service = app(AiQuotaService::class);

    $freeUser = User::factory()->create(['plan' => UserPlan::Free]);
    $proUser = User::factory()->create(['plan' => UserPlan::Pro, 'plan_expires_at' => now()->addMonth()]);

    expect($service->dailyLimit($freeUser))->toBe(10);
    expect($service->dailyLimit($proUser))->toBe(100);
    expect($service->hasRemainingQuota($freeUser))->toBeTrue();
});

test('recording usage reduces remaining daily quota based on user timezone period', function (): void {
    $service = app(AiQuotaService::class);
    $user = User::factory()->create([
        'plan' => UserPlan::Free,
        'timezone' => 'Asia/Jakarta',
    ]);

    $expectedPeriod = CarbonImmutable::now('Asia/Jakarta')->toDateString();

    $usage = $service->recordUsage($user, 'task_assistant', 'gemini', 'gemini-2.5-flash', 10);

    expect($usage->reset_period)->toBe($expectedPeriod);
    expect($service->usedToday($user))->toBe(10);
    expect($service->hasRemainingQuota($user))->toBeFalse();
});
