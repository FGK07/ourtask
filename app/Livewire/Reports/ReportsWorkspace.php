<?php

declare(strict_types=1);

namespace App\Livewire\Reports;

use App\Services\ReportAnalyticsService;
use App\Services\ReportExportService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsWorkspace extends Component
{
    public string $timeframe = 'week';

    public string $activeTab = 'overview';

    public int $periodOffset = 0;

    public string $customStart = '';

    public string $customEnd = '';

    public bool $showCustomRangeModal = false;

    public bool $showUpgradeModal = false;

    public function mount(): void
    {
        $user = Auth::user();
        $timezone = $user?->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($timezone);

        $this->customStart = $now->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
        $this->customEnd = $now->endOfWeek(CarbonImmutable::SUNDAY)->toDateString();
    }

    public function setTimeframe(string $timeframe): void
    {
        if (! in_array($timeframe, ['week', 'month', 'quarter', 'year', 'custom'], true)) {
            return;
        }

        if ($timeframe === 'custom' && ! Auth::user()->isPro()) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: __('ourtask.reports.pro_required'));

            return;
        }

        $this->timeframe = $timeframe;
        $this->periodOffset = 0;
    }

    public function applyCustomRange(): void
    {
        if (! Auth::user()->isPro()) {
            $this->showCustomRangeModal = false;
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: __('ourtask.reports.pro_required'));

            return;
        }

        $this->validate([
            'customStart' => ['required', 'date_format:Y-m-d'],
            'customEnd' => ['required', 'date_format:Y-m-d', 'after_or_equal:customStart'],
        ]);

        $this->timeframe = 'custom';
        $this->periodOffset = 0;
        $this->showCustomRangeModal = false;
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['overview', 'tasks', 'projects', 'habits', 'productivity', 'insights'], true)) {
            return;
        }

        $this->activeTab = $tab;
    }

    public function previousPeriod(): void
    {
        $this->periodOffset--;
    }

    public function nextPeriod(): void
    {
        $this->periodOffset++;
    }

    public function goCurrentPeriod(): void
    {
        $this->periodOffset = 0;
    }

    public function exportCsv(ReportAnalyticsService $analyticsService, ReportExportService $exportService): ?StreamedResponse
    {
        $user = Auth::user();
        if (! $user->isPro()) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: __('ourtask.reports.pro_required'));

            return null;
        }

        $report = $analyticsService->buildReport(
            $user,
            $this->timeframe,
            $this->periodOffset,
            $this->customStart ?: null,
            $this->customEnd ?: null,
        );

        return $exportService->streamCsv($report);
    }

    public function exportPdf(): void
    {
        if (! Auth::user()->isPro()) {
            $this->showUpgradeModal = true;
            $this->dispatch('notify', type: 'error', message: __('ourtask.reports.pro_required'));

            return;
        }

        $this->dispatch('reports-print-pdf');
    }

    public function render(ReportAnalyticsService $analyticsService): View
    {
        $user = Auth::user();
        $report = $analyticsService->buildReport(
            $user,
            $this->timeframe,
            $this->periodOffset,
            $this->customStart ?: null,
            $this->customEnd ?: null,
        );

        return view('livewire.reports.reports-workspace', array_merge($report, [
            'periodLabel' => $report['period_label'],
            'isPro' => $user->isPro(),
        ]));
    }
}
