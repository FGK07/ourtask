<div
    x-data="{
        showSidebarPanel: false,
        dragSource: null,
        dragId: null,
        init() {
            if (window.innerWidth < 640 && this.$wire.viewMode === 'week') {
                this.$wire.setViewMode('agenda');
            }
        },
        startDrag(source, id) {
            this.dragSource = source;
            this.dragId = id;
        },
        dropOnDate(targetDate, targetTime = null) {
            if (this.dragSource && this.dragId) {
                $wire.rescheduleItem(this.dragSource, this.dragId, targetDate, targetTime);
                this.dragSource = null;
                this.dragId = null;
            }
        }
    }"
    class="flex flex-col gap-6"
>
    {{-- Header & Controls --}}
    <section class="flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0">
                <h1 class="font-headline text-2xl sm:text-headline-lg text-light-on-surface dark:text-dark-on-surface leading-none">
                    {{ __('ourtask.calendar.title') }}
                </h1>
                <p class="mt-1.5 font-body text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.calendar.subtitle') }}
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        @click="showSidebarPanel = !showSidebarPanel"
                        :aria-expanded="showSidebarPanel.toString()"
                        :class="showSidebarPanel
                            ? 'bg-violet-50 text-violet-700 border border-violet-200 dark:bg-violet-950/40 dark:text-violet-300 dark:border-violet-800/60'
                            : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-200 dark:border-slate-700'"
                        class="xl:hidden inline-flex items-center gap-1.5 h-10 px-3 rounded-xl text-xs font-semibold transition">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                    </svg>
                    <span x-text="showSidebarPanel ? @js(__('ourtask.calendar.hide_insights')) : @js(__('ourtask.calendar.show_insights'))"></span>
                </button>

                <button type="button"
                        wire:click="openAddModal"
                        class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl btn-primary-gradient font-label text-sm font-semibold shrink-0 shadow-sm">
                    <x-icon name="add" class="w-4 h-4" />
                    <span>{{ __('ourtask.calendar.quick_add_event') }}</span>
                </button>
            </div>
        </div>

        {{-- Period Navigation & 4-Mode View Switcher --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-2">
                <div class="inline-flex items-center rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-1">
                    <button type="button" wire:click="previousPeriod" aria-label="{{ __('ourtask.calendar.prev') }}"
                            class="p-1.5 sm:p-2 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>
                    <button type="button" wire:click="goToday"
                            class="px-3 py-1 rounded-lg text-xs font-semibold text-light-on-surface dark:text-dark-on-surface hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        {{ __('ourtask.calendar.today') }}
                    </button>
                    <button type="button" wire:click="nextPeriod" aria-label="{{ __('ourtask.calendar.next') }}"
                            class="p-1.5 sm:p-2 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                </div>

                <h2 class="font-headline text-sm sm:text-base font-bold text-light-on-surface dark:text-dark-on-surface truncate">
                    {{ $periodLabel }}
                </h2>
            </div>

            <div class="flex overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden gap-1.5 px-0.5 pb-1 whitespace-nowrap shrink-0" role="tablist">
                @foreach(['day' => 'view_day', 'week' => 'view_week', 'month' => 'view_month', 'agenda' => 'view_agenda'] as $mode => $labelKey)
                    <button type="button"
                            wire:click="setViewMode('{{ $mode }}')"
                            role="tab"
                            aria-selected="{{ $viewMode === $mode ? 'true' : 'false' }}"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $viewMode === $mode ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface' }}">
                        {{ __('ourtask.calendar.'.$labelKey) }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Search & Activity Source Filter Pills --}}
        <div class="flex flex-col lg:flex-row lg:items-center gap-2.5 lg:gap-3">
            <div class="relative flex-1 min-w-0">
                <span class="text-light-on-surface-muted dark:text-dark-on-surface-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                    <x-icon name="search" class="w-4 h-4" />
                </span>
                <input type="search"
                       wire:model.live.debounce.250ms="search"
                       placeholder="{{ __('ourtask.calendar.search_placeholder') }}"
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-sm text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple">
            </div>

            <div class="flex overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden gap-1.5 px-0.5 pb-1 shrink-0 whitespace-nowrap">
                @php
                    $sourceFilters = [
                        'task' => __('ourtask.calendar.filter_tasks'),
                        'project_deadline' => __('ourtask.calendar.filter_project_deadlines'),
                        'milestone' => __('ourtask.calendar.filter_milestones'),
                        'habit' => __('ourtask.calendar.filter_habits'),
                        'event' => __('ourtask.calendar.filter_events'),
                    ];
                @endphp
                @foreach($sourceFilters as $src => $srcLabel)
                    @php $activeSrc = in_array($src, $enabledSources, true); @endphp
                    <button type="button"
                            wire:click="toggleSource('{{ $src }}')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeSrc ? 'bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted' }}">
                        <span class="w-2 h-2 rounded-full {{ $activeSrc ? 'bg-[#7655D9]' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                        <span>{{ $srcLabel }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Main Workspace Grid: Calendar View + Sidebar Panel --}}
    <section class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_300px] gap-6 items-start">
        {{-- Calendar Main Area --}}
        <div class="min-w-0">
            {{-- WEEKLY VIEW (Stitch Time Grid 07:00-21:00 + Pastel Cards + Current Time Line) --}}
            @if($viewMode === 'week')
                @php
                    $nowLocal = \Carbon\CarbonImmutable::now(Auth::user()?->timezone ?: (string) config('app.timezone', 'Asia/Jakarta'));
                    $localTodayStr = $nowLocal->toDateString();
                    $nowHour = $nowLocal->hour;
                    $nowMin = $nowLocal->minute;
                    $nowLabel = $nowLocal->format('H:i');
                    $clampedMinutes = max(0, min(15 * 60, (($nowHour - 7) * 60) + $nowMin));
                    $timeLineTopPct = round(($clampedMinutes / (15 * 60)) * 100, 2);
                    $todayColIndex = null;
                    foreach ($weekDays as $wIdx => $wDay) {
                        if ($wDay['date'] === $localTodayStr) {
                            $todayColIndex = $wIdx;
                            break;
                        }
                    }

                    $pastelStyle = function (string $source): string {
                        return match ($source) {
                            'habit' => 'bg-[#25B987]/10 border-[#25B987]',
                            'project_deadline', 'milestone' => 'bg-[#7655D9]/10 border-[#7655D9]',
                            'task' => 'bg-sky-50 dark:bg-sky-950/40 border-sky-500',
                            default => 'bg-amber-50 dark:bg-amber-950/40 border-amber-500',
                        };
                    };
                @endphp

                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-3 sm:p-4 space-y-3">
                    {{-- Week Range Header --}}
                    <div class="flex items-center justify-between gap-2 pb-1">
                        <h2 class="font-headline text-sm sm:text-base font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                            {{ $periodLabel }}
                        </h2>
                    </div>

                    {{-- Horizontal Scrollable 7-Day Grid (No visible scrollbar) --}}
                    <div class="overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                        <div class="min-w-[700px] lg:min-w-0">
                            {{-- 7-Day Column Headers --}}
                            <div class="grid grid-cols-[48px_repeat(7,minmax(0,1fr))] gap-1.5 pb-2 border-b border-light-border dark:border-dark-border items-center">
                                <span></span>
                                @foreach($weekDays as $day)
                                    @php $isTodayCol = $day['date'] === $localTodayStr; @endphp
                                    <button type="button"
                                            wire:click="selectDate('{{ $day['date'] }}')"
                                            @dragover.prevent
                                            @drop.prevent="dropOnDate('{{ $day['date'] }}')"
                                            class="flex flex-col items-center justify-center gap-1 py-1.5 rounded-xl transition {{ $isTodayCol ? 'bg-[#7655D9]/10 dark:bg-[#7655D9]/20' : ($day['is_selected'] ? 'ring-1 ring-[#7655D9]/40 bg-light-surface-subtle/60 dark:bg-dark-surface-subtle/60' : 'hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle') }}">
                                        <span class="text-xs font-medium {{ $isTodayCol ? 'text-[#7655D9] dark:text-[#D4C5FF]' : 'text-slate-500 dark:text-slate-400' }}">
                                            {{ $day['label'] }}
                                        </span>
                                        <span class="{{ $isTodayCol ? 'bg-[#7655D9] text-white w-7 h-7 rounded-full flex items-center justify-center mx-auto' : 'text-light-on-surface dark:text-dark-on-surface' }} text-xs sm:text-sm font-semibold tabular-nums">
                                            {{ $day['day_num'] }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            {{-- All-Day / Untimed Items Row (habits, deadlines, untimed tasks) --}}
                            @php
                                $hasUntimed = collect($weekDays)->contains(fn (array $d): bool => collect($d['items'])->contains(fn (array $it): bool => empty($it['start_time'])));
                            @endphp
                            @if($hasUntimed)
                                <div class="grid grid-cols-[48px_repeat(7,minmax(0,1fr))] gap-1.5 py-2 border-b border-slate-100 dark:border-dark-border/40 items-start">
                                    <span class="text-[10px] font-medium text-slate-400 pt-1 uppercase">{{ __('ourtask.calendar.all_day') }}</span>
                                    @foreach($weekDays as $day)
                                        @php $untimedItems = collect($day['items'])->filter(fn (array $it): bool => empty($it['start_time'])); @endphp
                                        <div @dragover.prevent @drop.prevent="dropOnDate('{{ $day['date'] }}')" class="space-y-1 min-w-0">
                                            @foreach($untimedItems as $item)
                                                <div draggable="{{ in_array($item['source'], ['event', 'task', 'project_deadline'], true) ? 'true' : 'false' }}"
                                                     @dragstart="startDrag('{{ $item['source'] }}', {{ $item['source_id'] }})"
                                                     class="rounded-lg border-l-[3px] px-2 py-1.5 text-left min-w-0 overflow-hidden cursor-pointer {{ $pastelStyle($item['source']) }}">
                                                    <div class="flex items-center gap-1.5 min-w-0">
                                                        @if(in_array($item['source'], ['task', 'habit', 'event'], true))
                                                            <button type="button"
                                                                    wire:click.stop="{{ $item['source'] === 'task' ? 'toggleTask('.$item['source_id'].')' : ($item['source'] === 'habit' ? 'toggleHabit('.$item['source_id'].')' : 'toggleEvent('.$item['source_id'].')') }}"
                                                                    class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0 {{ $item['is_completed'] ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-slate-400 bg-white/80 dark:bg-dark-surface' }}">
                                                                @if($item['is_completed'])<x-icon name="check" class="w-2.5 h-2.5" />@endif
                                                            </button>
                                                        @endif
                                                        <button type="button"
                                                                wire:click="openItemDetail('{{ $item['source'] }}', {{ $item['source_id'] }}, '{{ $item['date'] }}')"
                                                                class="text-left min-w-0 flex-1 text-xs font-semibold truncate {{ $item['is_completed'] ? 'line-through opacity-60' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                                            {{ $item['title'] }}
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Time Grid (07:00 - 21:00) + Current Time Indicator --}}
                            <div class="relative divide-y divide-slate-100 dark:divide-dark-border/40">
                                {{-- Current Time Indicator Line --}}
                                <div class="absolute left-0 right-0 z-10 flex items-center pointer-events-none" style="top: {{ $timeLineTopPct }}%;">
                                    <div class="w-[48px] shrink-0 pr-1 flex justify-start">
                                        <span class="bg-[#7655D9] text-white text-[10px] font-semibold px-1.5 py-0.5 rounded-full tabular-nums leading-none">
                                            {{ $nowLabel }}
                                        </span>
                                    </div>
                                    <div class="flex-1 h-0.5 bg-[#7655D9] relative">
                                        @if($todayColIndex !== null)
                                            <span class="w-2.5 h-2.5 rounded-full bg-[#7655D9] absolute -top-1" style="left: {{ round((($todayColIndex + 0.5) / 7) * 100, 2) }}%;"></span>
                                        @endif
                                    </div>
                                </div>

                                @for($h = 7; $h <= 21; $h++)
                                    @php $hourLabel = sprintf('%02d:00', $h); @endphp
                                    <div class="grid grid-cols-[48px_repeat(7,minmax(0,1fr))] gap-1.5 min-h-[46px] py-1 items-start">
                                        <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500 tabular-nums pt-0.5">
                                            {{ $hourLabel }}
                                        </span>

                                        @foreach($weekDays as $day)
                                            @php
                                                $slotItems = collect($day['items'])->filter(function (array $it) use ($h): bool {
                                                    if (empty($it['start_time'])) {
                                                        return false;
                                                    }
                                                    $itHour = (int) substr((string) $it['start_time'], 0, 2);
                                                    if ($h === 7 && $itHour < 7) {
                                                        return true;
                                                    }
                                                    if ($h === 21 && $itHour > 21) {
                                                        return true;
                                                    }

                                                    return $itHour === $h;
                                                });
                                            @endphp
                                            <div @dragover.prevent @drop.prevent="dropOnDate('{{ $day['date'] }}')" class="space-y-1 min-w-0">
                                                @foreach($slotItems as $item)
                                                    <div draggable="{{ in_array($item['source'], ['event', 'task', 'project_deadline'], true) ? 'true' : 'false' }}"
                                                         @dragstart="startDrag('{{ $item['source'] }}', {{ $item['source_id'] }})"
                                                         class="rounded-lg border-l-[3px] px-2 py-1.5 text-left min-w-0 overflow-hidden cursor-pointer {{ $pastelStyle($item['source']) }}">
                                                        <div class="flex items-center gap-1 min-w-0">
                                                            @if(in_array($item['source'], ['task', 'habit', 'event'], true))
                                                                <button type="button"
                                                                        wire:click.stop="{{ $item['source'] === 'task' ? 'toggleTask('.$item['source_id'].')' : ($item['source'] === 'habit' ? 'toggleHabit('.$item['source_id'].')' : 'toggleEvent('.$item['source_id'].')') }}"
                                                                        class="w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0 {{ $item['is_completed'] ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-slate-400 bg-white/80 dark:bg-dark-surface' }}">
                                                                    @if($item['is_completed'])<x-icon name="check" class="w-2.5 h-2.5" />@endif
                                                                </button>
                                                            @endif
                                                            <button type="button"
                                                                    wire:click="openItemDetail('{{ $item['source'] }}', {{ $item['source_id'] }}, '{{ $item['date'] }}')"
                                                                    class="text-left min-w-0 flex-1 text-xs font-semibold truncate {{ $item['is_completed'] ? 'line-through opacity-60' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                                                {{ $item['title'] }}
                                                            </button>
                                                        </div>
                                                        <p class="text-[10px] text-slate-500 dark:text-slate-400 tabular-nums mt-0.5 truncate">
                                                            {{ $item['start_time'] }}@if($item['end_time'])–{{ $item['end_time'] }}@endif
                                                        </p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>

            {{-- MONTHLY VIEW --}}
            @elseif($viewMode === 'month')
                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-3 sm:p-4 overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                    <div class="min-w-[600px]">
                        <div class="grid grid-cols-7 gap-1.5 text-center pb-2 border-b border-light-border dark:border-dark-border">
                            @foreach([1, 2, 3, 4, 5, 6, 7] as $d)
                                <span class="text-[11px] font-bold uppercase text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ __('ourtask.habits.days.'.$d) }}
                                </span>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-7 gap-1.5 pt-2">
                            @foreach($monthCells as $cell)
                                <div
                                    @dragover.prevent
                                    @drop.prevent="dropOnDate('{{ $cell['date'] }}')"
                                    wire:click="openDayModal('{{ $cell['date'] }}')"
                                    class="min-h-[92px] rounded-xl border p-1.5 cursor-pointer transition {{ $cell['is_selected'] ? 'border-[#7655D9] bg-[#F5F2FF]/50 dark:bg-[#2A2247]/40' : ($cell['in_month'] ? 'border-light-border/70 dark:border-dark-border/70 hover:border-[#7655D9]/50' : 'border-transparent opacity-45 hover:border-[#7655D9]/50') }}"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold tabular-nums {{ $cell['is_selected'] ? 'text-[#7655D9] dark:text-[#D4C5FF]' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                            {{ $cell['day'] }}
                                        </span>
                                        @if(count($cell['items']) > 0)
                                            <span class="text-[10px] font-semibold text-light-on-surface-muted tabular-nums">{{ count($cell['items']) }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-1 space-y-1">
                                        @foreach(array_slice($cell['items'], 0, 2) as $item)
                                            <div
                                                draggable="{{ in_array($item['source'], ['event', 'task', 'project_deadline'], true) ? 'true' : 'false' }}"
                                                @dragstart="startDrag('{{ $item['source'] }}', {{ $item['source_id'] }})"
                                                wire:click.stop="openItemDetail('{{ $item['source'] }}', {{ $item['source_id'] }}, '{{ $item['date'] }}')"
                                                class="px-1.5 py-0.5 rounded text-[10px] font-semibold truncate text-white {{ $item['is_completed'] ? 'opacity-60 line-through' : '' }}"
                                                style="background-color: {{ $item['color'] }};"
                                            >
                                                {{ $item['title'] }}
                                            </div>
                                        @endforeach
                                        @if(count($cell['items']) > 2)
                                            <button type="button"
                                                    wire:click.stop="openDayModal('{{ $cell['date'] }}')"
                                                    class="block w-full text-left text-[10px] font-semibold text-[#7655D9] dark:text-[#D4C5FF] hover:underline px-1 cursor-pointer">
                                                +{{ count($cell['items']) - 2 }} {{ __('ourtask.calendar.more_items') }}
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

            {{-- DAILY VIEW --}}
            @elseif($viewMode === 'day')
                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 sm:p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.calendar.daily_schedule') }}
                        </h3>
                        <button type="button" wire:click="openAddModal('{{ $selectedDate }}')"
                                class="text-xs font-semibold text-[#7655D9] dark:text-[#D4C5FF] hover:underline">
                            + {{ __('ourtask.calendar.quick_add_event') }}
                        </button>
                    </div>

                    @php $allDayItems = $dayItems->where('is_all_day', true); @endphp
                    @if($allDayItems->isNotEmpty())
                        <div class="p-3 rounded-xl bg-light-surface-subtle/60 dark:bg-dark-surface-subtle/60 space-y-2">
                            <p class="text-[11px] font-bold uppercase text-light-on-surface-muted">{{ __('ourtask.calendar.all_day') }}</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($allDayItems as $item)
                                    <button type="button"
                                            wire:click="openItemDetail('{{ $item['source'] }}', {{ $item['source_id'] }}, '{{ $item['date'] }}')"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold text-white {{ $item['is_completed'] ? 'opacity-60 line-through' : '' }}"
                                            style="background-color: {{ $item['color'] }};">
                                        <span>{{ $item['title'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="divide-y divide-light-border/60 dark:divide-dark-border/60">
                        @for($hour = 6; $hour <= 22; $hour++)
                            @php
                                $hourStr = str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':00';
                                $hourItems = $dayItems->filter(fn ($i): bool => $i['start_time'] !== null && str_starts_with((string) $i['start_time'], str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':'));
                            @endphp
                            <div
                                @dragover.prevent
                                @drop.prevent="dropOnDate('{{ $selectedDate }}', '{{ $hourStr }}')"
                                class="py-2.5 flex items-start gap-3 min-h-[48px]"
                            >
                                <span class="w-12 shrink-0 text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                    {{ $hourStr }}
                                </span>
                                <div class="flex-1 space-y-1.5">
                                    @foreach($hourItems as $item)
                                        <div
                                            draggable="{{ in_array($item['source'], ['event', 'task'], true) ? 'true' : 'false' }}"
                                            @dragstart="startDrag('{{ $item['source'] }}', {{ $item['source_id'] }})"
                                            wire:click="openItemDetail('{{ $item['source'] }}', {{ $item['source_id'] }}, '{{ $item['date'] }}')"
                                            class="rounded-xl p-2.5 text-xs font-semibold text-white cursor-pointer flex items-center justify-between gap-2 {{ $item['is_completed'] ? 'opacity-60 line-through' : '' }}"
                                            style="background-color: {{ $item['color'] }};"
                                        >
                                            <span>{{ $item['title'] }}</span>
                                            <span class="text-[10px] opacity-90 tabular-nums">{{ $item['start_time'] }}@if($item['end_time']) – {{ $item['end_time'] }}@endif</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>

            {{-- AGENDA VIEW --}}
            @else
                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 sm:p-5 space-y-4">
                    @if($activities->isEmpty())
                        <x-empty-state icon="calendar_today" :message="__('ourtask.calendar.no_agenda')" />
                    @else
                        @foreach($activities->groupBy('date') as $date => $group)
                            <div class="space-y-2">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#7655D9] dark:text-[#D4C5FF]">
                                    {{ \Carbon\CarbonImmutable::parse($date)->translatedFormat('l, d M Y') }}
                                </h3>
                                <div class="space-y-2">
                                    @foreach($group as $item)
                                        <div class="rounded-xl border border-light-border dark:border-dark-border p-3 flex items-center justify-between gap-3 hover:border-[#B69BFF] transition">
                                            <div class="flex items-center gap-3 min-w-0">
                                                @if(in_array($item['source'], ['task', 'habit', 'event'], true))
                                                    <button type="button"
                                                            wire:click="{{ $item['source'] === 'task' ? 'toggleTask('.$item['source_id'].')' : ($item['source'] === 'habit' ? 'toggleHabit('.$item['source_id'].')' : 'toggleEvent('.$item['source_id'].')') }}"
                                                            class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 {{ $item['is_completed'] ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-gray-300 dark:border-gray-600' }}">
                                                        @if($item['is_completed'])
                                                            <x-icon name="check" class="w-3.5 h-3.5" />
                                                        @endif
                                                    </button>
                                                @else
                                                    <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $item['color'] }};"></span>
                                                @endif

                                                <button type="button"
                                                        wire:click="openItemDetail('{{ $item['source'] }}', {{ $item['source_id'] }}, '{{ $item['date'] }}')"
                                                        class="text-left min-w-0">
                                                    <p class="text-sm font-semibold truncate {{ $item['is_completed'] ? 'line-through opacity-60' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                                        {{ $item['title'] }}
                                                    </p>
                                                    <p class="text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                                        {{ $item['category_label'] }}
                                                        @if($item['start_time']) • {{ $item['start_time'] }}@endif
                                                        @if($item['location']) • {{ $item['location'] }}@endif
                                                    </p>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            @endif
        </div>

        {{-- Sidebar Panel: Mini Calendar, Insights & Pro External Sync --}}
        <aside :class="showSidebarPanel ? 'block' : 'hidden xl:block'" class="space-y-4">
            {{-- Mini Calendar --}}
            <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-light-on-surface dark:text-dark-on-surface">{{ $miniMonthLabel }}</span>
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="previousMiniMonth" aria-label="{{ __('ourtask.calendar.prev') }}"
                                class="p-1.5 sm:p-2 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                            </svg>
                        </button>
                        <button type="button" wire:click="nextMiniMonth" aria-label="{{ __('ourtask.calendar.next') }}"
                                class="p-1.5 sm:p-2 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center">
                    @foreach([1, 2, 3, 4, 5, 6, 7] as $d)
                        <span class="text-[10px] font-bold text-light-on-surface-muted">{{ __('ourtask.habits.days_short.'.$d) }}</span>
                    @endforeach
                    @foreach($miniCells as $mc)
                        <button type="button"
                                wire:click="selectDate('{{ $mc['date'] }}')"
                                class="relative h-7 rounded-lg text-[11px] tabular-nums flex items-center justify-center transition {{ $mc['is_selected'] ? 'bg-[#7655D9] text-white font-bold' : ($mc['in_month'] ? 'text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle' : 'text-light-on-surface-muted/40') }}">
                            <span>{{ $mc['day'] }}</span>
                            @if($mc['has_items'] && ! $mc['is_selected'])
                                <span class="absolute bottom-0.5 w-1 h-1 rounded-full bg-[#25B987]"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Calendar Insights --}}
            <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ __('ourtask.calendar.insights') }}
                    </h3>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                        {{ $insights['total_count'] }}
                    </span>
                </div>

                @if($insights['busiest_day'])
                    <div class="p-2.5 rounded-xl bg-light-surface-subtle/60 dark:bg-dark-surface-subtle/60 text-xs">
                        <span class="text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.calendar.busiest_day') }}:</span>
                        <span class="font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ $insights['busiest_day']['label'] }} ({{ $insights['busiest_day']['count'] }})
                        </span>
                    </div>
                @endif

                <div class="space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-light-on-surface-muted">{{ __('ourtask.calendar.filter_tasks') }}</span>
                        <span class="font-semibold tabular-nums">{{ $insights['distribution']['task'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-light-on-surface-muted">{{ __('ourtask.calendar.filter_habits') }}</span>
                        <span class="font-semibold tabular-nums">{{ $insights['distribution']['habit'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-light-on-surface-muted">{{ __('ourtask.calendar.filter_events') }}</span>
                        <span class="font-semibold tabular-nums">{{ $insights['distribution']['event'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-light-on-surface-muted">{{ __('ourtask.calendar.filter_project_deadlines') }}</span>
                        <span class="font-semibold tabular-nums">{{ $insights['distribution']['project_deadline'] + $insights['distribution']['milestone'] }}</span>
                    </div>
                </div>
            </div>

            {{-- External Calendar Integration (Pro Stub) --}}
            <div class="rounded-2xl bg-[#F5F2FF] dark:bg-[#2A2247] border border-[#E4DFF5] dark:border-dark-border p-4 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.calendar.external_sync') }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white dark:bg-dark-surface text-[#7655D9]">PRO</span>
                </div>
                <p class="text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.calendar.external_sync_desc') }}
                </p>
                @if(! $isPro)
                    <a href="{{ route('profile.edit') }}"
                       class="inline-block mt-1 px-3 py-1.5 rounded-full btn-primary-gradient text-[11px] font-semibold">
                        {{ __('ourtask.upgrade.cta') }}
                    </a>
                @endif
            </div>
        </aside>
    </section>

    {{-- Quick Add / Edit Modal --}}
    @if($showAddModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs p-0 sm:p-4"
             role="dialog" aria-modal="true">
            <div class="w-full sm:max-w-xl h-full sm:h-auto sm:max-h-[90vh] overflow-y-auto bg-light-surface dark:bg-dark-surface sm:rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ $editingEventId ? __('ourtask.calendar.edit_event') : __('ourtask.calendar.quick_add_event') }}
                    </h2>
                    <button type="button" wire:click="$set('showAddModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                @if(! $editingEventId)
                    <div class="flex gap-1.5 p-1 rounded-xl bg-light-surface-subtle dark:bg-dark-surface-subtle">
                        <button type="button" wire:click="$set('modalTab', 'event')"
                                class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition {{ $modalTab === 'event' ? 'bg-white dark:bg-dark-surface text-[#7655D9] shadow-xs' : 'text-light-on-surface-muted' }}">
                            {{ __('ourtask.calendar.tab_new_event') }}
                        </button>
                        <button type="button" wire:click="$set('modalTab', 'schedule_task')"
                                class="flex-1 py-1.5 rounded-lg text-xs font-semibold transition {{ $modalTab === 'schedule_task' ? 'bg-white dark:bg-dark-surface text-[#7655D9] shadow-xs' : 'text-light-on-surface-muted' }}">
                            {{ __('ourtask.calendar.tab_schedule_task') }}
                        </button>
                    </div>
                @endif

                @if($modalTab === 'event')
                    <form wire:submit="saveEvent" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.calendar.event_title') }} <span class="text-[#E05260]">*</span>
                            </label>
                            <input type="text" wire:model="eventTitle" required maxlength="180"
                                   class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                            <div>
                                <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                    {{ __('ourtask.calendar.category') }}
                                </label>
                                <x-custom-select model="eventCategory" :options="$eventCategoryOptions" minWidth="w-full" />
                            </div>
                            <div class="overflow-visible">
                                <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                    {{ __('ourtask.calendar.date') }}
                                </label>
                                <x-custom-date-picker model="eventDate" position="top" />
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                                <input type="checkbox" wire:model.live="eventIsAllDay" class="rounded text-[#7655D9] focus:ring-[#7655D9]">
                                <span>{{ __('ourtask.calendar.all_day') }}</span>
                            </label>
                        </div>

                        @if(! $eventIsAllDay)
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.start_time') }}</label>
                                    <input type="time" wire:model="eventStartTime" class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.end_time') }}</label>
                                    <input type="time" wire:model="eventEndTime" class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3 py-2 text-sm">
                                </div>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                            <div>
                                <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.recurrence') }}</label>
                                <x-custom-select model="eventRecurrenceRule" :options="$recurrenceOptions" minWidth="w-full" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.reminder') }}</label>
                                <x-custom-select model="eventReminderMinutes" :options="$reminderOptions" minWidth="w-full" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.location') }}</label>
                            <input type="text" wire:model="eventLocation" maxlength="255"
                                   class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.color') }}</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach($colorPalette as $hex)
                                    <button type="button" wire:click="$set('eventColor', '{{ $hex }}')"
                                            class="w-7 h-7 rounded-full {{ strtoupper($eventColor) === strtoupper($hex) ? 'ring-2 ring-offset-2 ring-[#7655D9]' : '' }}"
                                            style="background-color: {{ $hex }};"></button>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                            <x-secondary-button type="button" wire:click="$set('showAddModal', false)">
                                {{ __('ourtask.actions.cancel') }}
                            </x-secondary-button>
                            <x-primary-button type="submit">
                                {{ __('ourtask.calendar.save_event') }}
                            </x-primary-button>
                        </div>
                    </form>
                @else
                    <form wire:submit="scheduleExistingTask" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.select_task') }}</label>
                            <x-custom-select model="scheduleTaskId" :options="$unscheduledTasks" :placeholder="__('ourtask.calendar.select_task_placeholder')" minWidth="w-full" />
                        </div>
                        <div class="overflow-visible">
                            <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.date') }}</label>
                            <x-custom-date-picker model="scheduleDate" position="top" />
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.start_time') }}</label>
                                <input type="time" wire:model="scheduleStartTime" class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1.5">{{ __('ourtask.calendar.end_time') }}</label>
                                <input type="time" wire:model="scheduleEndTime" class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                            <x-secondary-button type="button" wire:click="$set('showAddModal', false)">
                                {{ __('ourtask.actions.cancel') }}
                            </x-secondary-button>
                            <x-primary-button type="submit">
                                {{ __('ourtask.calendar.schedule_task_cta') }}
                            </x-primary-button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- Detail Modal --}}
    @if($showDetailModal && $detailItem)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-bold text-white mb-2"
                              style="background-color: {{ $detailItem['color'] }};">
                            {{ $detailItem['category_label'] }}
                        </span>
                        <h3 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface break-words">
                            {{ $detailItem['title'] }}
                        </h3>
                    </div>
                    <button type="button" wire:click="$set('showDetailModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <div class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted space-y-1">
                    <p>{{ \Carbon\CarbonImmutable::parse($detailItem['date'])->translatedFormat('l, d M Y') }} @if($detailItem['start_time']) • {{ $detailItem['start_time'] }} @if($detailItem['end_time'])– {{ $detailItem['end_time'] }}@endif @endif</p>
                    @if($detailItem['location'])
                        <p>{{ __('ourtask.calendar.location') }}: {{ $detailItem['location'] }}</p>
                    @endif
                    @if($detailItem['description'])
                        <p class="pt-2 text-sm text-light-on-surface dark:text-dark-on-surface">{{ $detailItem['description'] }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                    @if($detailItem['source'] === 'event')
                        <button type="button"
                                wire:click="openEditEventModal({{ $detailItem['source_id'] }})"
                                class="px-4 py-2 rounded-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-xs font-semibold">
                            {{ __('ourtask.calendar.edit_event') }}
                        </button>
                        <button type="button"
                                wire:click="deleteEvent({{ $detailItem['source_id'] }})"
                                class="px-4 py-2 rounded-full bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-950/30 dark:text-red-400 dark:border-red-900/50 dark:hover:bg-red-950/50 text-xs font-semibold transition">
                            {{ __('ourtask.actions.delete') }}
                        </button>
                    @elseif($detailItem['url'])
                        <a href="{{ $detailItem['url'] }}"
                           class="px-4 py-2 rounded-full btn-primary-gradient text-xs font-semibold">
                            {{ __('ourtask.calendar.open_source') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Day Detail Pop-up Modal (Month View Date / +X more) --}}
    @if($showDayModal)
        @php
            $dayModalDateLabel = \Carbon\CarbonImmutable::parse($selectedDate)->translatedFormat('D, d M Y');
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4"
             role="dialog" aria-modal="true"
             wire:click.self="$set('showDayModal', false)">
            <div class="w-full max-w-md mx-4 rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-xl p-5 space-y-4">
                <header class="flex items-center justify-between gap-3 pb-2 border-b border-light-border/60 dark:border-dark-border/60">
                    <div class="flex items-center gap-2 min-w-0">
                        <h3 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface truncate">
                            {{ $dayModalDateLabel }}
                        </h3>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] tabular-nums shrink-0">
                            {{ $dayItems->count() }}
                        </span>
                    </div>
                    <button type="button"
                            wire:click="$set('showDayModal', false)"
                            aria-label="{{ __('ourtask.actions.close') }}"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </header>

                <div class="max-h-[55vh] overflow-y-auto space-y-2 pr-1">
                    @forelse($dayItems as $item)
                        @php
                            $itemSource = $item['source'] ?? 'event';
                            $itemCompleted = (bool) ($item['is_completed'] ?? false);
                            $itemColor = $item['color'] ?? '#7655D9';
                            $itemLabel = $item['source_label'] ?? match ($itemSource) {
                                'task' => 'Task',
                                'habit' => 'Habit',
                                'project_deadline' => 'Project',
                                'milestone' => 'Milestone',
                                'event' => 'Event',
                                default => 'Item',
                            };
                            $itemStart = $item['start_time'] ?? null;
                            $itemEnd = $item['end_time'] ?? null;
                        @endphp
                        <div class="p-3 rounded-xl border border-light-border/70 dark:border-dark-border/70 bg-light-canvas/60 dark:bg-dark-surface-subtle/60 flex items-start gap-2.5">
                            @if(in_array($itemSource, ['task', 'habit', 'event'], true))
                                <button type="button"
                                        wire:click="{{ $itemSource === 'task' ? 'toggleTask('.$item['source_id'].')' : ($itemSource === 'habit' ? 'toggleHabit('.$item['source_id'].')' : 'toggleEvent('.$item['source_id'].')') }}"
                                        class="mt-0.5 w-4 h-4 rounded-full border flex items-center justify-center shrink-0 {{ $itemCompleted ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-slate-400 bg-white dark:bg-dark-surface' }}">
                                    @if($itemCompleted)<x-icon name="check" class="w-3 h-3" />@endif
                                </button>
                            @else
                                <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $itemColor }};"></span>
                            @endif

                            <button type="button"
                                    wire:click="$set('showDayModal', false); openItemDetail('{{ $itemSource }}', {{ $item['source_id'] }}, '{{ $item['date'] }}')"
                                    class="text-left flex-1 min-w-0">
                                <p class="text-xs font-semibold break-words {{ $itemCompleted ? 'line-through opacity-60' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                    {{ $item['title'] }}
                                </p>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-light-on-surface-muted">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold text-white" style="background-color: {{ $itemColor }};">
                                        {{ $itemLabel }}
                                    </span>
                                    @if($itemStart)
                                        <span class="tabular-nums">{{ $itemStart }}@if($itemEnd) – {{ $itemEnd }}@endif</span>
                                    @endif
                                </div>
                            </button>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.calendar.empty_day') }}
                        </p>
                    @endforelse
                </div>

                <footer class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-light-border/60 dark:border-dark-border/60">
                    <button type="button"
                            wire:click="$set('showDayModal', false); openAddModal('{{ $selectedDate }}')"
                            class="px-4 py-2 rounded-xl btn-primary-gradient text-xs font-semibold inline-flex items-center gap-1.5">
                        <x-icon name="add" class="w-4 h-4" />
                        <span>{{ __('ourtask.calendar.quick_add_event') }}</span>
                    </button>
                    <button type="button"
                            wire:click="$set('showDayModal', false)"
                            class="px-4 py-2 rounded-xl border border-light-border dark:border-dark-border text-xs font-semibold text-light-on-surface-muted hover:text-light-on-surface">
                        {{ __('ourtask.actions.close') }}
                    </button>
                </footer>
            </div>
        </div>
    @endif
</div>
