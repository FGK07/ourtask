@php
    $habitColor = $habit->color ?: '#7655D9';
    $habitIcon = $habit->icon ?: 'check_circle';
    $catLabel = $habit->category?->label() ?? __('ourtask.habits.categories.personal_growth');
    $freqValue = $habit->activeSchedule?->frequency_type?->value ?? $habit->frequency?->value ?? 'daily';
    $freqLabel = __('ourtask.habits.frequencies.'.$freqValue);
@endphp

<div class="flex flex-col gap-6">
    {{-- Breadcrumb & Header --}}
    <section class="flex flex-col gap-4">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-light-on-surface-muted dark:text-dark-on-surface-muted">
            <a href="{{ route('habits.index') }}" class="inline-flex items-center gap-1 hover:text-brand-purple dark:hover:text-dark-primary transition-colors">
                <x-icon name="arrow_back" class="w-4 h-4" />
                <span>{{ __('ourtask.habits.title') }}</span>
            </a>
            <span>/</span>
            <span class="text-light-on-surface dark:text-dark-on-surface truncate">{{ $habit->name }}</span>
        </nav>

        <div class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 sm:p-6 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="w-12 h-12 shrink-0 rounded-2xl flex items-center justify-center text-white shadow-sm"
                          style="background-color: {{ $habitColor }};">
                        <x-icon :name="$habitIcon" class="w-6 h-6" />
                    </span>
                    <div class="min-w-0 space-y-2">
                        <h1 class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface break-words">
                            {{ $habit->name }}
                        </h1>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                                {{ $catLabel }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ $freqLabel }}
                                @if($habit->target_value && $habit->target_unit)
                                    • {{ $habit->target_value }} {{ $habit->target_unit }}
                                @endif
                            </span>
                            @if($habit->isArchived())
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted">
                                    {{ __('ourtask.habits.archived_badge') }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Uniform Pill Action Buttons --}}
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if(! $habit->isArchived() && $isScheduledToday)
                        <button type="button"
                                wire:click="toggleCheckInToday"
                                class="px-4 py-2 rounded-full text-xs font-semibold transition {{ $checkedInToday ? 'bg-[#25B987] text-white' : 'bg-[#E6F8F2] dark:bg-[#16382E] text-[#1C986E] dark:text-[#4CD4A4]' }}">
                            {{ $checkedInToday ? __('ourtask.habits.done_today') : __('ourtask.habits.check_in_today') }}
                        </button>
                    @endif

                    <button type="button"
                            wire:click="openEditModal"
                            class="px-4 py-2 rounded-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-xs font-semibold text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition">
                        {{ __('ourtask.habits.edit_title') }}
                    </button>

                    <button type="button"
                            wire:click="toggleArchive"
                            class="px-4 py-2 rounded-full border border-light-border dark:border-dark-border text-xs font-semibold transition {{ $habit->isArchived() ? 'bg-[#25B987] text-white border-transparent' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle' }}">
                        {{ $habit->isArchived() ? __('ourtask.habits.unarchive') : __('ourtask.habits.archive') }}
                    </button>

                    <button type="button"
                            wire:click="$set('showDeleteModal', true)"
                            class="px-4 py-2 rounded-full bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-950/30 dark:text-red-400 dark:border-red-900/50 dark:hover:bg-red-950/50 text-xs font-semibold transition">
                        {{ __('ourtask.habits.delete') }}
                    </button>
                </div>
            </div>

            {{-- Streak & Completion Summary --}}
            <div class="grid grid-cols-3 gap-2 sm:gap-3 pt-4 border-t border-light-border/70 dark:border-dark-border/70 items-stretch">
                <div class="flex flex-col justify-between h-full rounded-xl bg-slate-50/80 border border-slate-200/70 p-2.5 sm:p-3.5 text-center sm:text-left dark:bg-slate-800/50 dark:border-slate-700/60 min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 whitespace-nowrap truncate">
                        {{ __('ourtask.habits.current_streak') }}
                    </p>
                    <p class="mt-1.5 font-headline text-lg sm:text-2xl font-bold leading-none whitespace-nowrap text-[#D99016] tabular-nums">
                        {{ trans_choice('ourtask.habits.days_count', $analytics['current_streak'], ['count' => $analytics['current_streak']]) }}
                    </p>
                </div>
                <div class="flex flex-col justify-between h-full rounded-xl bg-slate-50/80 border border-slate-200/70 p-2.5 sm:p-3.5 text-center sm:text-left dark:bg-slate-800/50 dark:border-slate-700/60 min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 whitespace-nowrap truncate">
                        {{ __('ourtask.habits.best_streak') }}
                    </p>
                    <p class="mt-1.5 font-headline text-lg sm:text-2xl font-bold leading-none whitespace-nowrap text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ trans_choice('ourtask.habits.days_count', $analytics['best_streak'], ['count' => $analytics['best_streak']]) }}
                    </p>
                </div>
                <div class="flex flex-col justify-between h-full rounded-xl bg-slate-50/80 border border-slate-200/70 p-2.5 sm:p-3.5 text-center sm:text-left dark:bg-slate-800/50 dark:border-slate-700/60 min-w-0">
                    <p class="text-[10px] sm:text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 whitespace-nowrap truncate">
                        {{ __('ourtask.habits.completion_rate') }}
                    </p>
                    <p class="mt-1.5 font-headline text-lg sm:text-2xl font-bold leading-none whitespace-nowrap text-[#25B987] tabular-nums">
                        {{ $analytics['completion_rate'] }}%
                    </p>
                </div>
            </div>
        </div>

        {{-- Horizontal Scrollable Tabs (no visible scrollbar) --}}
        <div class="flex overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden gap-2 px-0.5 pb-1.5 whitespace-nowrap shrink-0" role="tablist">
            <button type="button" wire:click="setTab('overview')" role="tab"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === 'overview' ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface' }}">
                {{ __('ourtask.habits.tab_overview') }}
            </button>

            <button type="button" wire:click="setTab('calendar')" role="tab"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === 'calendar' ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface' }}">
                {{ __('ourtask.habits.tab_calendar') }}
            </button>

            <button type="button" wire:click="setTab('analytics')" role="tab"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === 'analytics' ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface' }}">
                {{ __('ourtask.habits.tab_analytics') }}
            </button>
        </div>
    </section>

    {{-- TAB 1: OVERVIEW & WEEKLY PROGRESS --}}
    @if($activeTab === 'overview')
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 space-y-4">
                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.habits.description') }}
                        </h2>
                        <p class="mt-1.5 text-sm text-light-on-surface dark:text-dark-on-surface whitespace-pre-line break-words">
                            {{ $habit->description ?: __('ourtask.habits.empty_description') }}
                        </p>
                    </div>
                    <div class="pt-3 border-t border-light-border/60 dark:border-dark-border/60">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.habits.notes') }}
                        </h2>
                        <p class="mt-1.5 text-sm text-light-on-surface dark:text-dark-on-surface whitespace-pre-line break-words">
                            {{ $habit->notes ?: __('ourtask.habits.empty_notes') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 space-y-4">
                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.habits.weekly_progress') }}
                        </h2>
                        <span class="text-xs font-semibold text-[#25B987] tabular-nums">
                            {{ __('ourtask.habits.weekly_ratio', ['done' => $weekly['completed_count'], 'total' => max(1, $weekly['scheduled_count'])]) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-7 gap-2">
                        @foreach($weekly['days'] as $day)
                            <div class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-light-surface-subtle/60 dark:bg-dark-surface-subtle/60">
                                <span class="text-[11px] font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ $day['short_label'] }}
                                </span>
                                <span class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold {{ $day['completed'] ? 'bg-[#25B987] text-white' : ($day['scheduled'] ? 'bg-white dark:bg-dark-surface text-light-on-surface-muted' : 'opacity-40') }}">
                                    @if($day['completed'])
                                        <x-icon name="check" class="w-4 h-4" />
                                    @else
                                        ·
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-3">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.habits.recent_logs') }}
                    </h2>
                    @if($recentLogs->isEmpty())
                        <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.habits.no_logs_yet') }}
                        </p>
                    @else
                        <div class="space-y-2">
                            @foreach($recentLogs as $log)
                                <div class="flex items-center justify-between text-xs py-1.5 border-b border-light-border/50 dark:border-dark-border/50 last:border-0">
                                    <span class="font-medium text-light-on-surface dark:text-dark-on-surface tabular-nums">
                                        {{ $log->scheduled_local_date->translatedFormat('d M Y') }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $log->status->value === 'completed' ? 'bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]' : 'bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D99016]' }}">
                                        {{ __('ourtask.habits.log_statuses.'.$log->status->value) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

    {{-- TAB 2: CALENDAR HEATMAP --}}
    @elseif($activeTab === 'calendar')
        <section class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ $heatmap['month_label'] }}
                </h2>
                <div class="flex items-center gap-1.5">
                    <button type="button" wire:click="previousMonth"
                            class="w-8 h-8 rounded-lg flex items-center justify-center border border-light-border dark:border-dark-border hover:bg-light-surface-subtle">
                        <x-icon name="chevron_left" class="w-4 h-4" />
                    </button>
                    <button type="button" wire:click="nextMonth"
                            class="w-8 h-8 rounded-lg flex items-center justify-center border border-light-border dark:border-dark-border hover:bg-light-surface-subtle">
                        <x-icon name="chevron_right" class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-7 gap-1.5 text-center">
                @foreach([1, 2, 3, 4, 5, 6, 7] as $d)
                    <span class="text-[11px] font-bold text-light-on-surface-muted dark:text-dark-on-surface-muted py-1">
                        {{ __('ourtask.habits.days_short.'.$d) }}
                    </span>
                @endforeach

                @foreach($heatmap['cells'] as $cell)
                    @if($cell === null)
                        <div class="h-10"></div>
                    @else
                        @php
                            $cellClass = match ($cell['state']) {
                                'completed' => 'bg-[#25B987] text-white font-bold',
                                'skipped' => 'bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D99016]',
                                'missed' => 'bg-[#FFF0F1] dark:bg-[#3D1B22] text-[#E05260]',
                                'pending' => 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface',
                                default => 'bg-transparent border border-dashed border-light-border/60 dark:border-dark-border/60 text-light-on-surface-muted/50',
                            };
                        @endphp
                        <div title="{{ $cell['date'] }}"
                             class="h-10 rounded-xl flex items-center justify-center text-xs tabular-nums {{ $cellClass }} {{ $cell['is_today'] ? 'ring-2 ring-[#7655D9]' : '' }}">
                            {{ $cell['day'] }}
                        </div>
                    @endif
                @endforeach
            </div>

            @if(! $isPro)
                <div class="p-4 rounded-xl bg-[#F5F2FF] dark:bg-[#2A2247] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#7655D9] dark:text-[#D4C5FF]">PRO</span>
                        <p class="text-xs font-semibold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.habits.heatmap_pro_hint') }}
                        </p>
                    </div>
                    <a href="{{ route('profile.edit') }}"
                       class="px-3.5 py-1.5 rounded-full btn-primary-gradient text-xs font-semibold shrink-0 text-center">
                        {{ __('ourtask.upgrade.cta') }}
                    </a>
                </div>
            @endif
        </section>

    {{-- TAB 3: ANALYTICS --}}
    @else
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
                <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.habits.weekly_consistency') }}
                </h2>
                <div class="space-y-3">
                    @foreach($analytics['weekly_bars'] as $bar)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs tabular-nums">
                                <span class="font-medium text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ $bar['label'] }}</span>
                                <span class="font-semibold text-light-on-surface dark:text-dark-on-surface">{{ $bar['done'] }}/{{ $bar['due'] }} ({{ $bar['pct'] }}%)</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle overflow-hidden">
                                <div class="h-full rounded-full bg-[#25B987]" style="width: {{ $bar['pct'] }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
                <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.habits.last_14_days') }}
                </h2>
                <div class="grid grid-cols-7 gap-2">
                    @foreach($analytics['history_14'] as $day)
                        <div class="p-2 rounded-xl text-center text-[11px] tabular-nums {{ $day['status'] === 'completed' ? 'bg-[#25B987] text-white font-bold' : ($day['scheduled'] ? 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted' : 'opacity-40 border border-dashed border-light-border') }}">
                            {{ \Carbon\CarbonImmutable::parse($day['date'])->format('d') }}
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Edit Habit Modal --}}
    @if($showEditModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs p-0 sm:p-4"
             role="dialog" aria-modal="true">
            <div class="w-full sm:max-w-2xl h-full sm:h-auto sm:max-h-[90vh] overflow-y-auto bg-light-surface dark:bg-dark-surface sm:rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.habits.edit_title') }}
                    </h2>
                    <button type="button" wire:click="$set('showEditModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="updateHabit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.name') }} <span class="text-[#E05260]">*</span>
                        </label>
                        <input type="text" wire:model="editName" required maxlength="150"
                               class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.description') }}
                        </label>
                        <textarea wire:model="editDescription" rows="2"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.category_label') }}
                            </label>
                            <x-custom-select model="editCategory" :options="$categoryOptions" minWidth="w-full" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.frequency') }}
                            </label>
                            <x-custom-select model="editFrequencyType" :options="$frequencyOptions" minWidth="w-full" />
                        </div>
                    </div>

                    @if($editFrequencyType !== 'daily')
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.schedule_days') }}
                            </label>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                                    @php $activeDay = in_array($day, array_map('intval', $editWeekdays), true); @endphp
                                    <button type="button"
                                            wire:click="toggleEditWeekday({{ $day }})"
                                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition {{ $activeDay ? 'bg-[#7655D9] text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted' }}">
                                        {{ __('ourtask.habits.days.'.$day) }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.target_value') }}
                            </label>
                            <input type="number" wire:model="editTargetValue" min="1"
                                   class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.target_unit') }}
                            </label>
                            <input type="text" wire:model="editTargetUnit" maxlength="40"
                                   class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.notes') }}
                        </label>
                        <textarea wire:model="editNotes" rows="2"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                        <x-secondary-button type="button" wire:click="$set('showEditModal', false)">
                            {{ __('ourtask.actions.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit">
                            {{ __('ourtask.habits.save') }}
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
                    {{ __('ourtask.habits.delete_modal_title', ['name' => $habit->name]) }}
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
</div>
