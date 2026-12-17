@php
    $todayCarbon = \Carbon\CarbonImmutable::parse($localToday);
    $scheduledTodayCount = $habitCards->where('is_scheduled_today', true)->count();
    $checkedTodayCount = $habitCards->where('is_scheduled_today', true)->where('checked_in_today', true)->count();

    // Weekly 7-day aggregation across active habits
    $weekStart = $todayCarbon->startOfWeek(\Carbon\CarbonImmutable::MONDAY);
    $weeklyDaysAgg = [];
    $weeklyActiveDays = 0;
    $weeklyScheduledTotal = 0;
    $weeklyCompletedTotal = 0;

    for ($i = 0; $i < 7; $i++) {
        $d = $weekStart->addDays($i);
        $dStr = $d->toDateString();
        $sched = 0;
        $done = 0;
        foreach ($habitCards as $c) {
            $dayEntry = collect($c['weekly']['days'] ?? [])->firstWhere('date', $dStr);
            if ($dayEntry) {
                if ($dayEntry['scheduled']) {
                    $sched++;
                }
                if ($dayEntry['completed']) {
                    $done++;
                }
            }
        }
        $pct = $sched > 0 ? (int) round(($done / $sched) * 100) : ($done > 0 ? 100 : 0);
        if ($done > 0) {
            $weeklyActiveDays++;
        }
        $weeklyScheduledTotal += $sched;
        $weeklyCompletedTotal += $done;
        $weeklyDaysAgg[] = [
            'label' => $d->translatedFormat('D d'),
            'short' => $d->translatedFormat('D'),
            'pct' => $pct,
            'done' => $done,
            'is_today' => $dStr === $localToday,
        ];
    }

    $weeklyOverallPct = $weeklyScheduledTotal > 0 ? (int) round(($weeklyCompletedTotal / $weeklyScheduledTotal) * 100) : 0;
    $weekRangeLabel = $weekStart->translatedFormat('M d').' – '.$weekStart->addDays(6)->translatedFormat('M d');

    // Monthly calendar grid + completed dates set
    $calAnchor = \Carbon\CarbonImmutable::create($calendarYear, $calendarMonth, 1);
    $daysInMonth = $calAnchor->daysInMonth;
    $startPad = ($calAnchor->dayOfWeekIso - 1); // 0 for Monday
    $completedDatesMap = [];
    foreach ($habitCards as $c) {
        foreach ($c['habit']->logs as $log) {
            if ($log->status === \App\Enums\HabitLogStatus::Completed) {
                $completedDatesMap[$log->scheduled_local_date->toDateString()] = true;
            }
        }
    }

    // Best habit this week for Insights
    $bestCard = $habitCards->sortByDesc(fn (array $c): int => (int) ($c['weekly']['completed_count'] ?? 0))->first();
    $bestHabitName = $bestCard ? $bestCard['habit']->name : null;
    $bestHabitDone = $bestCard ? (int) ($bestCard['weekly']['completed_count'] ?? 0) : 0;
    $bestHabitTotal = $bestCard ? max(1, (int) ($bestCard['weekly']['scheduled_count'] ?? 7)) : 7;
@endphp

