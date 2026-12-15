<?php

declare(strict_types=1);

use App\Enums\AiDraftStatus;
use App\Models\AiActionDraft;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ai:expire-drafts', function (): void {
    $expiredCount = AiActionDraft::withoutGlobalScopes()
        ->where('status', AiDraftStatus::Pending)
        ->whereNotNull('expires_at')
        ->where('expires_at', '<=', now())
        ->update(['status' => AiDraftStatus::Expired]);

    $this->info("Expired {$expiredCount} AI action draft(s).");
})->purpose('Mark pending AI action drafts past their expiration time as expired');

Schedule::command('ai:expire-drafts')->hourly()->withoutOverlapping();
