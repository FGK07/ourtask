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
        <div class="flex flex-wrap items-center gap-2.5 print:hidden">
            <div class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-1 flex items-center gap-1" role="group" aria-label="Timeframe">
                @foreach(['week', 'month', 'quarter', 'year'] as $tf)
                    <button type="button"
                            wire:click="setTimeframe('{{ $tf }}')"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $timeframe === $tf ? 'btn-primary-gradient' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface' }}">
                        {{ __('ourtask.reports.timeframes.'.$tf) }}
                        @if(! $isPro && in_array($tf, ['quarter', 'year'], true))
                            <span class="ml-0.5 text-[9px] font-bold opacity-75">PRO</span>
                        @endif
                    </button>
                @endforeach
            </div>

            {{-- Period Navigator + Custom Date Range --}}
            <div class="h-10 px-2 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border inline-flex items-center gap-1 text-xs font-semibold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                <button type="button" wire:click="previousPeriod" aria-label="{{ __('ourtask.calendar.prev') }}"
                        class="p-1.5 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                </button>
                <button type="button" wire:click="$set('showCustomRangeModal', true)"
                        class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition">
                    <x-icon name="calendar_today" class="w-3.5 h-3.5 text-[#7655D9]" />
                    <span>{{ $periodLabel }}</span>
                </button>
                <button type="button" wire:click="nextPeriod" aria-label="{{ __('ourtask.calendar.next') }}"
                        class="p-1.5 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>

            {{-- Export Dropdown Button --}}
            <div class="relative">
                <button type="button"
                        @click="exportOpen = !exportOpen"
                        @click.outside="exportOpen = false"
                        class="h-10 px-3.5 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border inline-flex items-center gap-1.5 text-xs font-semibold text-light-on-surface dark:text-dark-on-surface hover:border-[#B69BFF] transition">
                    <svg class="w-4 h-4 text-[#7655D9]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>{{ __('ourtask.reports.export') }}</span>
                    @if(! $isPro)
                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9]">PRO</span>
                    @endif
                </button>

                <div x-cloak x-show="exportOpen" x-transition
                     class="absolute right-0 mt-1.5 w-44 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-lg p-1.5 z-30 space-y-0.5">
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
        {{-- 4 KPI Cards (Grid 2x2 on Mobile, 4 on Desktop) --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
            {{-- KPI 1: Tasks Completed --}}
            <article class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                        {{ __('ourtask.reports.kpi.tasks_completed') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] tabular-nums shrink-0">
                        {{ $taskCompletionRate }}%
                    </span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <span class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $completedTasks }}/{{ $totalTasks }}
                    </span>
                    <span class="text-[11px] font-semibold tabular-nums {{ $taskRateDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $taskRateDelta >= 0 ? '+' : '' }}{{ $taskRateDelta }}%
                    </span>
                </div>
            </article>

            {{-- KPI 2: Active Projects --}}
            <article class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                        {{ __('ourtask.reports.kpi.active_projects') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987] tabular-nums shrink-0">
                        {{ $avgProjectProgress }}%
                    </span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <span class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $activeProjectsCount }}
                    </span>
                    <span class="text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ $overdueProjectsCount > 0 ? __('ourtask.reports.overdue_count', ['count' => $overdueProjectsCount]) : __('ourtask.reports.on_track') }}
                    </span>
                </div>
            </article>

            {{-- KPI 3: Habit Consistency --}}
            <article class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                        {{ __('ourtask.reports.kpi.habit_consistency') }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#25B987] shrink-0"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <span class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $habitConsistency }}%
                    </span>
                    <span class="text-[11px] font-semibold tabular-nums {{ $habitRateDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $habitRateDelta >= 0 ? '+' : '' }}{{ $habitRateDelta }}%
                    </span>
                </div>
            </article>

            {{-- KPI 4: Productivity Score (Transparent Formula) --}}
            <article class="relative h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                        {{ __('ourtask.reports.kpi.productivity_score') }}
                    </span>
                    <button type="button"
                            @click="showFormulaTooltip = !showFormulaTooltip"
                            @click.outside="showFormulaTooltip = false"
                            aria-label="{{ __('ourtask.reports.score_formula_label') }}"
                            class="text-light-on-surface-muted hover:text-[#7655D9] text-xs font-bold">
                        ⓘ
                    </button>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <span class="font-headline text-xl sm:text-2xl font-bold text-[#7655D9] dark:text-[#D4C5FF] tabular-nums">
                        {{ $productivityScore }}<span class="text-xs font-medium text-light-on-surface-muted">/100</span>
                    </span>
                    <span class="text-[11px] font-semibold tabular-nums {{ $scoreDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $scoreDelta >= 0 ? '+' : '' }}{{ $scoreDelta }} {{ __('ourtask.reports.kpi.points') }}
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
            {{-- Middle Charts Row --}}
            <section class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_340px] gap-4 items-stretch">
                {{-- Left: Period Productivity Bar Chart --}}
                <article class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.reports.charts.weekly_productivity') }}
                            </h2>
                            <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ __('ourtask.reports.charts.weekly_productivity_sub') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3 text-[11px]">
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#7655D9]"></span> {{ __('ourtask.reports.charts.completed') }}</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-[#E4DFF5] dark:bg-dark-surface-subtle"></span> {{ __('ourtask.reports.charts.total') }}</span>
                        </div>
                    </div>

                    @php
                        $maxBar = max(1, (int) collect($periodChart)->max('total'));
                    @endphp
                    <div class="overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden pb-1">
                        <div class="min-w-[420px] grid gap-2 items-end h-44 pt-4" style="grid-template-columns: repeat({{ max(1, count($periodChart)) }}, minmax(0, 1fr));">
                            @foreach($periodChart as $pt)
                                @php
                                    $totalH = (int) round(($pt['total'] / $maxBar) * 100);
                                    $compH = (int) round(($pt['completed'] / $maxBar) * 100);
                                @endphp
                                <div class="flex flex-col items-center gap-1.5 h-full justify-end group" title="{{ $pt['label'] }}: {{ $pt['completed'] }}/{{ $pt['total'] }} ({{ $pt['rate'] }}%)">
                                    <span class="text-[10px] font-semibold text-light-on-surface-muted tabular-nums">{{ $pt['rate'] }}%</span>
                                    <div class="w-full max-w-[34px] h-28 rounded-lg bg-[#F0EFF6] dark:bg-dark-surface-subtle relative overflow-hidden flex items-end">
                                        <div class="w-full rounded-t-lg bg-[#D4C5FF]/60 dark:bg-[#5033A9]/40 transition-all" style="height: {{ $totalH }}%;"></div>
                                        <div class="absolute inset-x-0 bottom-0 rounded-t-lg bg-[#7655D9] transition-all" style="height: {{ $compH }}%;"></div>
                                    </div>
                                    <span class="text-[10px] font-medium text-light-on-surface-muted truncate max-w-full">{{ $pt['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </article>

                {{-- Right: Activity Distribution Donut --}}
                <article class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col justify-between gap-4">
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
                        $p1 = $d['tasks_pct'];
                        $p2 = $p1 + $d['projects_pct'];
                        $p3 = $p2 + $d['habits_pct'];
                    @endphp
                    <div class="flex items-center justify-center py-2">
                        <div class="relative w-36 h-36 rounded-full flex items-center justify-center"
                             style="background: conic-gradient(#7655D9 0% {{ $p1 }}%, #3B82F6 {{ $p1 }}% {{ $p2 }}%, #25B987 {{ $p2 }}% {{ $p3 }}%, #F59E0B {{ $p3 }}% 100%);">
                            <div class="w-24 h-24 rounded-full bg-light-surface dark:bg-dark-surface flex flex-col items-center justify-center">
                                <span class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $d['total'] }}</span>
                                <span class="text-[10px] text-light-on-surface-muted">{{ __('ourtask.reports.charts.activities') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="flex items-center justify-between gap-1">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#7655D9]"></span>{{ __('ourtask.nav.tasks') }}</span>
                            <span class="font-semibold tabular-nums">{{ $d['tasks'] }} ({{ $d['tasks_pct'] }}%)</span>
                        </div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#3B82F6]"></span>{{ __('ourtask.nav.projects') }}</span>
                            <span class="font-semibold tabular-nums">{{ $d['projects'] }} ({{ $d['projects_pct'] }}%)</span>
                        </div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#25B987]"></span>{{ __('ourtask.nav.habits') }}</span>
                            <span class="font-semibold tabular-nums">{{ $d['habits'] }} ({{ $d['habits_pct'] }}%)</span>
                        </div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span>{{ __('ourtask.calendar.filter_events') }}</span>
                            <span class="font-semibold tabular-nums">{{ $d['events'] }} ({{ $d['events_pct'] }}%)</span>
                        </div>
                    </div>
                </article>
            </section>

            {{-- Bottom 3 Cards Row --}}
            <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 items-stretch">
                {{-- Project Progress Card --}}
                <article class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.reports.cards.project_progress') }}
                        </h2>
                        <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-[#7655D9] hover:underline">
                            {{ __('ourtask.reports.cards.view_all') }}
                        </a>
                    </div>
                    <div class="space-y-3 flex-1">
                        @forelse($activeProjects->take(4) as $proj)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold truncate text-light-on-surface dark:text-dark-on-surface">{{ $proj['name'] }}</span>
                                    <span class="font-semibold tabular-nums text-light-on-surface-muted">{{ $proj['percent'] }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ $proj['percent'] }}%; background-color: {{ $proj['color'] }};"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.reports.cards.no_projects') }}</p>
                        @endforelse
                    </div>
                </article>

                {{-- Habit Consistency Card --}}
                <article class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.reports.cards.habit_consistency') }}
                        </h2>
                        <a href="{{ route('habits.index') }}" class="text-xs font-semibold text-[#7655D9] hover:underline">
                            {{ __('ourtask.reports.cards.view_detail') }}
                        </a>
                    </div>
                    <div class="space-y-2.5 flex-1">
                        @forelse(array_slice($habitRows, 0, 5) as $hr)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="inline-flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $hr['color'] }};"></span>
                                    <span class="font-medium truncate text-light-on-surface dark:text-dark-on-surface">{{ $hr['name'] }}</span>
                                </span>
                                <span class="font-semibold tabular-nums text-[#25B987] shrink-0">{{ $hr['pct'] }}%</span>
                            </div>
                        @empty
                            <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.reports.cards.no_habits') }}</p>
                        @endforelse
                    </div>
                </article>

                {{-- Period Insights Card --}}
                <article class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 flex flex-col gap-3 md:col-span-2 xl:col-span-1">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.reports.cards.weekly_insights') }}
                    </h2>
                    <div class="space-y-2.5">
                        @foreach($insights as $ins)
                            @php
                                $toneClass = match ($ins['tone']) {
                                    'emerald' => 'bg-emerald-50 border-emerald-200/70 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-900/50 dark:text-emerald-300',
                                    'violet' => 'bg-violet-50 border-violet-200/70 text-violet-800 dark:bg-violet-950/30 dark:border-violet-900/50 dark:text-violet-300',
                                    default => 'bg-amber-50 border-amber-200/70 text-amber-800 dark:bg-amber-950/30 dark:border-amber-900/50 dark:text-amber-300',
                                };
                            @endphp
                            <div class="p-3 rounded-xl border text-xs leading-relaxed {{ $toneClass }}">
                                {{ $ins['text'] }}
                            </div>
                        @endforeach
                    </div>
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