<div class="max-w-[1200px] w-full mx-auto px-4 sm:px-6 lg:px-7 pt-5 pb-28 lg:pb-10 flex flex-col gap-5 sm:gap-6">
    {{-- Page Header (Stitch Desktop & Mobile) --}}
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <h1 class="font-headline text-2xl sm:text-headline-lg text-light-on-surface dark:text-dark-on-surface leading-tight">
                {{ __('ourtask.habits.title') }}
            </h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                {{ __('ourtask.habits.subtitle') }}
            </p>
        </div>

        <div class="hidden sm:flex items-center gap-3 shrink-0">
            <span class="inline-flex items-center gap-2 h-10 px-3.5 rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-xs font-semibold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                <svg class="w-4 h-4 text-light-on-surface-muted" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 0 1 7.5 3v1.5h9V3A.75.75 0 0 1 18 3v1.5h.75a3 3 0 0 1 3 3v11.25a3 3 0 0 1-3 3H5.25a3 3 0 0 1-3-3V7.5a3 3 0 0 1 3-3H6V3a.75.75 0 0 1 .75-.75Zm13.5 9a1.5 1.5 0 0 0-1.5-1.5H5.25a1.5 1.5 0 0 0-1.5 1.5v7.5a1.5 1.5 0 0 0 1.5 1.5h13.5a1.5 1.5 0 0 0 1.5-1.5v-7.5Z" clip-rule="evenodd" />
                </svg>
                <span>{{ $todayCarbon->translatedFormat('D, M d, Y') }}</span>
            </span>

            <button type="button"
                    wire:click="openCreateModal"
                    class="inline-flex items-center gap-2 h-10 px-4 rounded-lg btn-primary-gradient text-xs sm:text-sm font-semibold shadow-sm shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M12 3.75a.75.75 0 0 1 .75.75v6.75h6.75a.75.75 0 0 1 0 1.5h-6.75v6.75a.75.75 0 0 1-1.5 0v-6.75H4.5a.75.75 0 0 1 0-1.5h6.75V4.5a.75.75 0 0 1 .75-.75Z" clip-rule="evenodd" />
                </svg>
                <span>{{ __('ourtask.habits.add_habit') }}</span>
            </button>
        </div>
    </header>

    {{-- 4 Sub-navigation Tab Pills (No Visible Scrollbar on Mobile) --}}
    <div class="flex overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden items-center gap-2 -mx-4 px-4 sm:mx-0 sm:px-0 pb-1 whitespace-nowrap" role="tablist" aria-label="Habits views">
        @foreach([
            'overview' => __('ourtask.habits.tab_overview'),
            'my_habits' => __('ourtask.habits.tab_my_habits'),
            'calendar' => __('ourtask.habits.tab_calendar'),
            'analytics' => __('ourtask.habits.tab_analytics'),
        ] as $tKey => $tLabel)
            <button type="button"
                    role="tab"
                    wire:click="setTab('{{ $tKey }}')"
                    aria-selected="{{ $activeTab === $tKey ? 'true' : 'false' }}"
                    class="px-4 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === $tKey ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface' }}">
                {{ $tLabel }}
            </button>
        @endforeach
    </div>

    {{-- Mobile KPI Layout (1 Full-Width Today's Progress + 2-Col Streak & Weekly Consistency) --}}
    <section class="flex flex-col gap-3 lg:hidden" aria-label="Habit metrics mobile">
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 flex items-center gap-4">
            @php $ringDash = round(($todayProgressPct / 100) * 150.8, 1); @endphp
            <div class="relative w-12 h-12 aspect-square shrink-0 flex items-center justify-center">
                <svg class="w-full h-full -rotate-90 block" viewBox="0 0 60 60" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                    <circle cx="30" cy="30" r="24" fill="none" stroke="currentColor" class="text-light-surface-subtle dark:text-dark-surface-subtle" stroke-width="4"></circle>
                    <circle cx="30" cy="30" r="24" fill="none" stroke="#25B987" stroke-width="4" stroke-dasharray="{{ $ringDash }} 150.8" stroke-linecap="round"></circle>
                </svg>
                <span class="absolute text-xs font-bold leading-none tracking-tight text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $todayProgressPct }}%</span>
            </div>
            <div class="min-w-0">
                <h2 class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.todays_progress') }}</h2>
                <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums mt-0.5">
                    {{ __('ourtask.habits.habits_completed_today', ['done' => $checkedTodayCount, 'total' => $scheduledTodayCount]) }}
                </p>
            </div>
        </article>

        <div class="grid grid-cols-2 gap-3">
            <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-3.5 flex items-center gap-2.5">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-[#FFF6E5] dark:bg-[#3B2E17] text-[#F59E0B] flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 0 0-1.071-.136 9.742 9.742 0 0 0-3.539 6.176 7.547 7.547 0 0 1-1.705-1.715.75.75 0 0 0-1.152-.082A9 9 0 1 0 15.68 4.534a7.46 7.46 0 0 1-2.717-2.248Z" clip-rule="evenodd" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums truncate">{{ $stats['current_streak'] }} {{ trans_choice('ourtask.habits.days_count_unit', $stats['current_streak']) }}</p>
                    <p class="text-[11px] text-light-on-surface-muted truncate">{{ __('ourtask.habits.current_streak') }}</p>
                </div>
            </article>

            <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-3.5 flex items-center gap-2.5">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-[#EDE7FF] dark:bg-[#30205F] text-[#7655D9] dark:text-[#D4C5FF] flex items-center justify-center">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M18.375 2.25c-1.035 0-1.875.84-1.875 1.875v15.75c0 1.035.84 1.875 1.875 1.875h.75c1.035 0 1.875-.84 1.875-1.875V4.125c0-1.036-.84-1.875-1.875-1.875h-.75ZM9.75 8.625c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-.75a1.875 1.875 0 0 1-1.875-1.875V8.625ZM3 13.125c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v6.75c0 1.035-.84 1.875-1.875 1.875h-.75A1.875 1.875 0 0 1 3 19.875v-6.75Z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums truncate">{{ $weeklyOverallPct }}%</p>
                    <p class="text-[11px] text-light-on-surface-muted truncate">{{ __('ourtask.habits.weekly_consistency') }}</p>
                </div>
            </article>
        </div>
    </section>

    {{-- Desktop 4-Column KPI Row (100% Stitch Design) --}}
    <section class="hidden lg:grid lg:grid-cols-4 gap-4 items-stretch" aria-label="Habit metrics">
        {{-- KPI 1: Today's Progress --}}
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-4 flex items-center gap-3.5">
            @php $ringDash = round(($todayProgressPct / 100) * 150.8, 1); @endphp
            <div class="relative w-12 h-12 aspect-square shrink-0 flex items-center justify-center">
                <svg class="w-full h-full -rotate-90 block" viewBox="0 0 60 60" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                    <circle cx="30" cy="30" r="24" fill="none" stroke="currentColor" class="text-light-surface-subtle dark:text-dark-surface-subtle" stroke-width="4"></circle>
                    <circle cx="30" cy="30" r="24" fill="none" stroke="#25B987" stroke-width="4" stroke-dasharray="{{ $ringDash }} 150.8" stroke-linecap="round"></circle>
                </svg>
                <span class="absolute text-xs font-bold leading-none tracking-tight text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $todayProgressPct }}%</span>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-light-on-surface-muted truncate">{{ __('ourtask.habits.todays_progress') }}</p>
                <p class="font-headline text-xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $todayProgressPct }}%</p>
                <p class="text-[11px] text-light-on-surface-muted tabular-nums truncate">
                    {{ __('ourtask.habits.habits_completed_today', ['done' => $checkedTodayCount, 'total' => $scheduledTodayCount]) }}
                </p>
            </div>
        </article>

        {{-- KPI 2: Active Habits --}}
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-4 flex items-center gap-3.5">
            <span class="w-11 h-11 shrink-0 rounded-xl bg-[#EDE7FF] dark:bg-[#30205F] text-[#7655D9] dark:text-[#D4C5FF] flex items-center justify-center">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M11.644 1.59a.75.75 0 0 1 .712 0l9.75 5.25a.75.75 0 0 1 0 1.32l-9.75 5.25a.75.75 0 0 1-.712 0l-9.75-5.25a.75.75 0 0 1 0-1.32l9.75-5.25Z" />
                    <path d="m3.265 10.602 7.668 4.129a2.25 2.25 0 0 0 2.134 0l7.668-4.13 1.37.739a.75.75 0 0 1 0 1.32l-9.75 5.25a.75.75 0 0 1-.71 0l-9.75-5.25a.75.75 0 0 1 0-1.32l1.37-.738Z" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-light-on-surface-muted truncate">{{ __('ourtask.habits.active_habits') }}</p>
                <p class="font-headline text-xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                    {{ $quota['used'] }}@if(! $quota['is_pro']) / {{ $quota['limit'] }}@endif
                </p>
                <p class="text-[11px] text-light-on-surface-muted truncate">
                    {{ $quota['is_pro'] ? __('ourtask.habits.pro_plan_unlimited') : __('ourtask.habits.free_plan_limit') }}
                </p>
            </div>
        </article>

        {{-- KPI 3: Current Streak --}}
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-4 flex items-center gap-3.5">
            <span class="w-11 h-11 shrink-0 rounded-xl bg-[#FFF6E5] dark:bg-[#3B2E17] text-[#F59E0B] flex items-center justify-center">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 0 0-1.071-.136 9.742 9.742 0 0 0-3.539 6.176 7.547 7.547 0 0 1-1.705-1.715.75.75 0 0 0-1.152-.082A9 9 0 1 0 15.68 4.534a7.46 7.46 0 0 1-2.717-2.248Z" clip-rule="evenodd" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-light-on-surface-muted truncate">{{ __('ourtask.habits.current_streak') }}</p>
                <p class="font-headline text-xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                    {{ $stats['current_streak'] }} {{ trans_choice('ourtask.habits.days_count_unit', $stats['current_streak']) }}
                </p>
                <p class="text-[11px] text-light-on-surface-muted truncate">
                    {{ __('ourtask.habits.longest_streak_label', ['count' => $stats['best_streak']]) }}
                </p>
            </div>
        </article>

        {{-- KPI 4: Weekly Consistency --}}
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-4 flex items-center gap-3.5">
            <span class="w-11 h-11 shrink-0 rounded-xl bg-[#EDE7FF] dark:bg-[#30205F] text-[#7655D9] dark:text-[#D4C5FF] flex items-center justify-center">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M18.375 2.25c-1.035 0-1.875.84-1.875 1.875v15.75c0 1.035.84 1.875 1.875 1.875h.75c1.035 0 1.875-.84 1.875-1.875V4.125c0-1.036-.84-1.875-1.875-1.875h-.75ZM9.75 8.625c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v11.25c0 1.035-.84 1.875-1.875 1.875h-.75a1.875 1.875 0 0 1-1.875-1.875V8.625ZM3 13.125c0-1.036.84-1.875 1.875-1.875h.75c1.036 0 1.875.84 1.875 1.875v6.75c0 1.035-.84 1.875-1.875 1.875h-.75A1.875 1.875 0 0 1 3 19.875v-6.75Z" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold text-light-on-surface-muted truncate">{{ __('ourtask.habits.weekly_consistency') }}</p>
                <p class="font-headline text-xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $weeklyOverallPct }}%</p>
                <p class="text-[11px] text-light-on-surface-muted tabular-nums truncate">
                    {{ __('ourtask.habits.days_of_week_ratio', ['done' => $weeklyActiveDays]) }}
                </p>
            </div>
        </article>
    </section>

    {{-- TAB 1: OVERVIEW (100% Stitch Asymmetric 2x2 Grid) --}}
    @if($activeTab === 'overview')
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            {{-- Left Top: My Habits Slim Rows (8 cols) --}}
            <article class="lg:col-span-8 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 sm:p-5 flex flex-col gap-3 h-full">
                <header class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.habits.my_habits') }}
                    </h2>
                    @if(! $quota['is_pro'])
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EDFCF5] dark:bg-[#082E23] text-[#168F69] dark:text-emerald-400 tabular-nums">
                            {{ __('ourtask.habits.free_plan_badge', ['used' => $quota['used'], 'limit' => $quota['limit']]) }}
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EDE7FF] dark:bg-[#30205F] text-[#7655D9] dark:text-[#D4C5FF]">
                            {{ __('ourtask.habits.pro_unlimited_badge') }}
                        </span>
                    @endif
                </header>

                @if($habitCards->isEmpty())
                    <x-empty-state icon="bolt" :message="__('ourtask.habits.empty')" />
                @else
                    <div class="divide-y divide-light-border/60 dark:divide-dark-border/60">
                        @foreach($habitCards as $card)
                            @php
                                $habit = $card['habit'];
                                $streaks = $card['streaks'];
                                $weekly = $card['weekly'];
                                $checkedToday = $card['checked_in_today'];
                                $scheduledToday = $card['is_scheduled_today'];
                                $habitColor = $habit->color ?: '#7655D9';
                                $habitIcon = $habit->icon ?: 'check_circle';
                                $catLabel = $habit->category?->label() ?? __('ourtask.habits.categories.personal_growth');
                                $freqValue = $habit->activeSchedule?->frequency_type?->value ?? $habit->frequency?->value ?? 'daily';
                                $freqLabel = __('ourtask.habits.frequencies.'.$freqValue);
                                $fiveDays = array_slice($weekly['days'] ?? [], 0, 5);
                            @endphp
                            <div wire:key="overview-row-{{ $habit->id }}" class="py-3 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <a href="{{ route('habits.show', $habit) }}"
                                       class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center"
                                       style="background-color: {{ $habitColor }}1A; color: {{ $habitColor }};">
                                        <x-icon :name="$habitIcon" class="w-5 h-5" />
                                    </a>
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('habits.show', $habit) }}"
                                           class="block font-label text-sm font-semibold text-light-on-surface dark:text-dark-on-surface hover:text-[#7655D9] truncate">
                                            {{ $habit->name }}
                                        </a>
                                        <p class="text-xs text-light-on-surface-muted truncate">
                                            {{ $catLabel }} • {{ $habit->target_value && $habit->target_unit ? $habit->target_value.' '.$habit->target_unit : $freqLabel }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#FFF0F1] dark:bg-[#3D1B22] text-[#E05260] text-[11px] font-semibold tabular-nums">
                                        <svg class="w-3.5 h-3.5 text-[#F59E0B]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 0 0-1.071-.136 9.742 9.742 0 0 0-3.539 6.176 7.547 7.547 0 0 1-1.705-1.715.75.75 0 0 0-1.152-.082A9 9 0 1 0 15.68 4.534a7.46 7.46 0 0 1-2.717-2.248Z" clip-rule="evenodd" />
                                        </svg>
                                        <span>{{ $streaks['current_streak'] }} {{ trans_choice('ourtask.habits.days_count_unit', $streaks['current_streak']) }}</span>
                                    </span>

                                    {{-- 5 Progress Dots --}}
                                    <div class="hidden sm:flex items-center gap-1" aria-hidden="true">
                                        @foreach($fiveDays as $fd)
                                            @if($fd['completed'])
                                                <span class="w-5 h-5 rounded-full bg-[#25B987] text-white flex items-center justify-center">
                                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" /></svg>
                                                </span>
                                            @else
                                                <span class="w-5 h-5 rounded-full bg-[#E4DFF5] dark:bg-dark-surface-subtle"></span>
                                            @endif
                                        @endforeach
                                    </div>

                                    @if(! $habit->isArchived() && $scheduledToday)
                                        <button type="button"
                                                wire:click="quickCheckIn({{ $habit->id }})"
                                                aria-label="{{ $habit->name }}"
                                                class="w-6 h-6 rounded-sm flex items-center justify-center transition {{ $checkedToday ? 'bg-[#25B987] text-white' : 'border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface hover:border-[#25B987]' }}">
                                            @if($checkedToday)
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" /></svg>
                                            @endif
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>

            {{-- Right Top: Habit Calendar (4 cols) --}}
            <article class="lg:col-span-4 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 sm:p-5 flex flex-col gap-3 h-full">
                <header class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.habit_calendar') }}</h2>
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="previousMonth" aria-label="{{ __('ourtask.calendar.prev') }}" class="p-1.5 rounded-lg hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                        </button>
                        <span class="text-xs font-semibold tabular-nums px-1">{{ $calAnchor->translatedFormat('M Y') }}</span>
                        <button type="button" wire:click="nextMonth" aria-label="{{ __('ourtask.calendar.next') }}" class="p-1.5 rounded-lg hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                        </button>
                    </div>
                </header>

                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-semibold text-light-on-surface-muted">
                    <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center">
                    @for($pad = 0; $pad < $startPad; $pad++)
                        <span></span>
                    @endfor
                    @for($dayNum = 1; $dayNum <= $daysInMonth; $dayNum++)
                        @php
                            $dStr = $calAnchor->day($dayNum)->toDateString();
                            $isDone = isset($completedDatesMap[$dStr]);
                            $isTod = $dStr === $localToday;
                        @endphp
                        <div class="flex flex-col items-center gap-0.5">
                            <span class="w-7 h-7 mx-auto rounded-full flex items-center justify-center text-[11px] font-semibold tabular-nums {{ $isTod ? 'bg-[#7655D9] text-white' : ($isDone ? 'bg-[#25B987] text-white' : 'text-light-on-surface-muted') }}">
                                @if($isDone && ! $isTod)
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" /></svg>
                                @else
                                    {{ $dayNum }}
                                @endif
                            </span>
                            @if($isTod && $isDone)
                                <span class="w-1.5 h-1.5 rounded-full bg-[#25B987]"></span>
                            @endif
                        </div>
                    @endfor
                </div>
            </article>
        </section>

        {{-- Bottom Asymmetric Grid: Weekly Progress + Insights --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            {{-- Left Bottom: Weekly Progress (8 cols) --}}
            <article class="lg:col-span-8 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 sm:p-5 flex flex-col justify-between gap-4 h-full">
                <header class="flex items-center justify-between gap-3">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.weekly_progress') }}</h2>
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-light-on-surface-muted tabular-nums">{{ $weekRangeLabel }}</span>
                        <span class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $weeklyOverallPct }}%</span>
                    </div>
                </header>

                <div class="grid grid-cols-7 gap-2 sm:gap-3 items-end h-36 pt-3">
                    @foreach($weeklyDaysAgg as $wd)
                        @php
                            $barH = max(20, (int) round(($wd['pct'] / 100) * 100));
                            $opacity = $wd['pct'] >= 90 ? 'bg-[#25B987]' : ($wd['pct'] >= 50 ? 'bg-[#25B987]/80' : ($wd['pct'] > 0 ? 'bg-[#25B987]/55' : 'bg-[#E4DFF5] dark:bg-dark-surface-subtle'));
                        @endphp
                        <div class="flex flex-col items-center gap-1.5 h-full justify-end min-w-0">
                            <div class="w-full max-w-[34px] rounded-lg flex items-end justify-center pb-1.5 text-white {{ $opacity }}" style="height: {{ $barH }}%;">
                                @if($wd['done'] > 0)
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" /></svg>
                                @endif
                            </div>
                            <span class="text-[10px] sm:text-[11px] font-medium tabular-nums truncate {{ $wd['is_today'] ? 'text-[#7655D9] font-bold' : 'text-light-on-surface-muted' }}">
                                {{ $wd['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </article>

            {{-- Right Bottom: Insights (4 cols) --}}
            <article class="lg:col-span-4 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 sm:p-5 flex flex-col gap-3.5 h-full">
                <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.insights') }}</h2>

                <div class="space-y-3 text-xs">
                    @if($bestHabitName)
                        <div class="flex items-start gap-3">
                            <span class="w-9 h-9 shrink-0 rounded-lg bg-[#EDF4FF] dark:bg-blue-950/40 text-[#4385E8] flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M15.22 6.268a.75.75 0 0 1 .968-.431l5.942 2.28a.75.75 0 0 1 .431.97l-2.28 5.94a.75.75 0 1 1-1.4-.537l1.63-4.251-1.086.484a11.2 11.2 0 0 0-5.45 5.173.75.75 0 0 1-1.199.19L9 12.312l-6.22 6.22a.75.75 0 0 1-1.06-1.061l6.75-6.75a.75.75 0 0 1 1.06 0l3.606 3.606a12.695 12.695 0 0 1 5.68-4.974l1.086-.483-4.251-1.632a.75.75 0 0 1-.432-.97Z" clip-rule="evenodd" /></svg>
                            </span>
                            <p class="leading-relaxed">
                                {{ __('ourtask.habits.insight_best_habit') }}
                                <strong class="font-semibold">{{ $bestHabitName }} ({{ $bestHabitDone }}/{{ $bestHabitTotal }})</strong>
                            </p>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-9 h-9 shrink-0 rounded-lg bg-[#EDE7FF] dark:bg-[#30205F] text-[#7655D9] dark:text-[#D4C5FF] flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25Zm0 3a6.75 6.75 0 1 0 0 13.5 6.75 6.75 0 0 0 0-13.5Zm0 3.75a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z" clip-rule="evenodd" /></svg>
                            </span>
                            <p class="leading-relaxed">
                                {{ __('ourtask.habits.insight_closer_perfect', ['pct' => $weeklyOverallPct]) }}
                            </p>
                        </div>
                        <div class="flex items-start gap-3">
                            <span class="w-9 h-9 shrink-0 rounded-lg bg-[#FFF6E5] dark:bg-[#3B2E17] text-[#F59E0B] flex items-center justify-center">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" /></svg>
                            </span>
                            <p class="leading-relaxed">
                                {{ __('ourtask.habits.insight_active_streak', ['count' => $stats['current_streak']]) }}
                            </p>
                        </div>
                    @else
                        <p class="text-light-on-surface-muted">{{ __('ourtask.habits.insight_no_data') }}</p>
                    @endif
                </div>
            </article>
        </section>

        {{-- Mobile Full-Width Add Habit CTA (Stitch Mobile Frame) --}}
        <button type="button"
                wire:click="openCreateModal"
                class="sm:hidden w-full py-3 px-4 rounded-xl btn-primary-gradient text-sm font-semibold flex items-center justify-center gap-2 shadow-sm">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M12 3.75a.75.75 0 0 1 .75.75v6.75h6.75a.75.75 0 0 1 0 1.5h-6.75v6.75a.75.75 0 0 1-1.5 0v-6.75H4.5a.75.75 0 0 1 0-1.5h6.75V4.5a.75.75 0 0 1 .75-.75Z" clip-rule="evenodd" />
            </svg>
            <span>{{ __('ourtask.habits.add_habit') }}</span>
        </button>

    {{-- TAB 2: MY HABITS (Full Search, Filters & Cards) --}}
    @elseif($activeTab === 'my_habits')
        <section class="space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center gap-2.5 lg:gap-3">
                <div class="relative flex-1 min-w-0">
                    <span class="text-light-on-surface-muted dark:text-dark-on-surface-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="search"
                           wire:model.live.debounce.250ms="search"
                           placeholder="{{ __('ourtask.habits.search_placeholder') }}"
                           class="w-full pl-9 pr-3 py-2 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-sm text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:flex lg:flex-row lg:items-center gap-2 shrink-0">
                    <x-custom-select model="categoryFilter" :options="$categoryOptions" :placeholder="__('ourtask.habits.all_categories')" :compact="true" minWidth="w-full lg:w-[165px]" />
                    <x-custom-select model="frequencyFilter" :options="$frequencyOptions" :placeholder="__('ourtask.habits.all_frequencies')" :compact="true" minWidth="w-full lg:w-[155px]" />
                    <div class="col-span-2 sm:col-span-1">
                        <x-custom-select model="statusFilter" :options="$statusOptions" :placeholder="__('ourtask.habits.status_active')" :compact="true" minWidth="w-full lg:w-[135px]" />
                    </div>
                </div>
            </div>

            @if($habitCards->isEmpty())
                <x-empty-state icon="bolt" :message="__('ourtask.habits.empty')" />
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
                    @foreach($habitCards as $card)
                        @php
                            $habit = $card['habit'];
                            $streaks = $card['streaks'];
                            $weekly = $card['weekly'];
                            $checkedToday = $card['checked_in_today'];
                            $scheduledToday = $card['is_scheduled_today'];
                            $habitColor = $habit->color ?: '#7655D9';
                            $habitIcon = $habit->icon ?: 'check_circle';
                            $catLabel = $habit->category?->label() ?? __('ourtask.habits.categories.personal_growth');
                            $freqValue = $habit->activeSchedule?->frequency_type?->value ?? $habit->frequency?->value ?? 'daily';
                            $freqLabel = __('ourtask.habits.frequencies.'.$freqValue);
                        @endphp
                        <article wire:key="habit-card-{{ $habit->id }}"
                                 x-data="{ menuOpen: false }"
                                 class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-[#B69BFF] dark:hover:border-[#6A48D7] transition-colors">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <a href="{{ route('habits.show', $habit) }}"
                                       class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center text-white shadow-sm"
                                       style="background-color: {{ $habitColor }};">
                                        <x-icon :name="$habitIcon" class="w-5 h-5" />
                                    </a>
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('habits.show', $habit) }}"
                                           class="block font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple break-words line-clamp-1">
                                            {{ $habit->name }}
                                        </a>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">{{ $catLabel }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted">{{ $freqLabel }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D99016] tabular-nums">
                                        <x-icon name="local_fire_department" class="w-3.5 h-3.5" />
                                        <span>{{ $streaks['current_streak'] }}</span>
                                    </span>
                                    <div class="relative">
                                        <button type="button" @click="menuOpen = !menuOpen" @click.outside="menuOpen = false" class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted hover:bg-light-surface-subtle">
                                            <x-icon name="more_vert" class="w-4 h-4" />
                                        </button>
                                        <div x-cloak x-show="menuOpen" x-transition class="absolute right-0 mt-1.5 w-40 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-lg p-1.5 z-30 space-y-0.5">
                                            <a href="{{ route('habits.show', $habit) }}" class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium hover:bg-light-surface-subtle">{{ __('ourtask.habits.view_detail') }}</a>
                                            <button type="button" wire:click="openEditModal({{ $habit->id }})" @click="menuOpen = false" class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium hover:bg-light-surface-subtle">{{ __('ourtask.habits.edit_short') }}</button>
                                            @if($habit->isArchived())
                                                <button type="button" wire:click="unarchiveHabit({{ $habit->id }})" @click="menuOpen = false" class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-[#25B987]">{{ __('ourtask.habits.unarchive') }}</button>
                                            @else
                                                <button type="button" wire:click="archiveHabit({{ $habit->id }})" @click="menuOpen = false" class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium hover:bg-light-surface-subtle">{{ __('ourtask.habits.archive') }}</button>
                                            @endif
                                            <button type="button" wire:click="confirmDeleteHabit({{ $habit->id }})" @click="menuOpen = false" class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-[#E05260]">{{ __('ourtask.habits.delete') }}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-7 gap-1.5 pt-2 border-t border-light-border/60 dark:border-dark-border/60">
                                @foreach($weekly['days'] as $day)
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="text-[10px] font-semibold text-light-on-surface-muted">{{ $day['short_label'] }}</span>
                                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-bold {{ $day['completed'] ? 'bg-[#25B987] text-white' : ($day['scheduled'] ? ($day['is_today'] ? 'ring-2 ring-[#7655D9] bg-[#F4F2FC] text-[#7655D9]' : 'bg-light-surface-subtle text-light-on-surface-muted') : 'border border-dashed border-light-border text-light-on-surface-muted/40') }}">
                                            @if($day['completed']) <x-icon name="check" class="w-3.5 h-3.5" /> @else · @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            @if(! $habit->isArchived())
                                <div class="pt-1 flex items-center justify-between gap-3">
                                    <span class="text-xs text-light-on-surface-muted">{{ $scheduledToday ? __('ourtask.habits.scheduled_today') : __('ourtask.habits.off_schedule_today') }}</span>
                                    @if($scheduledToday)
                                        <button type="button" wire:click="quickCheckIn({{ $habit->id }})" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $checkedToday ? 'bg-[#25B987] text-white' : 'bg-[#F4F2FC] text-[#7655D9]' }}">
                                            <x-icon name="{{ $checkedToday ? 'check_circle' : 'radio_button_unchecked' }}" class="w-4 h-4" />
                                            <span>{{ $checkedToday ? __('ourtask.habits.done_today') : __('ourtask.habits.check_in_today') }}</span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

    {{-- TAB 3: CALENDAR --}}
    @elseif($activeTab === 'calendar')
        <section class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 space-y-4">
            <header class="flex items-center justify-between">
                <h2 class="font-headline text-base font-bold">{{ __('ourtask.habits.habit_calendar') }}</h2>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="previousMonth" class="p-1.5 rounded-lg border border-light-border"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg></button>
                    <span class="text-sm font-semibold tabular-nums">{{ $calAnchor->translatedFormat('F Y') }}</span>
                    <button type="button" wire:click="nextMonth" class="p-1.5 rounded-lg border border-light-border"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg></button>
                </div>
            </header>
            <div class="grid grid-cols-7 gap-2 text-center text-xs font-semibold text-light-on-surface-muted">
                <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
            </div>
            <div class="grid grid-cols-7 gap-2 text-center">
                @for($pad = 0; $pad < $startPad; $pad++) <span></span> @endfor
                @for($dayNum = 1; $dayNum <= $daysInMonth; $dayNum++)
                    @php $dStr = $calAnchor->day($dayNum)->toDateString(); $isDone = isset($completedDatesMap[$dStr]); $isTod = $dStr === $localToday; @endphp
                    <div class="h-10 rounded-xl flex flex-col items-center justify-center gap-0.5 text-xs font-semibold tabular-nums {{ $isTod ? 'bg-[#7655D9] text-white' : ($isDone ? 'bg-[#EDFCF5] text-[#168F69] border border-[#25B987]/40' : 'bg-light-canvas dark:bg-dark-surface-subtle text-light-on-surface-muted') }}">
                        <span class="leading-none">{{ $dayNum }}</span>
                        @if($isDone)
                            <span class="w-1.5 h-1.5 rounded-full bg-[#25B987] {{ $isTod ? 'ring-1 ring-white' : '' }}"></span>
                        @endif
                    </div>
                @endfor
            </div>
        </section>

    {{-- TAB 4: ANALYTICS --}}
    @else
        <section class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 space-y-4">
            <h2 class="font-headline text-base font-bold">{{ __('ourtask.habits.tab_analytics') }}</h2>
            <div class="space-y-3">
                @forelse($habitCards as $card)
                    @php $h = $card['habit']; $done = (int) ($card['weekly']['completed_count'] ?? 0); $tot = max(1, (int) ($card['weekly']['scheduled_count'] ?? 7)); $pct = (int) round(($done / $tot) * 100); @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold">{{ $h->name }}</span>
                            <span class="tabular-nums font-bold text-[#25B987]">{{ $pct }}% ({{ $done }}/{{ $tot }})</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-light-surface-subtle overflow-hidden">
                            <div class="h-full rounded-full bg-[#25B987]" style="width: {{ $pct }}%;"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.habits.empty') }}</p>
                @endforelse
            </div>
        </section>
    @endif

    {{-- Create / Edit Habit Modal --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs p-0 sm:p-4"
             role="dialog" aria-modal="true">
            <div class="w-full sm:max-w-2xl h-full sm:h-auto sm:max-h-[90vh] overflow-y-auto bg-light-surface dark:bg-dark-surface sm:rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ $editingHabitId ? __('ourtask.habits.edit_title') : __('ourtask.habits.create_title') }}
                    </h2>
                    <button type="button" wire:click="closeModal"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="saveHabit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.name') }} <span class="text-[#E05260]">*</span>
                        </label>
                        <input type="text" wire:model="name" required maxlength="150"
                               placeholder="{{ __('ourtask.habits.name_placeholder') }}"
                               class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                        @error('name') <p class="mt-1 text-xs text-[#E05260]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.description') }}
                        </label>
                        <textarea wire:model="description" rows="2"
                                  placeholder="{{ __('ourtask.habits.description_placeholder') }}"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.category_label') }}
                            </label>
                            <x-custom-select model="category" :options="$formCategoryOptions" minWidth="w-full" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.frequency') }}
                            </label>
                            <x-custom-select model="frequencyType" :options="$formFrequencyOptions" minWidth="w-full" />
                        </div>
                    </div>

                    @if($frequencyType !== 'daily')
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.schedule_days') }}
                            </label>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                                    @php $activeDay = in_array($day, array_map('intval', $weekdays), true); @endphp
                                    <button type="button"
                                            wire:click="toggleWeekday({{ $day }})"
                                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition {{ $activeDay ? 'bg-[#7655D9] text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                                        {{ __('ourtask.habits.days.'.$day) }}
                                    </button>
                                @endforeach
                            </div>
                            @error('weekdays') <p class="mt-1 text-xs text-[#E05260]">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 overflow-visible">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.target_value') }}
                            </label>
                            <input type="number" wire:model="targetValue" min="1"
                                   class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.target_unit') }}
                            </label>
                            <input type="text" wire:model="targetUnit" maxlength="40"
                                   placeholder="{{ __('ourtask.habits.target_unit_placeholder') }}"
                                   class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                        </div>
                        <div class="overflow-visible">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.start_date') }}
                            </label>
                            <x-custom-date-picker
                                model="startDate"
                                :placeholder="__('ourtask.habits.select_start_date')"
                                position="top"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.color') }}
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach($colorPalette as $hex)
                                    <button type="button"
                                            wire:click="$set('color', '{{ $hex }}')"
                                            class="w-7 h-7 rounded-full transition-transform {{ strtoupper($color) === strtoupper($hex) ? 'ring-2 ring-offset-2 ring-[#7655D9] scale-110' : 'hover:scale-105' }}"
                                            style="background-color: {{ $hex }};"></button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.icon') }}
                            </label>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach($iconPalette as $ic)
                                    <button type="button"
                                            wire:click="$set('icon', '{{ $ic }}')"
                                            class="w-8 h-8 rounded-lg flex items-center justify-center transition {{ $icon === $ic ? 'bg-[#7655D9] text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted' }}">
                                        <x-icon :name="$ic" class="w-4 h-4" />
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-xl bg-light-surface-subtle/60 dark:bg-dark-surface-subtle/60">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-light-on-surface dark:text-dark-on-surface cursor-pointer">
                            <input type="checkbox" wire:model.live="reminderEnabled" class="rounded text-[#7655D9] focus:ring-[#7655D9]">
                            <span>{{ __('ourtask.habits.reminder_enable') }}</span>
                        </label>
                        @if($reminderEnabled)
                            <input type="time" wire:model="reminderTime"
                                   class="rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface px-3 py-1.5 text-xs text-light-on-surface dark:text-dark-on-surface">
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.notes') }}
                        </label>
                        <textarea wire:model="notes" rows="2"
                                  placeholder="{{ __('ourtask.habits.notes_placeholder') }}"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                        <x-secondary-button type="button" wire:click="closeModal">
                            {{ __('ourtask.actions.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="saveHabit">
                            {{ $editingHabitId ? __('ourtask.habits.save') : __('ourtask.habits.create_habit') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <h3 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.habits.delete_modal_title', ['name' => $deletingHabitName]) }}
                </h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.habits.delete_modal_body') }}
                </p>
                <div class="flex justify-end gap-2 pt-2">
                    <x-secondary-button type="button" wire:click="$set('showDeleteModal', false)">
                        {{ __('ourtask.actions.cancel') }}
                    </x-secondary-button>
                    <button type="button"
                            wire:click="deleteHabit"
                            class="px-4 py-2 rounded-full bg-[#E05260] hover:bg-[#C93B49] text-white text-xs font-semibold transition">
                        {{ __('ourtask.habits.delete') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Upgrade to Pro Modal --}}
    @if($showUpgradeModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                        {{ __('ourtask.upgrade.modal_title') }}
                    </span>
                    <button type="button" wire:click="$set('showUpgradeModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>
                <h3 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.habits.upgrade_title') }}
                </h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.habits.upgrade_body') }}
                </p>
                <div class="flex justify-end gap-2 pt-2">
                    <x-secondary-button type="button" wire:click="$set('showUpgradeModal', false)">
                        {{ __('ourtask.actions.close') }}
                    </x-secondary-button>
                    <a href="{{ route('profile.edit') }}"
                       class="px-4 py-2 rounded-xl btn-primary-gradient text-sm font-semibold">
                        {{ __('ourtask.upgrade.cta') }}
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
