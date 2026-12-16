<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Page Header & Timeframe Controls --}}
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col gap-1">
            <div class="flex items-center gap-2.5">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#7655D9] to-[#8C68F2] text-white flex items-center justify-center shadow-sm shadow-[#7655D9]/25 shrink-0">
                    <x-icon name="bar_chart" class="w-5 h-5" />
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-[var(--text-primary)]">
                    {{ __('ourtask.reports.title') }}
                </h1>
            </div>
            <p class="text-sm text-[var(--text-secondary)]">
                {{ __('ourtask.reports.subtitle') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            {{-- Timeframe Pills --}}
            <div class="bg-[var(--surface)] border border-[var(--border)] rounded-xl p-1 flex items-center gap-1 shadow-xs" role="group" aria-label="Timeframe">
                @foreach (['week', 'month', 'quarter', 'year'] as $tf)
                    <button
                        type="button"
                        wire:click="setTimeframe('{{ $tf }}')"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $timeframe === $tf ? 'bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-xs' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]' }}"
                    >
                        {{ __('ourtask.reports.timeframes.' . $tf) }}
                    </button>
                @endforeach
            </div>

            {{-- Date Range Navigator --}}
            <div class="h-10 px-2 rounded-xl bg-[var(--surface)] border border-[var(--border)] inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--text-primary)] shadow-xs tabular-nums">
                <button
                    type="button"
                    wire:click="previousPeriod"
                    class="p-1.5 rounded-lg text-[var(--text-secondary)] hover:text-[#7655D9] hover:bg-[var(--surface-secondary)] transition"
                    aria-label="Previous period"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.72 12.53a.75.75 0 0 1 0-1.06l7.5-7.5a.75.75 0 1 1 1.06 1.06L9.31 12l6.97 6.97a.75.75 0 1 1-1.06 1.06l-7.5-7.5Z" clip-rule="evenodd" />
                    </svg>
                </button>
                <button
                    type="button"
                    wire:click="goCurrentPeriod"
                    class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg hover:bg-[var(--surface-secondary)] transition"
                >
                    <x-icon name="calendar_today" class="w-3.5 h-3.5 text-[#7655D9]" />
                    <span>{{ $periodLabel }}</span>
                </button>
                <button
                    type="button"
                    wire:click="nextPeriod"
                    class="p-1.5 rounded-lg text-[var(--text-secondary)] hover:text-[#7655D9] hover:bg-[var(--surface-secondary)] transition"
                    aria-label="Next period"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.28 11.47a.75.75 0 0 1 0 1.06l-7.5 7.5a.75.75 0 0 1-1.06-1.06L14.69 12 7.72 5.03a.75.75 0 0 1 1.06-1.06l7.5 7.5Z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    {{-- Sub-navigation Category Tabs --}}
    <nav aria-label="Report categories" class="flex flex-wrap items-center gap-2">
        @foreach (['overview', 'tasks', 'projects', 'habits', 'productivity', 'insights'] as $tabKey)
            <button
                type="button"
                wire:click="setTab('{{ $tabKey }}')"
                class="px-4 py-1.5 rounded-lg text-xs font-semibold transition {{ $activeTab === $tabKey ? 'bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-xs shadow-[#7655D9]/25' : 'bg-[var(--surface)] border border-[var(--border)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]' }}"
            >
                {{ __('ourtask.reports.tabs.' . $tabKey) }}
            </button>
        @endforeach
    </nav>

    <div wire:loading.class="opacity-70" wire:target="setTimeframe,setTab,previousPeriod,nextPeriod,goCurrentPeriod" class="space-y-6 transition-opacity duration-150">
        {{-- 4-Column KPI Summary Row --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- KPI 1: Tasks Completed --}}
            <article class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-4 flex items-center gap-3.5 shadow-xs">
                <span class="w-11 h-11 rounded-xl bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center shrink-0">
                    <x-icon name="check_circle" class="w-6 h-6" />
                </span>
                <div class="flex-1 min-w-0">
                    <span class="text-xs font-medium text-[var(--text-secondary)] block">{{ __('ourtask.reports.kpi.tasks_completed') }}</span>
                    <div class="flex items-baseline justify-between gap-2 mt-0.5">
                        <span class="text-lg font-bold text-[var(--text-primary)] tabular-nums">{{ $completedTasks }} / {{ $totalTasks }}</span>
                        <span class="text-sm font-bold text-[#25B987] tabular-nums">{{ $taskCompletionRate }}%</span>
                    </div>
                    <span class="text-[11px] font-medium tabular-nums {{ $taskRateDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $taskRateDelta >= 0 ? '↑ +' . $taskRateDelta : '↓ ' . $taskRateDelta }}% {{ __('ourtask.reports.kpi.vs_previous') }}
                    </span>
                </div>
            </article>

            {{-- KPI 2: Active Projects --}}
            <article class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-4 flex items-center gap-3.5 shadow-xs">
                <span class="w-11 h-11 rounded-xl bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center shrink-0">
                    <x-icon name="layers" class="w-6 h-6" />
                </span>
                <div class="flex-1 min-w-0">
                    <span class="text-xs font-medium text-[var(--text-secondary)] block">{{ __('ourtask.reports.kpi.active_projects') }}</span>
                    <div class="flex items-baseline justify-between gap-2 mt-0.5">
                        <span class="text-lg font-bold text-[var(--text-primary)] tabular-nums">{{ $activeProjectsCount }}</span>
                        <span class="text-sm font-bold text-[#25B987] tabular-nums">{{ $avgProjectProgress }}%</span>
                    </div>
                    <span class="text-[11px] font-medium text-[var(--text-secondary)]">→ {{ __('ourtask.reports.kpi.stable') }}</span>
                </div>
            </article>

            {{-- KPI 3: Habit Consistency --}}
            <article class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-4 flex items-center gap-3.5 shadow-xs">
                <span class="w-11 h-11 rounded-xl bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center shrink-0">
                    <x-icon name="schedule" class="w-6 h-6" />
                </span>
                <div class="flex-1 min-w-0">
                    <span class="text-xs font-medium text-[var(--text-secondary)] block">{{ __('ourtask.reports.kpi.habit_consistency') }}</span>
                    <span class="text-lg font-bold text-[var(--text-primary)] tabular-nums block mt-0.5">{{ $habitConsistency }}%</span>
                    <span class="text-[11px] font-medium tabular-nums {{ $habitDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $habitDelta >= 0 ? '↑ +' . $habitDelta : '↓ ' . $habitDelta }}% {{ __('ourtask.reports.kpi.vs_previous') }}
                    </span>
                </div>
            </article>

            {{-- KPI 4: Productivity Score --}}
            <article class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-4 flex items-center gap-3.5 shadow-xs">
                <span class="w-11 h-11 rounded-xl bg-[#FFF6E5] dark:bg-[#3B2E14] text-[#D99016] flex items-center justify-center shrink-0">
                    <x-icon name="bolt" class="w-6 h-6" />
                </span>
                <div class="flex-1 min-w-0">
                    <span class="text-xs font-medium text-[var(--text-secondary)] block">{{ __('ourtask.reports.kpi.productivity_score') }}</span>
                    <span class="text-lg font-bold text-[var(--text-primary)] tabular-nums block mt-0.5">{{ $productivityScore }} / 100</span>
                    <span class="text-[11px] font-medium tabular-nums {{ $scoreDelta >= 0 ? 'text-[#25B987]' : 'text-[#E05260]' }}">
                        {{ $scoreDelta >= 0 ? '↑ +' . $scoreDelta : '↓ ' . $scoreDelta }} {{ __('ourtask.reports.kpi.points') }}
                    </span>
                </div>
            </article>
        </section>

        {{-- Middle 2-Column Asymmetric Grid (Overview & Productivity) --}}
        @if (in_array($activeTab, ['overview', 'productivity'], true))
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                {{-- Left: Period Productivity Combined Bar + Line Chart --}}
                <article
                    x-data="{ activeIdx: {{ max(0, min(2, count($chartBuckets) - 1)) }} }"
                    class="lg:col-span-8 bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 flex flex-col gap-5 shadow-xs"
                >
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-[var(--text-primary)]">{{ __('ourtask.reports.charts.weekly_productivity') }}</h2>
                            <p class="text-xs text-[var(--text-secondary)] mt-0.5">{{ __('ourtask.reports.charts.weekly_productivity_sub') }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-4 text-xs text-[var(--text-secondary)]">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-xs bg-[#25B987]"></span>
                                <span>{{ __('ourtask.reports.charts.completed') }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-xs bg-[#EAE3FF] dark:bg-[#38354D]"></span>
                                <span>{{ __('ourtask.reports.charts.total') }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-3 h-0.5 bg-[#7655D9]"></span>
                                <span>{{ __('ourtask.reports.charts.completion_rate') }}</span>
                            </span>
                        </div>
                    </header>

                    <div class="relative flex gap-3 pt-2">
                        {{-- Y-Axis Labels --}}
                        <div class="flex flex-col justify-between h-44 text-right pr-1 text-[11px] font-medium text-[var(--text-secondary)] tabular-nums">
                            @foreach ($yAxisLabels as $yLabel)
                                <span>{{ $yLabel }}</span>
                            @endforeach
                        </div>

                        {{-- Plot Area --}}
                        <div class="flex-1 relative flex flex-col gap-2 min-w-0">
                            {{-- Interactive Floating Tooltip --}}
                            @if (! empty($chartBuckets))
                                <div class="bg-[var(--surface-secondary)]/80 border border-[var(--border)] rounded-xl px-3.5 py-2 flex flex-wrap items-center justify-between gap-3 text-xs">
                                    @foreach ($chartBuckets as $idx => $bucket)
                                        <div x-show="activeIdx === {{ $idx }}" x-cloak class="flex flex-wrap items-center gap-4 w-full">
                                            <span class="font-bold text-[var(--text-primary)]">{{ $bucket['tooltip_title'] }}</span>
                                            <span class="inline-flex items-center gap-1 text-[var(--text-primary)] tabular-nums">
                                                <x-icon name="check_circle" class="w-3.5 h-3.5 text-[#25B987]" />
                                                {{ __('ourtask.reports.charts.completed') }}: <strong>{{ $bucket['completed'] }}</strong>
                                            </span>
                                            <span class="inline-flex items-center gap-1 text-[var(--text-secondary)] tabular-nums">
                                                <span class="w-2.5 h-2.5 rounded-xs bg-[#EAE3FF] border border-[var(--border)]"></span>
                                                {{ __('ourtask.reports.charts.total') }}: <strong>{{ $bucket['total'] }}</strong>
                                            </span>
                                            <span class="inline-flex items-center gap-1 text-[#7655D9] dark:text-[#B69BFF] font-semibold tabular-nums ml-auto">
                                                {{ $bucket['rate'] }}%
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Bars + SVG Line Overlay --}}
                            @php
                                $colCount = max(1, count($chartBuckets));
                            @endphp
                            <div class="relative h-44 border-b border-[var(--border)] grid gap-2 items-end px-1" style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));">
                                @if ($polylinePoints['points'] !== '')
                                    <svg class="absolute inset-0 w-full h-full pointer-events-none" viewBox="0 0 700 176" preserveAspectRatio="none" aria-hidden="true">
                                        <polyline fill="none" stroke="#7655D9" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="{{ $polylinePoints['points'] }}"></polyline>
                                        @foreach ($polylinePoints['coords'] as $coord)
                                            <circle cx="{{ $coord['x'] }}" cy="{{ $coord['y'] }}" r="4.5" fill="#7655D9" stroke="#FFFFFF" stroke-width="1.5"></circle>
                                        @endforeach
                                    </svg>
                                @endif

                                @foreach ($chartBuckets as $idx => $bucket)
                                    <button
                                        type="button"
                                        @mouseenter="activeIdx = {{ $idx }}"
                                        @click="activeIdx = {{ $idx }}"
                                        :class="activeIdx === {{ $idx }} ? 'bg-[#EDE7FF]/50 dark:bg-[#2A2247]/60' : 'hover:bg-[var(--surface-secondary)]/40'"
                                        class="flex items-end justify-center gap-1 h-full rounded-t-lg px-1 transition focus:outline-none"
                                    >
                                        <div class="w-3.5 sm:w-4 rounded-t-sm bg-[#25B987] transition-all duration-300" style="height: {{ max(4, $bucket['completed_height']) }}%;"></div>
                                        <div class="w-3.5 sm:w-4 rounded-t-sm bg-[#EAE3FF] dark:bg-[#38354D] transition-all duration-300" style="height: {{ max(4, $bucket['total_height']) }}%;"></div>
                                    </button>
                                @endforeach
                            </div>

                            {{-- X-Axis Labels --}}
                            <div class="grid gap-2 text-center px-1" style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));">
                                @foreach ($chartBuckets as $idx => $bucket)
                                    <div :class="activeIdx === {{ $idx }} ? 'text-[#7655D9] dark:text-[#B69BFF] font-bold' : 'text-[var(--text-secondary)]'" class="flex flex-col text-[11px] leading-tight">
                                        <span>{{ $bucket['label'] }}</span>
                                        <span class="tabular-nums opacity-80 hidden sm:inline">{{ $bucket['sublabel'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </article>

                {{-- Right: Activity Distribution Donut --}}
                <article class="lg:col-span-4 bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 flex flex-col justify-between gap-5 shadow-xs">
                    <header>
                        <h2 class="text-base font-bold text-[var(--text-primary)]">{{ __('ourtask.reports.charts.activity_distribution') }}</h2>
                        <p class="text-xs text-[var(--text-secondary)] mt-0.5">{{ __('ourtask.reports.charts.activity_distribution_sub') }}</p>
                    </header>

                    <div class="flex flex-col sm:flex-row lg:flex-col xl:flex-row items-center justify-between gap-5">
                        <div class="relative w-36 h-36 shrink-0">
                            <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120" aria-hidden="true">
                                <circle cx="60" cy="60" r="46" fill="none" stroke="currentColor" class="text-[#EAE3FF] dark:text-[#38354D]" stroke-width="14"></circle>
                                @foreach ($distribution['segments'] as $seg)
                                    @if ($seg['dash'] > 0)
                                        <circle
                                            cx="60"
                                            cy="60"
                                            r="46"
                                            fill="none"
                                            stroke="{{ $seg['color'] }}"
                                            stroke-width="14"
                                            stroke-dasharray="{{ $seg['dash'] }} {{ $seg['circumference'] }}"
                                            stroke-dashoffset="{{ $seg['offset'] }}"
                                        ></circle>
                                    @endif
                                @endforeach
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-xl font-bold text-[var(--text-primary)] tabular-nums">{{ $distribution['total'] }}</span>
                                <span class="text-[11px] font-medium text-[var(--text-secondary)]">{{ __('ourtask.reports.charts.activities') }}</span>
                            </div>
                        </div>

                        <ul class="flex-1 w-full space-y-2.5">
                            @foreach ($distribution['segments'] as $seg)
                                <li class="flex items-center justify-between gap-2 text-xs">
                                    <span class="flex items-center gap-2 text-[var(--text-primary)] font-medium">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $seg['dot'] }}"></span>
                                        <span>{{ $seg['label'] }}</span>
                                    </span>
                                    <span class="font-semibold text-[var(--text-primary)] tabular-nums whitespace-nowrap">
                                        {{ $seg['percent'] }}% ({{ $seg['count'] }})
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </article>
            </div>
        @endif

        {{-- Focused Sub-Tab: Tasks --}}
        @if ($activeTab === 'tasks')
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <article class="lg:col-span-4 bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 space-y-4 shadow-xs">
                    <h2 class="text-base font-bold text-[var(--text-primary)]">{{ __('ourtask.reports.detail.priority_breakdown') }}</h2>
                    <div class="space-y-3">
                        @foreach ([
                            ['label' => __('ourtask.reports.detail.high'), 'count' => $priorityBreakdown['high'], 'color' => 'bg-[#E05260]'],
                            ['label' => __('ourtask.reports.detail.medium'), 'count' => $priorityBreakdown['medium'], 'color' => 'bg-[#D99016]'],
                            ['label' => __('ourtask.reports.detail.low'), 'count' => $priorityBreakdown['low'], 'color' => 'bg-[#25B987]'],
                        ] as $pItem)
                            @php $pPct = $totalTasks > 0 ? (int) round(($pItem['count'] / $totalTasks) * 100) : 0; @endphp
                            <div class="space-y-1">
                                <div class="flex justify-between text-xs font-medium">
                                    <span class="text-[var(--text-primary)]">{{ $pItem['label'] }}</span>
                                    <span class="text-[var(--text-secondary)] tabular-nums">{{ $pItem['count'] }} ({{ $pPct }}%)</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-[var(--surface-secondary)] overflow-hidden">
                                    <div class="h-full rounded-full {{ $pItem['color'] }}" style="width: {{ $pPct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </article>

                <article class="lg:col-span-8 bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 space-y-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-bold text-[var(--text-primary)]">{{ __('ourtask.reports.tabs.tasks') }}</h2>
                        <a href="{{ route('tasks.index') }}" class="text-xs font-semibold text-[#7655D9] hover:underline">{{ __('ourtask.reports.cards.view_all') }}</a>
                    </div>
                    @if ($periodTasks->isEmpty())
                        <p class="text-sm text-[var(--text-secondary)]">{{ __('ourtask.reports.cards.no_tasks_period') }}</p>
                    @else
                        <ul class="divide-y divide-[var(--border)]">
                            @foreach ($periodTasks as $task)
                                <li class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <x-icon name="check_circle" class="w-4 h-4 shrink-0 {{ $task->status === \App\Enums\TaskStatus::Completed ? 'text-[#25B987]' : 'text-[var(--text-secondary)]/40' }}" />
                                        <span class="truncate {{ $task->status === \App\Enums\TaskStatus::Completed ? 'line-through text-[var(--text-secondary)]' : 'text-[var(--text-primary)] font-medium' }}">{{ $task->title }}</span>
                                    </span>
                                    <span class="text-xs text-[var(--text-secondary)] tabular-nums shrink-0">{{ $task->due_date?->format('d M') ?? '-' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            </section>
        @endif

        {{-- Bottom 3-Column Equal Grid (Overview + matching sub-tabs) --}}
        <section class="grid grid-cols-1 {{ $activeTab === 'overview' ? 'lg:grid-cols-3' : 'lg:grid-cols-1' }} gap-6 items-stretch">
            {{-- Card 1: Progress Proyek --}}
            @if (in_array($activeTab, ['overview', 'projects'], true))
                <article class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 flex flex-col gap-4 shadow-xs">
                    <header class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-[var(--text-primary)]">{{ __('ourtask.reports.cards.project_progress') }}</h2>
                            <p class="text-xs text-[var(--text-secondary)] mt-0.5">{{ __('ourtask.reports.cards.project_progress_sub') }}</p>
                        </div>
                        <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-[#7655D9] dark:text-[#B69BFF] hover:underline shrink-0">
                            {{ __('ourtask.reports.cards.view_all') }}
                        </a>
                    </header>

                    @if ($activeProjects->isEmpty())
                        <p class="text-sm text-[var(--text-secondary)]">{{ __('ourtask.reports.cards.no_projects') }}</p>
                    @else
                        <ul class="space-y-4">
                            @foreach ($activeTab === 'projects' ? $activeProjects : $activeProjects->take(4) as $proj)
                                <li class="flex items-center gap-3">
                                    <span class="w-9 h-9 rounded-xl bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center shrink-0">
                                        <x-icon name="layers" class="w-4 h-4" />
                                    </span>
                                    <div class="flex-1 min-w-0 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2 text-xs font-semibold">
                                            <a href="{{ route('projects.show', $proj['id']) }}" class="text-[var(--text-primary)] hover:text-[#7655D9] truncate">{{ $proj['name'] }}</a>
                                            <span class="text-[var(--text-primary)] tabular-nums shrink-0">{{ $proj['percent'] }}%</span>
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-[var(--surface-secondary)] overflow-hidden">
                                            <div class="h-full rounded-full progress-gradient transition-all duration-300" style="width: {{ $proj['percent'] }}%;"></div>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endif

            {{-- Card 2: Konsistensi Habit --}}
            @if (in_array($activeTab, ['overview', 'habits'], true))
                <article class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 flex flex-col gap-4 shadow-xs">
                    <header class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-[var(--text-primary)]">{{ __('ourtask.reports.cards.habit_consistency') }}</h2>
                            <p class="text-xs text-[var(--text-secondary)] mt-0.5">{{ __('ourtask.reports.cards.habit_consistency_sub') }}</p>
                        </div>
                        <a href="{{ route('habits.index') }}" class="text-xs font-semibold text-[#7655D9] dark:text-[#B69BFF] hover:underline shrink-0">
                            {{ __('ourtask.reports.cards.view_detail') }}
                        </a>
                    </header>

                    @if ($habitRows->isEmpty())
                        <p class="text-sm text-[var(--text-secondary)]">{{ __('ourtask.reports.cards.no_habits') }}</p>
                    @else
                        <ul class="space-y-3.5">
                            @foreach ($activeTab === 'habits' ? $habitRows : $habitRows->take(4) as $habitRow)
                                <li class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-7 h-7 rounded-lg bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center shrink-0">
                                            <x-icon name="schedule" class="w-4 h-4" />
                                        </span>
                                        <span class="text-xs font-semibold text-[var(--text-primary)] truncate">{{ $habitRow['name'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <div class="flex items-center gap-0.5">
                                            @foreach ($habitRow['days'] as $done)
                                                @if ($done)
                                                    <span class="w-3.5 h-3.5 rounded-full bg-[#25B987] text-white flex items-center justify-center">
                                                        <x-icon name="check" class="w-2.5 h-2.5" />
                                                    </span>
                                                @else
                                                    <span class="w-3.5 h-3.5 rounded-full bg-[var(--surface-secondary)]"></span>
                                                @endif
                                            @endforeach
                                        </div>
                                        <span class="text-xs font-bold text-[var(--text-primary)] tabular-nums w-9 text-right">{{ $habitRow['rate'] }}%</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endif

            {{-- Card 3: Insights Mingguan --}}
            @if (in_array($activeTab, ['overview', 'insights', 'productivity'], true))
                <article class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 flex flex-col gap-4 shadow-xs">
                    <header class="flex items-center gap-2">
                        <x-icon name="auto_awesome" class="w-5 h-5 text-[#7655D9] dark:text-[#B69BFF] shrink-0" />
                        <h2 class="text-base font-bold text-[var(--text-primary)]">{{ __('ourtask.reports.cards.weekly_insights') }}</h2>
                    </header>

                    <ul class="space-y-2.5">
                        @foreach ($insights as $insight)
                            @php
                                $toneClasses = match ($insight['tone']) {
                                    'emerald' => 'bg-[#EDFCF5] text-[#25B987] dark:bg-[#104A39]/50 dark:text-[#75DDB4]',
                                    'amber' => 'bg-[#FFF6E5] text-[#D99016] dark:bg-[#3B2E14] dark:text-[#FBBF24]',
                                    default => 'bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF]',
                                };
                            @endphp
                            <li class="bg-[var(--surface-secondary)]/60 rounded-xl p-3 flex items-start gap-3">
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $toneClasses }}">
                                    <x-icon :name="$insight['icon']" class="w-4 h-4" />
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-xs font-bold text-[var(--text-primary)]">{{ $insight['title'] }}</h3>
                                    <p class="text-xs text-[var(--text-secondary)] mt-0.5 leading-relaxed">{{ $insight['description'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    @if ($activeTab === 'productivity')
                        <p class="text-[11px] text-[var(--text-secondary)] pt-1 border-t border-[var(--border)]">
                            {{ __('ourtask.reports.detail.score_formula') }}
                        </p>
                    @endif
                </article>
            @endif
        </section>
    </div>
</div>
