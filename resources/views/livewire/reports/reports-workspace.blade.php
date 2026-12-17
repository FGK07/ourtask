<div
    x-data="{ exportOpen: false, showFormulaTooltip: false }"
    x-on:reports-print-pdf.window="window.print()"
    class="flex flex-col gap-6"
>
    {{-- Page Header & Toolbar (Stitch Reference + Export & Custom Range) --}}
    <header class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex flex-col gap-1 min-w-0">
            <div class="flex items-center gap-2.5">
                <svg class="w-7 h-7 text-[#7655D9] dark:text-dark-primary shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M18.375 2.25c-1.035 0-1.875.84-1.875 1.875v15.75c0 1.035.84 1.875 1.875 1.875h.75c1.035 0 1.875-.84 1.875-1.875V4.125c0-1.036-.84-1.875-1.875-1.875h-.75ZM9.75 8.625c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-.75a1.875 1.875 0 0 1-1.875-1.875V8.625ZM3 13.125c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v6.75c0 1.035-.84 1.875-1.875 1.875h-.75A1.875 1.875 0 0 1 3 19.875v-6.75Z" />
                </svg>
                <h1 class="font-headline text-2xl sm:text-headline-lg text-light-on-surface dark:text-dark-on-surface leading-none">
                    {{ __('ourtask.reports.title') }}
                </h1>
            </div>
            <p class="font-body text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                {{ __('ourtask.reports.subtitle') }}
            </p>
        </div>

        {{-- Right Controls: Timeframe Pills, Date Navigator, Custom Range & Export --}}
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5 w-full lg:w-auto print:hidden">
            <div class="w-full sm:w-auto bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-1 flex items-center justify-between sm:justify-start gap-1" role="group" aria-label="Timeframe">
                @foreach(['week', 'month', 'quarter', 'year'] as $tf)
                    <button type="button"
                            wire:click="setTimeframe('{{ $tf }}')"
                            class="flex-1 sm:flex-initial px-2 sm:px-3 py-1.5 rounded-lg text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-1 whitespace-nowrap shrink-0 {{ $timeframe === $tf ? 'btn-primary-gradient' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface' }}">
                        <span>{{ __('ourtask.reports.timeframes.'.$tf) }}</span>
                        @if(! $isPro && in_array($tf, ['quarter', 'year'], true))
                            <span class="text-[9px] sm:text-[10px] px-1 py-0.5 leading-none font-bold opacity-75 whitespace-nowrap shrink-0">PRO</span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Date Navigator & Export (Full-width single row on mobile) --}}
            <div class="flex items-center gap-2 w-full sm:w-auto">
                {{-- Period Navigator + Custom Date Range --}}
                <div class="flex-1 min-w-0 h-10 px-2 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border flex items-center justify-between gap-1 text-xs sm:text-sm font-semibold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                    <button type="button" wire:click="previousPeriod" aria-label="{{ __('ourtask.calendar.prev') }}"
                            class="p-1.5 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>
                    <button type="button" wire:click="$set('showCustomRangeModal', true)"
                            class="min-w-0 inline-flex items-center justify-center gap-1.5 px-2 py-1 rounded-lg hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition">
                        <x-icon name="calendar_today" class="w-3.5 h-3.5 text-[#7655D9] shrink-0" />
                        <span class="truncate text-xs sm:text-sm">{{ $periodLabel }}</span>
                    </button>
                    <button type="button" wire:click="nextPeriod" aria-label="{{ __('ourtask.calendar.next') }}"
                            class="p-1.5 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                </div>

                {{-- Export Dropdown Button --}}
                <div class="relative shrink-0">
                    <button type="button"
                            @click="exportOpen = !exportOpen"
                            @click.outside="exportOpen = false"
                            class="h-10 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border inline-flex items-center gap-1.5 text-xs font-semibold text-light-on-surface dark:text-dark-on-surface hover:border-[#B69BFF] transition">
                        <svg class="w-4 h-4 text-[#7655D9] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>{{ __('ourtask.reports.export') }}</span>
                        @if(! $isPro)
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9]">PRO</span>
                        @endif
                    </button>

                    <div x-cloak x-show="exportOpen" x-transition
                         class="absolute right-0 mt-2 origin-top-right z-50 w-48 max-w-[calc(100vw-2rem)] rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-lg p-1.5 space-y-0.5">
                        <button type="button" wire:click="exportCsv" @click="exportOpen = false"
                                class="w-full text-left px-3 py-2 rounded-lg text-xs font-medium hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle flex items-center justify-between">
                            <span>{{ __('ourtask.reports.export_csv') }}</span>
                            @if(! $isPro) <span class="text-[9px] font-bold text-[#7655D9]">PRO</span> @endif
                        </button>
                        <button type="button" wire:click="exportPdf" @click="exportOpen = false"
                                class="w-full text-left px-3 py-2 rounded-lg text-xs font-medium hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle flex items-center justify-between">
                            <span>{{ __('ourtask.reports.export_pdf') }}</span>
                            @if(! $isPro) <span class="text-[9px] font-bold text-[#7655D9]">PRO</span> @endif
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- 6 Sub-navigation Category Tabs (No visible scrollbar on mobile) --}}
    <nav aria-label="Report categories" class="flex overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden items-center gap-1.5 px-0.5 pb-1 whitespace-nowrap print:hidden">
        @foreach(['overview', 'tasks', 'projects', 'habits', 'productivity', 'insights'] as $tabKey)
            <button type="button"
                    wire:click="setTab('{{ $tabKey }}')"
                    class="px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === $tabKey ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface' }}">
                {{ __('ourtask.reports.tabs.'.$tabKey) }}
            </button>
        @endforeach
    </nav>

    <div wire:loading.class="opacity-70" wire:target="setTimeframe,setTab,previousPeriod,nextPeriod,applyCustomRange" class="space-y-6 transition-opacity duration-150">
        {{-- 4 KPI Cards (Grid 2x2 on Mobile, 4 on Desktop — Stitch Design) --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 items-stretch">
            {{-- KPI 1: Tasks Completed --}}
            <article class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3">
                <div class="flex items-center justify-between sm:block shrink-0">
                    <span class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-violet-50 dark:bg-violet-950/40 text-[#7655D9] dark:text-[#9675F2] flex items-center justify-center" aria-hidden="true">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <span class="sm:hidden text-xs font-bold text-[#25B987] tabular-nums">{{ $taskCompletionRate }}%</span>
                </div>
                <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                        {{ __('ourtask.reports.kpi.tasks_completed') }}
                    </span>
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                            {{ $completedTasks }} / {{ $totalTasks }}
                        </span>
                        <span class="hidden sm:inline text-sm font-bold text-[#25B987] tabular-nums shrink-0">
                            {{ $taskCompletionRate }}%
                        </span>
                    </div>
                    <span class="text-[11px] font-semibold tabular-nums {{ $taskRateDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $taskRateDelta >= 0 ? '↑ +' : '↓ ' }}{{ $taskRateDelta }}%
                    </span>
                </div>
            </article>

            {{-- KPI 2: Active Projects --}}
            <article class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3">
                <div class="flex items-center justify-between sm:block shrink-0">
                    <span class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-violet-50 dark:bg-violet-950/40 text-[#7655D9] dark:text-[#9675F2] flex items-center justify-center" aria-hidden="true">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M19.5 21a3 3 0 0 0 3-3v-4.5a3 3 0 0 0-3-3h-15a3 3 0 0 0-3 3V18a3 3 0 0 0 3 3h15ZM1.5 10.146V6a3 3 0 0 1 3-3h5.379a2.25 2.25 0 0 1 1.59.659l2.122 2.121c.14.141.331.22.53.22H19.5a3 3 0 0 1 3 3v1.146A4.483 4.483 0 0 0 19.5 9h-15a4.483 4.483 0 0 0-3 1.146Z" />
                        </svg>
                    </span>
                    <span class="sm:hidden text-xs font-bold text-[#25B987] tabular-nums">{{ $avgProjectProgress }}%</span>
                </div>
                <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                        {{ __('ourtask.reports.kpi.active_projects') }}
                    </span>
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                            {{ $activeProjectsCount }}
                        </span>
                        <span class="hidden sm:inline text-sm font-bold text-[#25B987] tabular-nums shrink-0">
                            {{ $avgProjectProgress }}%
                        </span>
                    </div>
                    <span class="text-[11px] font-medium {{ $overdueProjectsCount > 0 ? 'text-[#E05260]' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        {{ $overdueProjectsCount > 0 ? __('ourtask.reports.overdue_count', ['count' => $overdueProjectsCount]) : '→ '.__('ourtask.reports.on_track') }}
                    </span>
                </div>
            </article>

            {{-- KPI 3: Habit Consistency --}}
            <article class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3">
                <div class="flex items-center justify-between sm:block shrink-0">
                    <span class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-violet-50 dark:bg-violet-950/40 text-[#7655D9] dark:text-[#9675F2] flex items-center justify-center" aria-hidden="true">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M4.755 10.059a7.5 7.5 0 0 1 12.548-3.364l1.903 1.903h-3.183a.75.75 0 1 0 0 1.5h4.992a.75.75 0 0 0 .75-.75V4.356a.75.75 0 0 0-1.5 0v3.18l-1.9-1.9A9 9 0 0 0 3.306 9.67a.75.75 0 1 0 1.45.388Zm15.408 3.352a.75.75 0 0 0-.919.53 7.5 7.5 0 0 1-12.548 3.364l-1.902-1.903h3.183a.75.75 0 0 0 0-1.5H2.984a.75.75 0 0 0-.75.75v4.992a.75.75 0 0 0 1.5 0v-3.18l1.9 1.9a9 9 0 0 0 15.059-4.035.75.75 0 0 0-.53-.918Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                        {{ __('ourtask.reports.kpi.habit_consistency') }}
                    </span>
                    <span class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $habitConsistency }}%
                    </span>
                    <span class="text-[11px] font-semibold tabular-nums {{ $habitRateDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $habitRateDelta >= 0 ? '↑ +' : '↓ ' }}{{ $habitRateDelta }}%
                    </span>
                </div>
            </article>

            {{-- KPI 4: Productivity Score (Transparent Formula) --}}
            <article class="relative h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3">
                <div class="flex items-center justify-between sm:block shrink-0">
                    <span class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-500 flex items-center justify-center" aria-hidden="true">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="currentColor">
                            <path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <button type="button"
                            @click="showFormulaTooltip = !showFormulaTooltip"
                            @click.outside="showFormulaTooltip = false"
                            aria-label="{{ __('ourtask.reports.score_formula_label') }}"
                            class="sm:hidden text-light-on-surface-muted hover:text-[#7655D9] text-xs font-bold">
                        ⓘ
                    </button>
                </div>
                <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                            {{ __('ourtask.reports.kpi.productivity_score') }}
                        </span>
                        <button type="button"
                                @click="showFormulaTooltip = !showFormulaTooltip"
                                @click.outside="showFormulaTooltip = false"
                                aria-label="{{ __('ourtask.reports.score_formula_label') }}"
                                class="hidden sm:inline text-light-on-surface-muted hover:text-[#7655D9] text-xs font-bold shrink-0">
                            ⓘ
                        </button>
                    </div>
                    <span class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $productivityScore }}<span class="text-xs font-medium text-light-on-surface-muted"> / 100</span>
                    </span>
                    <span class="text-[11px] font-semibold tabular-nums {{ $scoreDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $scoreDelta >= 0 ? '↑ +' : '↓ ' }}{{ $scoreDelta }} {{ __('ourtask.reports.kpi.points') }}
                    </span>
                </div>

                <div x-cloak x-show="showFormulaTooltip" x-transition
                     class="absolute right-2 top-11 z-30 w-60 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-lg p-3 text-[11px] text-light-on-surface dark:text-dark-on-surface space-y-1">
                    <p class="font-bold text-[#7655D9]">{{ __('ourtask.reports.score_formula_label') }}</p>
                    <p>{{ __('ourtask.reports.score_formula_desc', [
                        'task_w' => $scoreBreakdown['task_weight'],
                        'habit_w' => $scoreBreakdown['habit_weight'],
                        'project_w' => $scoreBreakdown['project_weight'],
                    ]) }}</p>
                </div>
            </article>
        </section>

        {{-- TAB: OVERVIEW --}}
        @if($activeTab === 'overview')
            {{-- Middle Charts Row (Stitch 8/12 + 4/12 Asymmetric Grid) --}}
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                {{-- Left: Period Productivity Combo Chart (Grouped Bars + Line Overlay) --}}
                <article x-data="{ activeBar: null }" class="lg:col-span-8 rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col gap-4">
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.reports.charts.weekly_productivity') }}
                            </h2>
                            <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ __('ourtask.reports.charts.weekly_productivity_sub') }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-sm bg-[#25B987]"></span>
                                {{ __('ourtask.reports.charts.completed') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-sm bg-[#EDE9FE] dark:bg-[#30205F]"></span>
                                {{ __('ourtask.reports.charts.total') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-3 h-0.5 bg-[#7655D9]"></span>
                                {{ __('ourtask.reports.charts.completion_rate') }}
                            </span>
                        </div>
                    </header>

                    @php
                        $maxTotal = max(1, (int) collect($periodChart)->max('total'));
                        $yMax = max(4, (int) (ceil($maxTotal / 4) * 4));
                        $yTicks = [$yMax, (int) ($yMax * 0.75), (int) ($yMax * 0.5), (int) ($yMax * 0.25), 0];
                        $colCount = max(1, count($periodChart));
                        $svgW = max(448, $colCount * 64);
                        $colStep = $svgW / $colCount;
                        $svgH = 172;
                        $padTop = 12;
                        $padBottom = 2;
                        $plotH = $svgH - $padTop - $padBottom;
                        $barW = $colCount <= 4 ? 14 : ($colCount <= 7 ? 13 : 11);
                        $barGap = 4;

                        $chartNodes = collect($periodChart)->values()->map(function (array $pt, int $idx) use ($colStep, $svgH, $padTop, $padBottom, $plotH, $yMax, $barW, $barGap): array {
                            $cx = round(($idx * $colStep) + ($colStep / 2), 2);
                            $compH = (int) round(($pt['completed'] / $yMax) * $plotH);
                            $totalH = (int) round(($pt['total'] / $yMax) * $plotH);
                            $compY = ($svgH - $padBottom) - $compH;
                            $totalY = ($svgH - $padBottom) - $totalH;
                            $compX = round($cx - $barW - ($barGap / 2), 2);
                            $totalX = round($cx + ($barGap / 2), 2);
                            $lineY = (int) round(($svgH - $padBottom) - (($pt['rate'] / 100) * ($plotH - 8)) - 4);

                            return [
                                'cx' => $cx,
                                'lineY' => $lineY,
                                'compX' => $compX,
                                'compY' => $compY,
                                'compH' => $compH,
                                'totalX' => $totalX,
                                'totalY' => $totalY,
                                'totalH' => $totalH,
                                'pt' => $pt,
                            ];
                        });
                        $polylinePoints = $chartNodes->map(fn (array $n): string => $n['cx'].','.$n['lineY'])->implode(' ');
                    @endphp

                    <div class="relative flex gap-2.5 pt-2">
                        {{-- Y-Axis Labels --}}
                        <div class="flex flex-col justify-between text-right pr-1 pb-6 shrink-0">
                            @foreach($yTicks as $tick)
                                <span class="text-[10px] sm:text-[11px] font-medium text-light-on-surface-muted tabular-nums leading-none">{{ $tick }}</span>
                            @endforeach
                        </div>

                        {{-- Scrollable Plot + X-Axis (no visible scrollbar) --}}
                        <div class="flex-1 min-w-0 overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                            <div class="{{ $colCount > 5 ? 'min-w-[420px] sm:min-w-0 sm:w-full' : 'w-full' }} relative flex flex-col gap-2">
                                {{-- Floating Interactive Tooltip --}}
                                @foreach($periodChart as $idx => $pt)
                                    <div x-cloak
                                         x-show="activeBar === {{ $idx }}"
                                         x-transition.opacity.duration.150ms
                                         class="pointer-events-none absolute z-20 top-0 bg-light-surface dark:bg-dark-surface-elevated border border-light-border dark:border-dark-border rounded-xl px-3 py-2 shadow-md text-[11px] min-w-[148px]"
                                         style="left: clamp(4px, {{ (int) round((($idx + 0.5) / $colCount) * 100) }}%, calc(100% - 156px)); transform: translateX(-15%);">
                                        <p class="font-bold text-light-on-surface dark:text-dark-on-surface mb-1">{{ $pt['label'] }}</p>
                                        <p class="flex items-center gap-1.5 text-light-on-surface dark:text-dark-on-surface tabular-nums">
                                            <span class="w-2 h-2 rounded-full bg-[#25B987]"></span>
                                            {{ __('ourtask.reports.charts.completed') }}: <span class="font-semibold">{{ $pt['completed'] }}</span>
                                        </p>
                                        <p class="flex items-center gap-1.5 text-light-on-surface-muted tabular-nums">
                                            <span class="w-2 h-2 rounded-sm bg-[#EDE9FE] border border-light-border"></span>
                                            {{ __('ourtask.reports.charts.total') }}: <span class="font-semibold">{{ $pt['total'] }}</span>
                                        </p>
                                        <p class="flex items-center gap-1.5 text-[#7655D9] dark:text-[#D4C5FF] font-semibold tabular-nums mt-0.5">
                                            <span class="w-2 h-2 rounded-full bg-[#7655D9]"></span>
                                            {{ $pt['rate'] }}%
                                        </p>
                                    </div>
                                @endforeach

                                {{-- Proportional Combo SVG (Grid + Grouped Bars + Line + Nodes) --}}
                                <div class="relative border-b border-light-border dark:border-dark-border max-h-[210px] sm:max-h-[260px]">
                                    <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}"
                                         preserveAspectRatio="xMidYMid meet"
                                         class="w-full h-auto max-h-[210px] sm:max-h-[260px] block"
                                         aria-hidden="true">
                                        {{-- Horizontal Grid Lines --}}
                                        @foreach([0, 0.25, 0.5, 0.75, 1] as $step)
                                            @php $gy = round($padTop + ($plotH * $step), 2); @endphp
                                            <line x1="0" y1="{{ $gy }}" x2="{{ $svgW }}" y2="{{ $gy }}" stroke="currentColor" class="text-slate-100 dark:text-dark-border/30" stroke-width="1" />
                                        @endforeach

                                        {{-- Grouped Bars --}}
                                        @foreach($chartNodes as $n)
                                            @if($n['compH'] > 0)
                                                <rect x="{{ $n['compX'] }}" y="{{ $n['compY'] }}" width="{{ $barW }}" height="{{ $n['compH'] }}" rx="3" fill="#25B987" />
                                            @endif
                                            @if($n['totalH'] > 0)
                                                <rect x="{{ $n['totalX'] }}" y="{{ $n['totalY'] }}" width="{{ $barW }}" height="{{ $n['totalH'] }}" rx="3" class="fill-[#EDE9FE] dark:fill-[#30205F]" />
                                            @endif
                                        @endforeach

                                        {{-- Trend Polyline + Circular Nodes --}}
                                        @if($chartNodes->count() > 1)
                                            <polyline fill="none" stroke="#7655D9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" points="{{ $polylinePoints }}" />
                                        @endif
                                        @foreach($chartNodes as $n)
                                            <circle cx="{{ $n['cx'] }}" cy="{{ $n['lineY'] }}" r="3.8" fill="#7655D9" stroke="#FFFFFF" stroke-width="1.5" />
                                        @endforeach
                                    </svg>

                                    {{-- Interactive Hover/Click Hit Targets --}}
                                    <div class="absolute inset-0 grid" style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));">
                                        @foreach($periodChart as $idx => $pt)
                                            <button type="button"
                                                    aria-label="{{ $pt['label'] }}: {{ $pt['completed'] }}/{{ $pt['total'] }} ({{ $pt['rate'] }}%)"
                                                    @mouseenter="activeBar = {{ $idx }}"
                                                    @mouseleave="activeBar = null"
                                                    @click="activeBar = (activeBar === {{ $idx }} ? null : {{ $idx }})"
                                                    :class="activeBar === {{ $idx }} ? 'bg-[#7655D9]/10' : ''"
                                                    class="h-full rounded-t-lg transition-colors focus:outline-none"></button>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- X-Axis Labels --}}
                                <div class="grid gap-1 text-center" style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));">
                                    @foreach($periodChart as $idx => $pt)
                                        <span :class="activeBar === {{ $idx }} ? 'text-[#7655D9] font-bold' : 'text-light-on-surface-muted'"
                                              class="text-[10px] sm:text-[11px] font-medium truncate">
                                            {{ $pt['label'] }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </article>

                {{-- Right: Activity Distribution Donut (Stacked Mobile, Side-by-side Tablet/Desktop) --}}
                <article class="lg:col-span-4 rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col justify-between gap-4">
                    <div>
                        <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.reports.charts.activity_distribution') }}
                        </h2>
                        <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.reports.charts.activity_distribution_sub') }}
                        </p>
                    </div>

                    @php
                        $d = $activityDistribution;
                        $circ = 289.03; // 2 * pi * 46
                        $segTasks = round(($d['tasks_pct'] / 100) * $circ, 2);
                        $segProjects = round(($d['projects_pct'] / 100) * $circ, 2);
                        $segHabits = round(($d['habits_pct'] / 100) * $circ, 2);
                        $segEvents = round(($d['events_pct'] / 100) * $circ, 2);
                        $offProjects = -$segTasks;
                        $offHabits = -($segTasks + $segProjects);
                        $offEvents = -($segTasks + $segProjects + $segHabits);
                    @endphp
                    <div class="flex flex-col sm:flex-row items-center gap-4 sm:gap-6 my-auto">
                        {{-- Multi-segment SVG Donut (1:1 aspect ratio) --}}
                        <div class="relative w-36 h-36 sm:w-40 sm:h-40 aspect-square shrink-0">
                            <svg class="w-full h-full -rotate-90 block" viewBox="0 0 120 120" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                                <circle cx="60" cy="60" r="46" fill="none" stroke="#EAE3FF" stroke-width="14"></circle>
                                @if($d['total'] > 0)
                                    <circle cx="60" cy="60" r="46" fill="none" stroke="#25B987" stroke-width="14" stroke-dasharray="{{ $segTasks }} {{ $circ }}" stroke-dashoffset="0"></circle>
                                    <circle cx="60" cy="60" r="46" fill="none" stroke="#7655D9" stroke-width="14" stroke-dasharray="{{ $segProjects }} {{ $circ }}" stroke-dashoffset="{{ $offProjects }}"></circle>
                                    <circle cx="60" cy="60" r="46" fill="none" stroke="#4385E8" stroke-width="14" stroke-dasharray="{{ $segHabits }} {{ $circ }}" stroke-dashoffset="{{ $offHabits }}"></circle>
                                    <circle cx="60" cy="60" r="46" fill="none" stroke="#D99016" stroke-width="14" stroke-dasharray="{{ $segEvents }} {{ $circ }}" stroke-dashoffset="{{ $offEvents }}"></circle>
                                @endif
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $d['total'] }}</span>
                                <span class="text-[10px] text-light-on-surface-muted">{{ __('ourtask.reports.charts.activities') }}</span>
                            </div>
                        </div>

                        {{-- Right-side Legend (Tasks emerald, Projects purple, Habits blue, Events amber) --}}
                        <ul class="flex-1 w-full flex flex-col gap-2.5 text-xs">
                            <li class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#25B987] shrink-0"></span><span class="font-medium">{{ __('ourtask.nav.tasks') }}</span></span>
                                <span class="font-semibold tabular-nums whitespace-nowrap">{{ $d['tasks_pct'] }}% ({{ $d['tasks'] }})</span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#7655D9] shrink-0"></span><span class="font-medium">{{ __('ourtask.nav.projects') }}</span></span>
                                <span class="font-semibold tabular-nums whitespace-nowrap">{{ $d['projects_pct'] }}% ({{ $d['projects'] }})</span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#4385E8] shrink-0"></span><span class="font-medium">{{ __('ourtask.nav.habits') }}</span></span>
                                <span class="font-semibold tabular-nums whitespace-nowrap">{{ $d['habits_pct'] }}% ({{ $d['habits'] }})</span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#D99016] shrink-0"></span><span class="font-medium">{{ __('ourtask.calendar.filter_events') }}</span></span>
                                <span class="font-semibold tabular-nums whitespace-nowrap">{{ $d['events_pct'] }}% ({{ $d['events'] }})</span>
                            </li>
                        </ul>
                    </div>
                </article>
            </section>

            {{-- Bottom 3 Cards Row --}}
            <section class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">
                {{-- Project Progress Card --}}
                <article class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col justify-between gap-4 h-full">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.reports.cards.project_progress') }}
                        </h2>
                        <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-[#7655D9] hover:underline shrink-0">
                            {{ __('ourtask.reports.cards.view_all') }}
                        </a>
                    </div>
                    <ul class="space-y-3.5 flex-1">
                        @forelse($activeProjects->take(4) as $proj)
                            <li class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0"
                                      style="background-color: {{ $proj['color'] }}1A; color: {{ $proj['color'] }};"
                                      aria-hidden="true">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M19.5 21a3 3 0 0 0 3-3v-4.5a3 3 0 0 0-3-3h-15a3 3 0 0 0-3 3V18a3 3 0 0 0 3 3h15ZM1.5 10.146V6a3 3 0 0 1 3-3h5.379a2.25 2.25 0 0 1 1.59.659l2.122 2.121c.14.141.331.22.53.22H19.5a3 3 0 0 1 3 3v1.146A4.483 4.483 0 0 0 19.5 9h-15a4.483 4.483 0 0 0-3 1.146Z" />
                                    </svg>
                                </span>
                                <div class="flex-1 min-w-0 space-y-1">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold truncate text-light-on-surface dark:text-dark-on-surface">{{ $proj['name'] }}</span>
                                        <span class="font-semibold tabular-nums text-light-on-surface dark:text-dark-on-surface shrink-0">{{ $proj['percent'] }}%</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-[#E4DFF5] dark:bg-dark-surface-subtle overflow-hidden">
                                        <div class="h-full rounded-full" style="width: {{ $proj['percent'] }}%; background: linear-gradient(120deg, #25B987, #75DDB4);"></div>
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="text-xs text-light-on-surface-muted">{{ __('ourtask.reports.cards.no_projects') }}</li>
                        @endforelse
                    </ul>
                </article>

                {{-- Habit Consistency Card --}}
                <article class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col justify-between gap-4 h-full">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.reports.cards.habit_consistency') }}
                        </h2>
                        <a href="{{ route('habits.index') }}" class="text-xs font-semibold text-[#7655D9] hover:underline shrink-0">
                            {{ __('ourtask.reports.cards.view_detail') }}
                        </a>
                    </div>
                    <ul class="space-y-3 flex-1">
                        @forelse(array_slice($habitRows, 0, 5) as $hr)
                            @php
                                $filledDots = (int) round(($hr['pct'] / 100) * 5);
                            @endphp
                            <li class="flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0"
                                          style="background-color: {{ $hr['color'] }}1A; color: {{ $hr['color'] }};"
                                          aria-hidden="true">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                            <path fill-rule="evenodd" d="M14.615 1.595a.75.75 0 0 1 .359.852L12.982 9.75h7.268a.75.75 0 0 1 .548 1.262l-10.5 11.25a.75.75 0 0 1-1.272-.71l1.992-7.302H3.75a.75.75 0 0 1-.548-1.262l10.5-11.25a.75.75 0 0 1 .913-.143Z" clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                    <span class="font-medium truncate text-light-on-surface dark:text-dark-on-surface">{{ $hr['name'] }}</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="flex items-center gap-0.5" aria-hidden="true">
                                        @for($dot = 1; $dot <= 5; $dot++)
                                            @if($dot <= $filledDots)
                                                <span class="w-3.5 h-3.5 rounded-full bg-[#25B987] text-white flex items-center justify-center">
                                                    <svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>
                                            @else
                                                <span class="w-3.5 h-3.5 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle"></span>
                                            @endif
                                        @endfor
                                    </div>
                                    <span class="font-semibold tabular-nums text-[#25B987] w-9 text-right">{{ $hr['pct'] }}%</span>
                                </div>
                            </li>
                        @empty
                            <li class="text-xs text-light-on-surface-muted">{{ __('ourtask.reports.cards.no_habits') }}</li>
                        @endforelse
                    </ul>
                </article>

                {{-- Period Insights Card --}}
                <article class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col gap-3 h-full">
                    <header class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#7655D9] dark:text-[#9675F2] shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9 4.5a.75.75 0 0 1 .721.544l.813 2.846a3.75 3.75 0 0 0 2.576 2.576l2.846.813a.75.75 0 0 1 0 1.442l-2.846.813a3.75 3.75 0 0 0-2.576 2.576l-.813 2.846a.75.75 0 0 1-1.442 0l-.813-2.846a3.75 3.75 0 0 0-2.576-2.576l-2.846-.813a.75.75 0 0 1 0-1.442l2.846-.813A3.75 3.75 0 0 0 7.466 7.89l.813-2.846A.75.75 0 0 1 9 4.5Z" clip-rule="evenodd" />
                        </svg>
                        <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.reports.cards.weekly_insights') }}
                        </h2>
                    </header>
                    <ul class="space-y-2.5">
                        @foreach($insights as $ins)
                            @php
                                $iconBox = match ($ins['tone']) {
                                    'emerald' => 'bg-emerald-50 text-[#25B987] dark:bg-emerald-950/50 dark:text-emerald-400',
                                    'violet' => 'bg-violet-50 text-[#7655D9] dark:bg-violet-950/50 dark:text-[#D4C5FF]',
                                    default => 'bg-amber-50 text-amber-500 dark:bg-amber-950/50 dark:text-amber-400',
                                };
                            @endphp
                            <li class="bg-light-canvas dark:bg-dark-surface-subtle rounded-xl p-3 flex items-start gap-3">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $iconBox }}" aria-hidden="true">
                                    @if($ins['tone'] === 'emerald')
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                            <path fill-rule="evenodd" d="M15.22 6.268a.75.75 0 0 1 .968-.431l5.942 2.28a.75.75 0 0 1 .431.97l-2.28 5.94a.75.75 0 1 1-1.4-.537l1.63-4.251-1.086.484a11.2 11.2 0 0 0-5.45 5.173.75.75 0 0 1-1.199.19L9 12.312l-6.22 6.22a.75.75 0 0 1-1.06-1.061l6.75-6.75a.75.75 0 0 1 1.06 0l3.606 3.606a12.695 12.695 0 0 1 5.68-4.974l1.086-.483-4.251-1.632a.75.75 0 0 1-.432-.97Z" clip-rule="evenodd" />
                                        </svg>
                                    @elseif($ins['tone'] === 'violet')
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                            <path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25Zm0 3a6.75 6.75 0 1 0 0 13.5 6.75 6.75 0 0 0 0-13.5Zm0 3.75a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z" clip-rule="evenodd" />
                                        </svg>
                                    @else
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M12 .75a8.25 8.25 0 0 0-4.135 15.39c.686.398 1.115 1.008 1.134 1.623a.75.75 0 0 0 .577.706c.352.083.71.148 1.074.195.323.041.6-.218.6-.544v-4.661a6.714 6.714 0 0 1-.937-.171.75.75 0 1 1 .374-1.453 5.261 5.261 0 0 0 2.626 0 .75.75 0 1 1 .374 1.452 6.712 6.712 0 0 1-.937.172v4.66c0 .327.277.586.6.545.364-.047.722-.112 1.074-.195a.75.75 0 0 0 .577-.706c.02-.615.448-1.225 1.134-1.623A8.25 8.25 0 0 0 12 .75Z" />
                                        </svg>
                                    @endif
                                </span>
                                <p class="text-xs leading-relaxed text-light-on-surface dark:text-dark-on-surface">
                                    {{ $ins['text'] }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </article>
            </section>

        {{-- TAB: TASKS --}}
        @elseif($activeTab === 'tasks')
            <section class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                        <p class="text-[11px] text-light-on-surface-muted">{{ __('ourtask.reports.tasks_created') }}</p>
                        <p class="text-xl font-bold tabular-nums">{{ $tasksCreated }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                        <p class="text-[11px] text-light-on-surface-muted">{{ __('ourtask.reports.kpi.tasks_completed') }}</p>
                        <p class="text-xl font-bold text-[#25B987] tabular-nums">{{ $completedTasks }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                        <p class="text-[11px] text-light-on-surface-muted">{{ __('ourtask.reports.charts.completion_rate') }}</p>
                        <p class="text-xl font-bold text-[#7655D9] tabular-nums">{{ $taskCompletionRate }}%</p>
                    </div>
                    <div class="p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                        <p class="text-[11px] text-light-on-surface-muted">{{ __('ourtask.reports.overdue_tasks') }}</p>
                        <p class="text-xl font-bold text-[#E05260] tabular-nums">{{ $overdueTasksCount }}</p>
                    </div>
                </div>

                @if($overdueTasks->isNotEmpty())
                    <div class="space-y-2 pt-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#E05260]">{{ __('ourtask.reports.overdue_tasks') }}</h3>
                        <div class="divide-y divide-light-border/60 dark:divide-dark-border/60">
                            @foreach($overdueTasks as $ot)
                                <div class="py-2 flex items-center justify-between gap-3 text-xs">
                                    <a href="{{ route('tasks.show', $ot) }}" class="font-semibold hover:text-[#7655D9] truncate">{{ $ot->title }}</a>
                                    <span class="text-[#E05260] tabular-nums shrink-0">{{ $ot->due_date?->format('d M Y') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="space-y-2 pt-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted">{{ __('ourtask.nav.tasks') }}</h3>
                    @forelse($periodTasks as $pt)
                        <div class="py-2 flex items-center justify-between gap-3 text-xs border-b border-light-border/50 dark:border-dark-border/50 last:border-b-0">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $pt->isCompleted() ? 'bg-[#25B987]' : 'bg-[#7655D9]' }}"></span>
                                <a href="{{ route('tasks.show', $pt) }}" class="font-semibold hover:text-[#7655D9] truncate {{ $pt->isCompleted() ? 'line-through text-light-on-surface-muted' : '' }}">
                                    {{ $pt->title }}
                                </a>
                            </div>
                            <span class="text-light-on-surface-muted tabular-nums shrink-0">
                                {{ $pt->due_date?->format('d M Y') ?? $pt->scheduled_date?->format('d M Y') ?? '—' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.reports.cards.no_tasks_period') }}</p>
                    @endforelse
                </div>
            </section>

        {{-- TAB: PROJECTS --}}
        @elseif($activeTab === 'projects')
            <section class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-3">
                <h2 class="font-headline text-base font-bold">{{ __('ourtask.reports.cards.project_progress') }}</h2>
                @forelse($activeProjects as $proj)
                    <div class="p-3 rounded-xl border border-light-border/70 dark:border-dark-border/70 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-bold">{{ $proj['name'] }}</span>
                            <span class="tabular-nums text-light-on-surface-muted">
                                {{ $proj['completed'] }}/{{ $proj['total'] }} tasks • {{ $proj['milestones_completed'] }}/{{ $proj['milestones_total'] }} milestones ({{ $proj['percent'] }}%)
                            </span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-light-surface-subtle overflow-hidden">
                            <div class="h-full rounded-full" style="width: {{ $proj['percent'] }}%; background-color: {{ $proj['color'] }};"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.reports.cards.no_projects') }}</p>
                @endforelse
            </section>

        {{-- TAB: HABITS --}}
        @elseif($activeTab === 'habits')
            <section class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-3">
                <h2 class="font-headline text-base font-bold">{{ __('ourtask.reports.cards.habit_consistency') }}</h2>
                @forelse($habitRows as $hr)
                    <div class="p-3 rounded-xl border border-light-border/70 dark:border-dark-border/70 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-bold">{{ $hr['name'] }}</span>
                        <div class="flex items-center gap-3 tabular-nums">
                            <span>{{ $hr['completed'] }}/{{ $hr['scheduled'] }} ({{ $hr['pct'] }}%)</span>
                            <span class="text-[#D99016] font-semibold">🔥 {{ $hr['current_streak'] }}</span>
                            <span class="text-light-on-surface-muted">Best: {{ $hr['best_streak'] }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.reports.cards.no_habits') }}</p>
                @endforelse
            </section>

        {{-- TAB: PRODUCTIVITY --}}
        @elseif($activeTab === 'productivity')
            <section class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
                <h2 class="font-headline text-base font-bold">{{ __('ourtask.reports.score_formula_label') }}</h2>
                <p class="text-xs text-light-on-surface-muted">
                    {{ __('ourtask.reports.score_formula_desc', [
                        'task_w' => $scoreBreakdown['task_weight'],
                        'habit_w' => $scoreBreakdown['habit_weight'],
                        'project_w' => $scoreBreakdown['project_weight'],
                    ]) }}
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                        <p class="text-light-on-surface-muted">{{ __('ourtask.nav.tasks') }} ({{ $scoreBreakdown['task_weight'] }}%)</p>
                        <p class="text-lg font-bold text-[#7655D9] tabular-nums">+{{ $scoreBreakdown['task_score'] }} pts</p>
                    </div>
                    <div class="p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                        <p class="text-light-on-surface-muted">{{ __('ourtask.nav.habits') }} ({{ $scoreBreakdown['habit_weight'] }}%)</p>
                        <p class="text-lg font-bold text-[#25B987] tabular-nums">+{{ $scoreBreakdown['habit_score'] }} pts</p>
                    </div>
                    <div class="p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                        <p class="text-light-on-surface-muted">{{ __('ourtask.nav.projects') }} ({{ $scoreBreakdown['project_weight'] }}%)</p>
                        <p class="text-lg font-bold text-[#3B82F6] tabular-nums">+{{ $scoreBreakdown['project_score'] }} pts</p>
                    </div>
                </div>
            </section>

        {{-- TAB: INSIGHTS --}}
        @else
            <section class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-3">
                <h2 class="font-headline text-base font-bold">{{ __('ourtask.reports.cards.weekly_insights') }}</h2>
                <div class="space-y-2.5">
                    @foreach($insights as $ins)
                        <div class="p-3.5 rounded-xl border border-light-border dark:border-dark-border text-sm">
                            {{ $ins['text'] }}
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Custom Date Range Modal (Pro) --}}
    @if($showCustomRangeModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <h3 class="font-headline text-lg font-bold">{{ __('ourtask.reports.custom_range_title') }}</h3>
                <form wire:submit="applyCustomRange" class="space-y-4">
                    <div class="overflow-visible">
                        <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.projects.start_date') }}</label>
                        <x-custom-date-picker model="customStart" position="top" />
                    </div>
                    <div class="overflow-visible">
                        <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.projects.due_date') }}</label>
                        <x-custom-date-picker model="customEnd" position="top" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-secondary-button type="button" wire:click="$set('showCustomRangeModal', false)">
                            {{ __('ourtask.actions.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit">
                            {{ __('ourtask.reports.apply_range') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Upgrade to Pro Modal --}}
    @if($showUpgradeModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <h3 class="font-headline text-lg font-bold">{{ __('ourtask.upgrade.modal_title') }}</h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.reports.pro_required') }}
                </p>
                <div class="flex justify-end gap-2">
                    <x-secondary-button type="button" wire:click="$set('showUpgradeModal', false)">
                        {{ __('ourtask.actions.close') }}
                    </x-secondary-button>
                    <a href="{{ route('profile.edit') }}" class="px-4 py-2 rounded-xl btn-primary-gradient text-sm font-semibold">
                        {{ __('ourtask.upgrade.cta') }}
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
