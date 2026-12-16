@php
    $tabBase = 'px-gutter-lg py-gutter-xs rounded-lg font-label text-label-md transition-colors duration-state-change';
    $tabActive = 'btn-primary-gradient';
    $tabIdle = 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface';

    $ringCirc = 150.8;
    $ringDash = round(($todayProgressPct / 100) * $ringCirc, 2);
@endphp

<div class="flex flex-col gap-gutter-2xl">
    <!-- Header & Controls -->
    <section class="flex flex-col gap-gutter-lg">
        <div class="flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-xs">
                <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.habits.title') }}
                </h1>
                <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.habits.subtitle') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-gutter-sm">
                <span class="inline-flex items-center gap-gutter-sm px-gutter-md py-gutter-sm rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface font-label text-label-md tabular-nums">
                    <x-icon name="calendar_today" class="w-4 h-4 text-light-on-surface-muted dark:text-dark-on-surface-muted" />
                    <span>{{ $formattedToday }}</span>
                </span>

                <a href="{{ route('habits.archived') }}"
                   class="inline-flex items-center gap-1.5 px-gutter-md py-gutter-sm rounded-lg font-label text-label-md border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors">
                    <x-icon name="inventory_2" class="w-4 h-4" />
                    <span>{{ __('ourtask.nav.archived_habits') }}</span>
                </a>

                <button type="button"
                        wire:click="openCreateModal"
                        class="inline-flex items-center gap-gutter-sm h-10 px-gutter-lg rounded-lg btn-primary-gradient font-label text-label-lg shrink-0">
                    <x-icon name="add" class="w-4 h-4" />
                    <span>{{ __('ourtask.habits.add_habit') }}</span>
                </button>
            </div>
        </div>

        <!-- Sub-Tab Navigation -->
        <div role="tablist" aria-label="Habit sections" class="flex flex-wrap items-center gap-gutter-sm">
            <button type="button" wire:click="setTab('overview')" role="tab" aria-selected="{{ $activeTab === 'overview' ? 'true' : 'false' }}"
                    class="{{ $tabBase }} {{ $activeTab === 'overview' ? $tabActive : $tabIdle }}">
                {{ __('ourtask.habits.tab_overview') }}
            </button>
            <button type="button" wire:click="setTab('my_habits')" role="tab" aria-selected="{{ $activeTab === 'my_habits' ? 'true' : 'false' }}"
                    class="{{ $tabBase }} {{ $activeTab === 'my_habits' ? $tabActive : $tabIdle }}">
                {{ __('ourtask.habits.tab_my_habits') }}
            </button>
            <button type="button" wire:click="setTab('calendar')" role="tab" aria-selected="{{ $activeTab === 'calendar' ? 'true' : 'false' }}"
                    class="{{ $tabBase }} {{ $activeTab === 'calendar' ? $tabActive : $tabIdle }}">
                {{ __('ourtask.habits.tab_calendar') }}
            </button>
            <button type="button" wire:click="setTab('analytics')" role="tab" aria-selected="{{ $activeTab === 'analytics' ? 'true' : 'false' }}"
                    class="{{ $tabBase }} {{ $activeTab === 'analytics' ? $tabActive : $tabIdle }}">
                {{ __('ourtask.habits.tab_analytics') }}
            </button>
        </div>
    </section>

    <!-- 4-Column KPI Row -->
    <section aria-label="Habit metrics" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-lg items-stretch">
        <!-- KPI 1: Today's Progress -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-lg flex items-center gap-gutter-md h-full">
            <div class="relative w-14 h-14 shrink-0 flex items-center justify-center">
                <svg class="w-full h-full -rotate-90" viewBox="0 0 60 60" aria-hidden="true">
                    <circle cx="30" cy="30" r="24" fill="none" class="stroke-light-track dark:stroke-dark-track" stroke-width="6"></circle>
                    <circle cx="30" cy="30" r="24" fill="none" stroke="#25B987" stroke-width="6"
                            stroke-dasharray="{{ $ringDash }} {{ $ringCirc }}" stroke-linecap="round"></circle>
                </svg>
                <span class="absolute font-label text-label-md text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $todayProgressPct }}%</span>
            </div>
            <div class="flex flex-col gap-gutter-xs min-w-0">
                <h2 class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.todays_progress') }}</h2>
                <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                    {{ __('ourtask.habits.habits_completed_today', ['done' => $todayCompletedCount, 'total' => $totalActiveCount]) }}
                </p>
            </div>
        </article>

        <!-- KPI 2: Active Habits -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-lg flex items-center gap-gutter-md h-full">
            <span class="w-12 h-12 shrink-0 rounded-xl bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center">
                <x-icon name="layers" class="w-6 h-6" />
            </span>
            <div class="flex flex-col gap-gutter-xs min-w-0">
                <span class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
                    {{ $quota['is_pro'] ? $quota['used'] : ($quota['used'] . ' / ' . $quota['limit']) }}
                </span>
                <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.active_habits') }}</span>
                <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ $quota['is_pro'] ? __('ourtask.habits.pro_plan_unlimited') : __('ourtask.habits.free_plan_limit') }}
                </span>
            </div>
        </article>

        <!-- KPI 3: Current Streak -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-lg flex items-center gap-gutter-md h-full">
            <span class="w-12 h-12 shrink-0 rounded-xl bg-warning-bg text-flame-orange flex items-center justify-center">
                <x-icon name="local_fire_department" class="w-6 h-6" />
            </span>
            <div class="flex flex-col gap-gutter-xs min-w-0">
                <span class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
                    {{ $currentBestStreak }} {{ __('ourtask.habits.days_unit') }}
                </span>
                <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.current_streak') }}</span>
                <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                    {{ __('ourtask.habits.longest_streak_label', ['count' => $longestStreak]) }}
                </span>
            </div>
        </article>

        <!-- KPI 4: Weekly Consistency -->
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-lg flex items-center gap-gutter-md h-full">
            <span class="w-12 h-12 shrink-0 rounded-xl bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center">
                <x-icon name="bar_chart" class="w-6 h-6" />
            </span>
            <div class="flex flex-col gap-gutter-xs min-w-0">
                <span class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $weeklyConsistencyPct }}%</span>
                <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.weekly_consistency') }}</span>
                <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                    {{ __('ourtask.habits.days_of_week_ratio', ['done' => $weeklyActiveDaysCount]) }}
                </span>
            </div>
        </article>
    </section>

    <!-- Middle Asymmetric Grid: My Habits + Habit Calendar -->
    @if($activeTab === 'overview' || $activeTab === 'my_habits' || $activeTab === 'calendar')
        <section aria-label="My habits and calendar" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-stretch">
            @if($activeTab === 'overview' || $activeTab === 'my_habits')
                <article class="{{ $activeTab === 'my_habits' ? 'lg:col-span-12' : 'lg:col-span-8' }} bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-xl flex flex-col gap-gutter-lg h-full">
                    <header class="flex items-center justify-between gap-gutter-md">
                        <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.my_habits') }}</h2>
                        @if(! $quota['is_pro'])
                            <span class="px-gutter-md py-gutter-xs rounded-full bg-light-mint-card dark:bg-dark-mint-card text-accent-emerald font-label text-label-sm tabular-nums">
                                {{ __('ourtask.habits.free_plan_badge', ['used' => $quota['used'], 'limit' => $quota['limit']]) }}
                            </span>
                        @endif
                    </header>

                    @if($habits->isEmpty())
                        <x-empty-state icon="schedule" :message="__('ourtask.habits.empty')" />
                    @else
                        <div class="flex flex-col divide-y divide-light-border dark:divide-dark-border">
                            @foreach($habits as $habit)
                                @php
                                    $habitStreak = $streaks[$habit->id] ?? ['current_streak' => 0, 'best_streak' => 0];
                                    $isCheckedToday = $checkedInToday[$habit->id] ?? false;
                                    $dots = $habitWeekDots[$habit->id] ?? [];
                                    $isEditing = $editingHabitId === $habit->id;
                                @endphp
                                <div wire:key="habit-row-{{ $habit->id }}"
                                     wire:loading.class="opacity-60 pointer-events-none"
                                     wire:target="checkIn({{ $habit->id }})"
                                     class="py-gutter-md flex flex-col gap-3 transition-opacity duration-state-change">
                                    <div class="flex flex-wrap items-center justify-between gap-gutter-md">
                                        <div class="flex items-center gap-gutter-md min-w-0 flex-1">
                                            <span class="w-10 h-10 shrink-0 rounded-xl bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center">
                                                <x-icon name="bolt" class="w-5 h-5" />
                                            </span>
                                            <div class="flex flex-col min-w-0">
                                                <a href="{{ route('habits.show', $habit) }}" class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple truncate">
                                                    {{ $habit->name }}
                                                </a>
                                                <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted truncate">
                                                    {{ $habit->activeSchedule?->frequency_type === \App\Enums\HabitFrequencyType::Weekdays ? __('ourtask.habits.weekdays') : __('ourtask.habits.daily') }}
                                                    @if($habit->description)
                                                        • {{ $habit->description }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-gutter-md shrink-0">
                                            <span class="inline-flex items-center gap-gutter-xs px-gutter-sm py-gutter-xs rounded-full bg-danger-bg text-danger-text font-label text-label-sm tabular-nums">
                                                <x-icon name="local_fire_department" class="w-3.5 h-3.5 text-flame-orange" />
                                                <span>{{ $habitStreak['current_streak'] }} {{ __('ourtask.habits.days_unit') }}</span>
                                            </span>

                                            <div class="hidden sm:flex items-center gap-gutter-xs" aria-label="Recent completion">
                                                @foreach($dots as $doneDot)
                                                    @if($doneDot)
                                                        <span class="w-5 h-5 rounded-full bg-accent-emerald text-light-on-primary flex items-center justify-center">
                                                            <x-icon name="check" class="w-3 h-3" />
                                                        </span>
                                                    @else
                                                        <span class="w-5 h-5 rounded-full bg-light-track dark:bg-dark-track"></span>
                                                    @endif
                                                @endforeach
                                            </div>

                                            <button type="button"
                                                    wire:click="checkIn({{ $habit->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="checkIn({{ $habit->id }})"
                                                    aria-label="{{ $isCheckedToday ? __('ourtask.habits.checked_in_today') : __('ourtask.habits.check_in') }}"
                                                    class="w-7 h-7 rounded-md flex items-center justify-center transition-colors disabled:opacity-50 {{ $isCheckedToday ? 'bg-accent-emerald text-white' : 'border-2 border-brand-purple text-brand-purple hover:bg-light-lavender-card' }}">
                                                @if($isCheckedToday)
                                                    <x-icon name="check" class="w-4 h-4" />
                                                @endif
                                            </button>

                                            <button type="button"
                                                    wire:click="{{ $isEditing ? 'cancelEdit' : 'startEdit(' . $habit->id . ')' }}"
                                                    class="px-2 py-1 rounded-md font-label text-label-sm text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                                {{ __('ourtask.tasks.edit_task') }}
                                            </button>
                                            <button type="button"
                                                    wire:click="archiveHabit({{ $habit->id }})"
                                                    class="px-2 py-1 rounded-md font-label text-label-sm text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                                {{ __('ourtask.habits.archive') }}
                                            </button>
                                            <button type="button"
                                                    wire:click="deleteHabit({{ $habit->id }})"
                                                    class="px-2 py-1 rounded-md font-label text-label-sm text-danger-text hover:bg-danger-bg dark:hover:bg-danger-text/15">
                                                {{ __('ourtask.habits.delete') }}
                                            </button>
                                        </div>
                                    </div>

                                    @if($isEditing)
                                        <div class="pt-3 border-t border-light-border dark:border-dark-border">
                                            <form wire:submit="updateHabit" class="space-y-3">
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block font-label text-label-sm text-light-on-surface-muted mb-1">{{ __('ourtask.habits.name') }}</label>
                                                        <input type="text" wire:model="editName" required maxlength="150"
                                                               class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                                    </div>
                                                    <div>
                                                        <label class="block font-label text-label-sm text-light-on-surface-muted mb-1">{{ __('ourtask.habits.frequency') }}</label>
                                                        <select wire:model.live="editFrequencyType"
                                                                class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                                            <option value="daily">{{ __('ourtask.habits.daily') }}</option>
                                                            <option value="weekdays">{{ __('ourtask.habits.weekdays') }}</option>
                                                        </select>
                                                    </div>
                                                    @if($editFrequencyType === 'weekdays')
                                                        <div class="sm:col-span-2 flex flex-wrap gap-2">
                                                            @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                                                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-light-border dark:border-dark-border text-label-sm cursor-pointer">
                                                                    <input type="checkbox" wire:model="editWeekdays" value="{{ $day }}"
                                                                           class="rounded-sm border-light-border dark:border-dark-border text-brand-purple focus:ring-brand-purple">
                                                                    <span>{{ __('ourtask.habits.days.' . $day) }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    <div class="sm:col-span-2">
                                                        <textarea wire:model="editDescription" rows="2" placeholder="{{ __('ourtask.habits.description') }}"
                                                                  class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm"></textarea>
                                                    </div>
                                                </div>
                                                <div class="flex justify-end gap-2">
                                                    <x-secondary-button wire:click="cancelEdit">{{ __('ourtask.tasks.cancel') }}</x-secondary-button>
                                                    <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="updateHabit">{{ __('ourtask.habits.save') }}</x-primary-button>
                                                </div>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
            @endif

            @if($activeTab === 'overview' || $activeTab === 'calendar')
                <!-- Habit Calendar -->
                <article class="{{ $activeTab === 'calendar' ? 'lg:col-span-12' : 'lg:col-span-4' }} bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-xl flex flex-col gap-gutter-md h-full">
                    <header class="flex items-center justify-between gap-gutter-sm">
                        <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.habit_calendar') }}</h2>
                    </header>

                    <div class="flex items-center justify-between">
                        <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface">{{ $calendarMonthLabel }}</span>
                        <div class="flex items-center gap-gutter-xs">
                            <button type="button" wire:click="previousMonth" aria-label="Previous month" class="w-7 h-7 rounded-lg hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle flex items-center justify-center text-light-on-surface-muted">
                                <x-icon name="arrow_back" class="w-4 h-4" />
                            </button>
                            <button type="button" wire:click="nextMonth" aria-label="Next month" class="w-7 h-7 rounded-lg hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle flex items-center justify-center text-light-on-surface-muted rotate-180">
                                <x-icon name="arrow_back" class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-7 gap-gutter-xs text-center">
                        @foreach([1, 2, 3, 4, 5, 6, 7] as $dayIdx)
                            <span class="font-label text-label-sm text-light-on-surface-muted">{{ __('ourtask.habits.days.' . $dayIdx) }}</span>
                        @endforeach

                        @foreach($calendarCells as $cell)
                            @if($cell['day'] === null)
                                <span></span>
                            @elseif($cell['isToday'])
                                <span class="w-7 h-7 mx-auto rounded-full btn-primary-gradient flex items-center justify-center font-label text-label-sm tabular-nums" title="{{ $cell['date'] }}">
                                    {{ $cell['day'] }}
                                </span>
                            @elseif($cell['hasLog'])
                                <span class="w-7 h-7 mx-auto rounded-full bg-accent-emerald text-white flex items-center justify-center" title="{{ $cell['date'] }}">
                                    <x-icon name="check" class="w-3.5 h-3.5" />
                                </span>
                            @else
                                <span class="w-7 h-7 mx-auto flex items-center justify-center font-label text-label-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
                                    {{ $cell['day'] }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                </article>
            @endif
        </section>
    @endif

    <!-- Bottom Asymmetric Grid: Weekly Progress + Insights -->
    @if($activeTab === 'overview' || $activeTab === 'analytics')
        <section aria-label="Weekly progress and insights" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-stretch">
            <!-- Weekly Progress (8 cols) -->
            <article class="lg:col-span-8 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-xl flex flex-col justify-between gap-gutter-xl h-full">
                <header class="flex items-center justify-between gap-gutter-md">
                    <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.weekly_progress') }}</h2>
                    <div class="flex items-center gap-gutter-md">
                        <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">{{ $weeklyRangeLabel }}</span>
                        <span class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $weeklyConsistencyPct }}%</span>
                    </div>
                </header>

                <div class="grid grid-cols-7 gap-gutter-md items-end h-36 pt-gutter-md">
                    @foreach($weeklyDays as $wDay)
                        @php $barPx = max(20, (int) round(($wDay['pct'] / 100) * 112)); @endphp
                        <div class="flex flex-col items-center gap-gutter-sm h-full justify-end">
                            <div class="w-8 rounded-lg flex items-end justify-center pb-gutter-xs transition-all duration-surface-enter {{ $wDay['done'] > 0 ? 'bg-accent-emerald text-white' : 'bg-light-track dark:bg-dark-track text-light-on-surface-muted' }}"
                                 style="height: {{ $barPx }}px;"
                                 title="{{ $wDay['pct'] }}%">
                                @if($wDay['done'] > 0)
                                    <x-icon name="check" class="w-3.5 h-3.5" />
                                @endif
                            </div>
                            <span class="font-label text-label-sm tabular-nums {{ $wDay['is_today'] ? 'text-brand-purple font-semibold' : 'text-light-on-surface-muted' }}">
                                {{ $wDay['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </article>

            <!-- Insights (4 cols) -->
            <article class="lg:col-span-4 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-xl flex flex-col gap-gutter-md h-full">
                <header>
                    <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.insights') }}</h2>
                </header>

                <div class="flex flex-col gap-gutter-md">
                    <div class="flex items-start gap-gutter-md">
                        <span class="w-9 h-9 shrink-0 rounded-lg bg-info-bg text-info-text flex items-center justify-center">
                            <x-icon name="bar_chart" class="w-5 h-5" />
                        </span>
                        <p class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface text-pretty">
                            @if($bestHabitThisWeek)
                                {{ __('ourtask.habits.insight_best_habit') }} <strong class="font-semibold">{{ $bestHabitThisWeek['name'] }} ({{ $bestHabitThisWeek['done'] }}/7)</strong>
                            @else
                                {{ __('ourtask.habits.insight_no_data') }}
                            @endif
                        </p>
                    </div>

                    <div class="flex items-start gap-gutter-md">
                        <span class="w-9 h-9 shrink-0 rounded-lg bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center">
                            <x-icon name="track_changes" class="w-5 h-5" />
                        </span>
                        <p class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface text-pretty">
                            <strong class="font-semibold">{{ __('ourtask.habits.insight_keep_it_up') }}</strong>
                            {{ __('ourtask.habits.insight_closer_perfect', ['pct' => max(0, 100 - $weeklyConsistencyPct)]) }}
                        </p>
                    </div>

                    <div class="flex items-start gap-gutter-md">
                        <span class="w-9 h-9 shrink-0 rounded-lg bg-warning-bg text-flame-orange flex items-center justify-center">
                            <x-icon name="local_fire_department" class="w-5 h-5" />
                        </span>
                        <p class="font-body text-body-sm text-light-on-surface dark:text-dark-on-surface text-pretty">
                            <strong class="font-semibold">{{ __('ourtask.habits.insight_great_consistency') }}</strong>
                            {{ __('ourtask.habits.insight_active_streak', ['count' => $currentBestStreak]) }}
                        </p>
                    </div>
                </div>
            </article>
        </section>
    @endif

    <!-- Create Habit Modal -->
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="$wire.closeCreateModal()"
                 class="w-full max-w-md rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-6 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.habits.create_title') }}</h3>
                    <button type="button" wire:click="closeCreateModal" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="createHabit" class="space-y-4">
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.habits.name') }}</label>
                        <input type="text" wire:model="name" required maxlength="150"
                               placeholder="{{ __('ourtask.habits.name_placeholder') }}"
                               class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-md">
                        @error('name')
                            <p class="mt-1 font-body text-body-sm text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.habits.frequency') }}</label>
                            <select wire:model.live="frequencyType"
                                    class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                <option value="daily">{{ __('ourtask.habits.daily') }}</option>
                                <option value="weekdays">{{ __('ourtask.habits.weekdays') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.habits.start_date') }}</label>
                            <input type="date" wire:model="startDate"
                                   class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                        </div>
                    </div>

                    @if($frequencyType === 'weekdays')
                        <div class="flex flex-wrap gap-2">
                            @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-light-border dark:border-dark-border text-label-sm cursor-pointer">
                                    <input type="checkbox" wire:model="weekdays" value="{{ $day }}"
                                           class="rounded-sm border-light-border dark:border-dark-border text-brand-purple focus:ring-brand-purple">
                                    <span>{{ __('ourtask.habits.days.' . $day) }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.habits.description') }}</label>
                        <textarea wire:model="description" rows="2"
                                  class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-secondary-button wire:click="closeCreateModal">{{ __('ourtask.tasks.cancel') }}</x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="createHabit">{{ __('ourtask.habits.create') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Upgrade Pro Modal -->
    @if($showUpgradeModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-headline text-headline-sm text-brand-purple dark:text-dark-primary">{{ __('ourtask.habits.upgrade_title') }}</h3>
                    <button type="button" wire:click="$set('showUpgradeModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>
                <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.habits.free_limit_reached') }}
                </p>
                <div class="flex justify-end">
                    <x-primary-button type="button" wire:click="$set('showUpgradeModal', false)">
                        {{ __('ourtask.upgrade.close') }}
                    </x-primary-button>
                </div>
            </div>
        </div>
    @endif
</div>
