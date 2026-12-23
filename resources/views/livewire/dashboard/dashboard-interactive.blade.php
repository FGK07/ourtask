@php
    $greetingKey = $hourOfDay < 12
        ? 'ourtask.dashboard.greeting_morning'
        : ($hourOfDay < 18 ? 'ourtask.dashboard.greeting_afternoon' : 'ourtask.dashboard.greeting_evening');
    $ringCircumference = 138.23;
    $ringOffset = round($ringCircumference * (1 - ($completionPercent / 100)), 2);
@endphp

<div class="flex flex-col gap-gutter-2xl">
    <!-- Greeting & Date Controls -->
    <section class="flex flex-wrap items-center justify-between gap-gutter-lg">
        <div class="flex flex-col gap-gutter-xs">
            <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface break-words">
                {{ __($greetingKey, ['name' => Auth::user()->name]) }} <span class="inline-block whitespace-nowrap align-baseline" translate="no" aria-hidden="true">👋</span>
            </h1>
            <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                {{ __('ourtask.dashboard.subtitle') }}
            </p>
        </div>

        <div class="flex items-center gap-gutter-sm">
            <a href="{{ route('tasks.index', ['view' => 'today']) }}"
               class="inline-flex items-center gap-gutter-sm px-gutter-lg py-gutter-sm rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors duration-state-change">
                <x-icon name="calendar_today" class="w-4 h-4 text-light-on-surface-muted dark:text-dark-on-surface-muted" />
                <span class="font-label text-label-lg tabular-nums">{{ $formattedDate }}</span>
            </a>
        </div>
    </section>

    <!-- Row 1: 4 KPI Summary Cards -->
    <section aria-label="Key metrics" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:gap-4 items-stretch">
        <!-- Card 1: Today's Focus -->
        <article class="todays-focus-gradient border rounded-xl p-3.5 sm:p-5 flex flex-col justify-between gap-2 sm:flex-row sm:items-center sm:gap-gutter-md h-full min-w-0">
            <div class="flex min-w-0 flex-col gap-1 sm:gap-gutter-xs">
                <div class="flex items-center gap-1.5 sm:gap-gutter-sm">
                    <x-icon name="track_changes" class="w-4 h-4 sm:w-5 sm:h-5 shrink-0 text-brand-purple dark:text-dark-primary" />
                    <h2 class="font-label text-xs leading-tight sm:text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.dashboard.todays_focus') }}</h2>
                </div>
                <p class="font-headline text-xl font-bold leading-tight sm:text-2xl text-light-on-surface dark:text-dark-on-surface tabular-nums">
                    {{ __('ourtask.dashboard.tasks_count', ['count' => $todayFocusCount]) }}
                </p>
                <p class="font-body text-[11px] leading-tight sm:text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                    {{ __('ourtask.dashboard.high_priority_count', ['count' => $highPriorityCount]) }}
                </p>
            </div>
            <svg viewBox="0 0 56 56" fill="none" aria-hidden="true" class="w-8 h-8 shrink-0 self-end sm:w-12 sm:h-12 sm:self-auto">
                <rect x="10" y="6" width="36" height="44" rx="8" fill="#FFFFFF" stroke="#7655D9" stroke-width="2" transform="rotate(-6 28 28)"></rect>
                <path d="M18 20L21 23L27 17" stroke="#25B987" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path>
                <line x1="31" y1="20" x2="39" y2="20" stroke="#7655D9" stroke-width="2.2" stroke-linecap="round"></line>
                <path d="M18 30L21 33L27 27" stroke="#25B987" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path>
                <line x1="31" y1="30" x2="39" y2="30" stroke="#7655D9" stroke-width="2.2" stroke-linecap="round"></line>
                <circle cx="21" cy="39" r="2.5" stroke="#9CA0B5" stroke-width="1.8"></circle>
                <line x1="31" y1="39" x2="38" y2="39" stroke="#CDBDFF" stroke-width="2.2" stroke-linecap="round"></line>
            </svg>
        </article>

        <!-- Card 2: Tasks Completed -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-3.5 sm:p-5 flex flex-col justify-between gap-2 sm:flex-row sm:items-center sm:gap-gutter-md h-full min-w-0">
            <div class="flex min-w-0 flex-col gap-1 sm:gap-gutter-xs">
                <div class="flex items-center gap-1.5 sm:gap-gutter-sm">
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-accent-emerald text-light-on-primary flex items-center justify-center shrink-0">
                        <x-icon name="check" class="w-3 h-3 sm:w-3.5 sm:h-3.5" />
                    </span>
                    <h2 class="font-label text-xs leading-tight sm:text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.dashboard.tasks_completed') }}</h2>
                </div>
                <p class="font-headline text-xl font-bold leading-tight sm:text-2xl text-light-on-surface dark:text-dark-on-surface tabular-nums">
                    {{ $completedTodayCount }} / {{ $totalTodayCount }}
                </p>
            </div>
            <div class="relative w-10 h-10 sm:w-14 sm:h-14 shrink-0 self-end sm:self-auto flex items-center justify-center">
                <svg class="w-10 h-10 sm:w-14 sm:h-14 -rotate-90" viewBox="0 0 56 56" aria-hidden="true">
                    <circle cx="28" cy="28" r="22" fill="none" class="stroke-light-track dark:stroke-dark-track" stroke-width="5"></circle>
                    <circle cx="28" cy="28" r="22" fill="none" stroke="#25B987" stroke-width="5" stroke-linecap="round"
                            stroke-dasharray="{{ $ringCircumference }}"
                            stroke-dashoffset="{{ $ringOffset }}"></circle>
                </svg>
                <span class="absolute font-label text-[10px] sm:text-label-md text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $completionPercent }}%</span>
            </div>
        </article>

        <!-- Card 3: Active Projects -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-3.5 sm:p-5 flex flex-col justify-between gap-2 h-full min-w-0">
            <div class="flex items-center gap-1.5 sm:gap-gutter-sm">
                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center shrink-0">
                    <x-icon name="layers" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                </span>
                <h2 class="font-label text-xs leading-tight sm:text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.dashboard.active_projects') }}</h2>
            </div>
            <p class="font-headline text-xl font-bold leading-tight sm:text-2xl text-light-on-surface dark:text-dark-on-surface tabular-nums sm:pl-10">
                {{ $activeProjectsCount }}
            </p>
        </article>

        <!-- Card 4: Habit Streak -->
        <article class="bg-light-mint-card dark:bg-dark-mint-card border border-light-border dark:border-dark-border rounded-xl p-3.5 sm:p-5 flex flex-col justify-between gap-2 h-full min-w-0">
            <div class="flex items-center gap-1.5 sm:gap-gutter-sm">
                <x-icon name="local_fire_department" class="w-5 h-5 sm:w-6 sm:h-6 shrink-0 text-flame-orange" />
                <h2 class="font-label text-xs leading-tight sm:text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.dashboard.habit_streak') }}</h2>
            </div>
            <p class="font-headline text-xl font-bold leading-tight sm:text-2xl text-light-on-surface dark:text-dark-on-surface tabular-nums sm:pl-8">
                {{ $bestHabitStreak }} {{ __('ourtask.habits.days_unit') }}
            </p>
        </article>
    </section>

    <!-- Row 2: 3-Column Bento Grid -->
    <section aria-label="Daily workspace" class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-xl items-stretch">
        <!-- Card A: Today's Tasks -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-xl flex flex-col gap-gutter-lg h-full">
            <header class="flex items-center justify-between">
                <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.dashboard.todays_tasks') }}</h2>
                <a href="{{ route('tasks.index', ['view' => 'today']) }}" class="font-label text-label-md text-brand-purple dark:text-dark-primary hover:underline">
                    {{ __('ourtask.dashboard.see_all') }}
                </a>
            </header>

            @if($todayTasks->isEmpty())
                <x-empty-state icon="task_alt" :message="__('ourtask.dashboard.no_today_tasks')" />
            @else
                <div class="flex flex-col gap-gutter-sm">
                    @foreach($todayTasks as $task)
                        @php
                            $isDone = $task->isCompleted();
                            $badgeClass = match ($task->priority->value) {
                                'high' => 'bg-danger-bg text-danger-text',
                                'medium' => 'bg-warning-bg text-warning-text',
                                'low' => 'bg-info-bg text-info-text',
                                default => 'bg-personal-bg text-personal-text dark:bg-dark-lavender-card dark:text-dark-primary',
                            };
                            $badgeText = $task->priority->value !== 'none'
                                ? __('ourtask.tasks.priorities.' . $task->priority->value)
                                : ($task->project?->name ?? __('ourtask.nav.inbox'));
                        @endphp
                        <div wire:key="dash-task-{{ $task->id }}"
                             wire:loading.class="opacity-60 pointer-events-none"
                             wire:target="toggleTask({{ $task->id }})"
                             class="flex items-center justify-between gap-gutter-md p-gutter-sm rounded-lg hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-all duration-state-change">
                            <div class="flex items-center gap-gutter-md min-w-0">
                                <button type="button"
                                        wire:click="toggleTask({{ $task->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleTask({{ $task->id }})"
                                        aria-label="{{ $isDone ? __('ourtask.tasks.reopen') : __('ourtask.tasks.complete') }}"
                                        class="w-5 h-5 rounded-sm border flex items-center justify-center transition-colors disabled:opacity-50 shrink-0 {{ $isDone ? 'bg-accent-emerald border-accent-emerald text-white' : 'border-light-border dark:border-dark-border hover:border-brand-purple' }}">
                                    @if($isDone)
                                        <x-icon name="check" class="w-3.5 h-3.5" />
                                    @endif
                                </button>
                                <a href="{{ route('tasks.show', $task) }}" class="flex flex-col min-w-0">
                                    <span class="font-label text-label-lg truncate {{ $isDone ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                        {{ $task->title }}
                                    </span>
                                    @if($task->due_date)
                                        <span class="flex items-center gap-gutter-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                            <x-icon name="calendar_today" class="w-3.5 h-3.5" />
                                            <span class="font-body text-body-sm tabular-nums">{{ $task->due_date->format('Y-m-d') }}</span>
                                        </span>
                                    @endif
                                </a>
                            </div>
                            <span class="shrink-0 inline-flex items-center px-gutter-md py-gutter-xs rounded-full font-label text-label-md {{ $badgeClass }}">
                                {{ $badgeText }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>

        <!-- Card B: Project Progress -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-xl flex flex-col gap-gutter-lg h-full">
            <header class="flex items-center justify-between">
                <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.dashboard.project_progress') }}</h2>
                <a href="{{ route('tasks.index', ['view' => 'all']) }}" class="font-label text-label-md text-brand-purple dark:text-dark-primary hover:underline">
                    {{ __('ourtask.dashboard.see_all') }}
                </a>
            </header>

            @if($activeProjects->isEmpty())
                <x-empty-state icon="layers" :message="__('ourtask.dashboard.no_projects')" />
            @else
                <div class="flex flex-col gap-gutter-xl">
                    @foreach($activeProjects->take(4) as $project)
                        @php
                            $pTotal = (int) $project->total_tasks_count;
                            $pDone = (int) $project->completed_tasks_count;
                            $pPct = $pTotal > 0 ? (int) round(($pDone / $pTotal) * 100) : 0;
                        @endphp
                        <a href="{{ route('projects.show', $project) }}" class="flex flex-col gap-gutter-sm group">
                            <div class="flex items-center justify-between gap-gutter-md">
                                <div class="flex items-center gap-gutter-md min-w-0">
                                    <span class="w-10 h-10 rounded-lg bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center shrink-0">
                                        <span class="w-3 h-3 rounded-full" style="background-color: {{ $project->color }}"></span>
                                    </span>
                                    <div class="flex flex-col min-w-0">
                                        <h3 class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface group-hover:text-brand-purple truncate">{{ $project->name }}</h3>
                                        <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                            {{ $pDone }} / {{ $pTotal }} {{ __('ourtask.nav.tasks') }}
                                        </span>
                                    </div>
                                </div>
                                <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $pPct }}%</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-light-track dark:bg-dark-track overflow-hidden">
                                <div class="h-full rounded-full bg-accent-emerald transition-all duration-surface-enter" style="width: {{ $pPct }}%;"></div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </article>

        <!-- Card C: Habit Tracker -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-xl flex flex-col gap-gutter-lg h-full">
            <header class="flex items-center justify-between">
                <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.dashboard.habit_tracker') }}</h2>
                <a href="{{ route('habits.index') }}" class="font-label text-label-md text-brand-purple dark:text-dark-primary hover:underline">
                    {{ __('ourtask.dashboard.see_all') }}
                </a>
            </header>

            @if($habits->isEmpty())
                <x-empty-state icon="schedule" :message="__('ourtask.dashboard.no_habits')" />
            @else
                <div class="flex flex-col gap-gutter-lg">
                    @foreach($habits->take(4) as $habitItem)
                        @php $habit = $habitItem['habit']; @endphp
                        <div wire:key="dash-habit-{{ $habit->id }}"
                             wire:loading.class="opacity-60 pointer-events-none"
                             wire:target="checkInHabit({{ $habit->id }})"
                             class="flex items-center justify-between gap-gutter-sm transition-opacity duration-state-change">
                            <a href="{{ route('habits.show', $habit) }}" class="flex items-center gap-gutter-md min-w-0 group">
                                <span class="w-9 h-9 rounded-lg bg-light-surface-subtle dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted flex items-center justify-center shrink-0">
                                    <x-icon name="bolt" class="w-4 h-4" />
                                </span>
                                <div class="flex flex-col min-w-0">
                                    <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface group-hover:text-brand-purple truncate">{{ $habit->name }}</span>
                                    <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                        {{ __('ourtask.dashboard.day_streak', ['count' => $habitItem['current_streak']]) }}
                                    </span>
                                </div>
                            </a>
                            <div class="flex items-center gap-gutter-xs shrink-0">
                                @foreach($habitItem['recent_days'] as $dayLog)
                                    @if($dayLog['completed'])
                                        <span class="w-5 h-5 rounded-full bg-accent-emerald text-light-on-primary flex items-center justify-center" title="{{ $dayLog['date'] }}">
                                            <x-icon name="check" class="w-3 h-3" />
                                        </span>
                                    @else
                                        <span class="w-5 h-5 rounded-full bg-light-track dark:bg-dark-track" title="{{ $dayLog['date'] }}"></span>
                                    @endif
                                @endforeach

                                @if(! $habitItem['checked_in_today'])
                                    <button type="button"
                                            wire:click="checkInHabit({{ $habit->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="checkInHabit({{ $habit->id }})"
                                            title="{{ __('ourtask.habits.check_in') }}"
                                            class="ml-1 px-2 py-1 rounded-md btn-primary-gradient font-label text-label-sm disabled:opacity-50">
                                        +1
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
    </section>

    <!-- Row 3: 2-Column Bottom Grid -->
    <section aria-label="Analytics and AI assistant" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-stretch">
        <!-- Left (Wide): Productivity Overview -->
        <article id="productivity-overview" x-data="{ range: 'week' }"
                 class="lg:col-span-7 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-xl flex flex-col gap-gutter-lg h-full">
            <header class="flex flex-wrap items-center justify-between gap-gutter-md">
                <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.dashboard.productivity_overview') }}</h2>
                <div role="tablist" aria-label="Timeframe" class="inline-flex items-center gap-gutter-xs p-gutter-xs rounded-lg bg-light-surface-subtle dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border">
                    <button type="button" role="tab" @click="range = 'week'" :aria-selected="range === 'week'"
                            :class="range === 'week' ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface'"
                            class="px-gutter-md py-gutter-xs rounded-sm font-label text-label-md transition-colors duration-state-change">
                        {{ __('ourtask.dashboard.range_week') }}
                    </button>
                    <button type="button" role="tab" @click="range = 'month'" :aria-selected="range === 'month'"
                            :class="range === 'month' ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface'"
                            class="px-gutter-md py-gutter-xs rounded-sm font-label text-label-md transition-colors duration-state-change">
                        {{ __('ourtask.dashboard.range_month') }}
                    </button>
                    <button type="button" role="tab" @click="range = 'year'" :aria-selected="range === 'year'"
                            :class="range === 'year' ? 'bg-light-primary text-light-on-primary' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface'"
                            class="px-gutter-md py-gutter-xs rounded-sm font-label text-label-md transition-colors duration-state-change">
                        {{ __('ourtask.dashboard.range_year') }}
                    </button>
                </div>
            </header>

            <div class="flex items-end justify-between gap-gutter-xl flex-1 pt-gutter-sm">
                <div class="flex-1 flex gap-gutter-md items-end h-44">
                    <!-- Y-Axis -->
                    <div class="flex flex-col justify-between h-full pb-6 font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums text-right">
                        <span>{{ $maxWeekTotal }}</span>
                        <span>{{ (int) ceil($maxWeekTotal * 0.5) }}</span>
                        <span>0</span>
                    </div>

                    <!-- Bars Grid (Mon - Sun) -->
                    <div class="flex-1 grid grid-cols-7 gap-gutter-md items-end h-full">
                        @foreach($weekSeries as $bar)
                            @php
                                $outerHeight = $bar['total'] > 0 ? max(18, (int) round(($bar['total'] / $maxWeekTotal) * 100)) : 10;
                                $innerHeight = $bar['total'] > 0 ? (int) round(($bar['completed'] / $bar['total']) * 100) : 0;
                            @endphp
                            <div class="flex flex-col items-center gap-gutter-sm h-full justify-end">
                                <div class="w-4 rounded-full bg-brand-purple/80 relative overflow-hidden flex items-end transition-all duration-surface-enter"
                                     style="height: {{ $outerHeight }}%;"
                                     title="{{ $bar['completed'] }} / {{ $bar['total'] }}">
                                    <div class="w-full rounded-full bg-accent-emerald transition-all duration-surface-enter" style="height: {{ $innerHeight }}%;"></div>
                                </div>
                                <span class="font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ __('ourtask.habits.days.' . $bar['day_index']) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Legend -->
                <div class="flex flex-col gap-gutter-md self-center shrink-0 pr-gutter-sm">
                    <div class="flex items-center gap-gutter-sm">
                        <span class="w-3 h-3 rounded-full bg-brand-purple/80"></span>
                        <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.dashboard.total_tasks') }}</span>
                    </div>
                    <div class="flex items-center gap-gutter-sm">
                        <span class="w-3 h-3 rounded-full bg-accent-emerald"></span>
                        <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.dashboard.completed_tasks') }}</span>
                    </div>
                </div>
            </div>
        </article>

        <!-- Right: AI Assistant Banner Card -->
        <article class="lg:col-span-5 ai-banner-gradient rounded-xl p-gutter-2xl text-light-on-primary flex flex-col justify-between gap-gutter-xl relative overflow-hidden h-full">
            <div class="flex flex-col gap-gutter-md relative z-10">
                <div class="flex items-center gap-gutter-sm">
                    <x-icon name="auto_awesome" class="w-6 h-6 text-light-on-primary" />
                    <h2 class="font-headline text-headline-sm text-light-on-primary">{{ __('ourtask.dashboard.ai_banner_title') }}</h2>
                </div>
                <p class="font-body text-body-md text-light-on-primary text-pretty max-w-sm">
                    {{ __('ourtask.dashboard.ai_banner_desc') }}
                </p>
            </div>

            <div class="flex items-center justify-between relative z-10">
                <a href="{{ route('ai.index') }}"
                   class="inline-flex items-center gap-gutter-sm px-gutter-xl py-gutter-md rounded-full bg-light-surface text-light-on-surface hover:bg-light-lavender-card transition-colors duration-state-change font-label text-label-lg shadow-sm">
                    {{ __('ourtask.dashboard.ai_banner_cta') }}
                </a>
            </div>

            <x-icon name="spark" class="w-20 h-20 text-light-on-primary/20 absolute -bottom-2 right-4 pointer-events-none select-none" />
        </article>
    </section>
</div>
