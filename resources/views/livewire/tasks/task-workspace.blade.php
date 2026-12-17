@php
    $tabBase = 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl font-label text-xs sm:text-sm font-semibold whitespace-nowrap shrink-0 transition-colors duration-150';
    $tabActive = 'bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/20';
    $tabIdle = 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface';

    $priorityDots = [
        'none' => 'bg-slate-400 dark:bg-slate-500',
        'low' => 'bg-[#8C68F2]',
        'medium' => 'bg-[#D99016]',
        'high' => 'bg-[#E05260]',
        'urgent' => 'bg-[#D12C3E]',
    ];
    $priorityOptions = collect(\App\Enums\TaskPriority::cases())->map(fn ($p) => [
        'value' => $p->value,
        'label' => __('ourtask.tasks.priorities.' . $p->value),
        'dot' => $priorityDots[$p->value] ?? 'bg-slate-400',
    ])->all();
    $priorityFilterOptions = array_merge(
        [['value' => '', 'label' => __('ourtask.tasks.all_priorities'), 'dot' => null]],
        $priorityOptions
    );
    $statusOptions = collect(\App\Enums\TaskStatus::cases())->map(fn ($s) => [
        'value' => $s->value,
        'label' => __('ourtask.tasks.statuses.' . $s->value),
        'dot' => null,
    ])->all();
    $statusFilterOptions = array_merge(
        [['value' => '', 'label' => __('ourtask.tasks.all_statuses'), 'dot' => null]],
        $statusOptions
    );
    $projectOptions = array_merge(
        [['value' => '', 'label' => __('ourtask.tasks.inbox_option'), 'dot' => null]],
        $activeProjects->map(fn ($p) => [
            'value' => (string) $p->id,
            'label' => $p->name,
            'dot' => null,
        ])->all()
    );
    $projectFilterOptions = array_merge(
        [['value' => '', 'label' => __('ourtask.tasks.all_projects'), 'dot' => null]],
        $activeProjects->map(fn ($p) => [
            'value' => (string) $p->id,
            'label' => $p->name,
            'dot' => null,
        ])->all()
    );
    $labelFilterOptions = array_merge(
        [['value' => '', 'label' => __('ourtask.tasks.all_labels'), 'dot' => null]],
        collect($availableLabels)->map(fn ($l) => [
            'value' => $l,
            'label' => '#' . $l,
            'dot' => null,
        ])->all()
    );
    $sortOptions = [
        ['value' => 'newest', 'label' => __('ourtask.tasks.sort.newest'), 'dot' => null],
        ['value' => 'due_date', 'label' => __('ourtask.tasks.sort.due_date'), 'dot' => null],
        ['value' => 'scheduled_date', 'label' => __('ourtask.tasks.sort.scheduled_date'), 'dot' => null],
        ['value' => 'priority', 'label' => __('ourtask.tasks.sort.priority'), 'dot' => null],
    ];
    $recurrenceOptions = collect(\App\Enums\TaskRecurrence::cases())->map(fn ($r) => [
        'value' => $r->value,
        'label' => __('ourtask.tasks.recurrence.' . $r->value),
        'dot' => null,
    ])->all();
@endphp

<div x-data="{ showFilters: {{ $view === 'all' ? 'true' : 'false' }}, selectMode: false }" class="flex flex-col gap-5">
    {{-- Page Header, Search & Quick Add --}}
    <section class="flex flex-col gap-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="font-headline text-2xl font-bold tracking-tight text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.nav.tasks') }}
                </h1>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.tasks.subtitle') }}
                    @if($view === 'today')
                        <span class="tabular-nums">• {{ $localToday }}</span>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative flex-1 min-w-[180px] sm:w-64">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10.5 3.75a6.75 6.75 0 1 0 0 13.5 6.75 6.75 0 0 0 0-13.5ZM2.25 10.5a8.25 8.25 0 1 1 14.59 5.28l4.69 4.69a.75.75 0 1 1-1.06 1.06l-4.69-4.69A8.25 8.25 0 0 1 2.25 10.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <input
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="{{ __('ourtask.nav.search_placeholder') }}"
                        class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-light-surface dark:bg-dark-surface pl-9 pr-3 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"
                    >
                </div>

                <button
                    type="button"
                    wire:click="openQuickAdd"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition shrink-0"
                >
                    <x-icon name="add" class="w-4 h-4" />
                    <span>{{ __('ourtask.tasks.quick_add') }}</span>
                </button>
            </div>
        </div>

        {{-- 5 Horizontal Scrollable Navigation Tabs + View/Filter Controls --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div role="tablist" aria-label="Task views" class="flex overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden gap-1.5 px-0.5 pb-1.5">
                <button type="button"
                        wire:click="setTab('unscheduled')"
                        role="tab"
                        aria-selected="{{ $tab === 'unscheduled' ? 'true' : 'false' }}"
                        class="{{ $tabBase }} {{ $tab === 'unscheduled' ? $tabActive : $tabIdle }}">
                    <x-icon name="inbox" class="w-4 h-4" />
                    <span>{{ __('ourtask.tasks.tabs.unscheduled') }}</span>
                </button>

                <button type="button"
                        wire:click="setTab('today')"
                        role="tab"
                        aria-selected="{{ $tab === 'today' ? 'true' : 'false' }}"
                        class="{{ $tabBase }} {{ $tab === 'today' ? $tabActive : $tabIdle }}">
                    <x-icon name="today" class="w-4 h-4" />
                    <span>{{ __('ourtask.nav.today') }}</span>
                </button>

                <button type="button"
                        wire:click="setTab('upcoming')"
                        role="tab"
                        aria-selected="{{ $tab === 'upcoming' ? 'true' : 'false' }}"
                        class="{{ $tabBase }} {{ $tab === 'upcoming' ? $tabActive : $tabIdle }}">
                    <x-icon name="event_upcoming" class="w-4 h-4" />
                    <span>{{ __('ourtask.nav.upcoming') }}</span>
                </button>

                <button type="button"
                        wire:click="setTab('completed')"
                        role="tab"
                        aria-selected="{{ $tab === 'completed' ? 'true' : 'false' }}"
                        class="{{ $tabBase }} {{ $tab === 'completed' ? $tabActive : $tabIdle }}">
                    <x-icon name="check_circle" class="w-4 h-4" />
                    <span>{{ __('ourtask.tasks.statuses.completed') }}</span>
                </button>

                <button type="button"
                        wire:click="setTab('board')"
                        role="tab"
                        aria-selected="{{ $tab === 'board' ? 'true' : 'false' }}"
                        class="{{ $tabBase }} {{ $tab === 'board' ? $tabActive : $tabIdle }}">
                    <x-icon name="view_kanban" class="w-4 h-4" />
                    <span>{{ __('ourtask.tasks.board') }}</span>
                </button>
            </div>

            <div class="flex items-center justify-end gap-2 shrink-0">
                <button type="button"
                        wire:click="setViewMode('list')"
                        aria-label="List view"
                        class="w-9 h-9 rounded-xl flex items-center justify-center border border-light-border dark:border-dark-border transition-colors {{ $viewMode === 'list' ? 'bg-[#F5F2FF] dark:bg-dark-lavender-card text-[#7655D9] dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                    <x-icon name="format_list_bulleted" class="w-4 h-4" />
                </button>
                <button type="button"
                        wire:click="setViewMode('board')"
                        aria-label="Kanban board view"
                        class="w-9 h-9 rounded-xl flex items-center justify-center border border-light-border dark:border-dark-border transition-colors {{ $viewMode === 'board' ? 'bg-[#F5F2FF] dark:bg-dark-lavender-card text-[#7655D9] dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                    <x-icon name="view_kanban" class="w-4 h-4" />
                </button>
                <button type="button"
                        @click="showFilters = !showFilters"
                        aria-label="Filter and sort"
                        :class="showFilters ? 'bg-[#F5F2FF] dark:bg-dark-lavender-card text-[#7655D9] dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted'"
                        class="w-9 h-9 rounded-xl flex items-center justify-center border border-light-border dark:border-dark-border transition-colors">
                    <x-icon name="filter_alt" class="w-4 h-4" />
                </button>
            </div>
        </div>
    </section>

    {{-- Filter & Sort Toolbar (2-col mobile, 3-col tablet, compact row desktop) --}}
    <div x-show="showFilters" x-transition class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-3.5 shadow-sm" style="display: none;">
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 lg:flex lg:flex-row lg:flex-wrap lg:items-center lg:gap-2">
            <x-custom-select
                model="statusFilter"
                :options="$statusFilterOptions"
                :compact="true"
                minWidth="w-full lg:w-auto lg:min-w-[140px]"
                ariaLabel="{{ __('ourtask.tasks.status') }}"
            />
            <x-custom-select
                model="priorityFilter"
                :options="$priorityFilterOptions"
                :compact="true"
                minWidth="w-full lg:w-auto lg:min-w-[140px]"
                ariaLabel="{{ __('ourtask.tasks.priority') }}"
            />
            <x-custom-select
                model="projectFilter"
                :options="$projectFilterOptions"
                :compact="true"
                minWidth="w-full lg:w-auto lg:min-w-[140px]"
                ariaLabel="{{ __('ourtask.tasks.project') }}"
            />
            <x-custom-select
                model="labelFilter"
                :options="$labelFilterOptions"
                :compact="true"
                minWidth="w-full lg:w-auto lg:min-w-[140px]"
                ariaLabel="{{ __('ourtask.tasks.labels_label') }}"
            />
            <div class="col-span-2 sm:col-span-1 lg:w-auto">
                <x-custom-select
                    model="sortBy"
                    :options="$sortOptions"
                    :compact="true"
                    minWidth="w-full lg:w-auto lg:min-w-[140px]"
                    ariaLabel="{{ __('ourtask.inbox.sort_label') }}"
                />
            </div>
        </div>
    </div>

    {{-- Bulk Actions Bar --}}
    @if (count($selectedTaskIds) > 0)
        <div class="rounded-2xl bg-[#F5F2FF] dark:bg-[#2A2247] border border-[#D4C5FF] dark:border-[#5033A9] px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-[#7655D9] dark:text-[#D4C5FF]">
                    {{ __('ourtask.tasks.selected_count', ['count' => count($selectedTaskIds)]) }}
                </span>
                <button type="button" wire:click="clearSelection" class="text-xs text-light-on-surface-muted hover:underline">
                    {{ __('ourtask.actions.cancel') }}
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($view === 'completed')
                    <button
                        type="button"
                        wire:click="bulkReopen"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#7655D9] text-white hover:opacity-95 transition"
                    >
                        {{ __('ourtask.tasks.reopen_selected') }}
                    </button>
                @else
                    <button
                        type="button"
                        wire:click="bulkComplete"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#25B987] text-white hover:opacity-95 transition"
                    >
                        {{ __('ourtask.tasks.mark_completed') }}
                    </button>
                @endif

                <div class="flex items-center gap-1.5">
                    <x-custom-select
                        model="bulkPriority"
                        :options="$priorityOptions"
                        :compact="true"
                        minWidth="min-w-[120px]"
                        ariaLabel="{{ __('ourtask.tasks.set_priority') }}"
                    />
                    <button
                        type="button"
                        wire:click="bulkSetPriority"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-dark-surface border border-[#D4C5FF] dark:border-[#5033A9] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition"
                    >
                        {{ __('ourtask.tasks.set_priority') }}
                    </button>
                </div>

                <button
                    type="button"
                    wire:click="bulkDelete"
                    wire:confirm="{{ __('ourtask.tasks.bulk_delete_confirm') }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#FFF0F1] dark:bg-[#3D1B22] text-[#E05260] hover:opacity-90 transition"
                >
                    {{ __('ourtask.tasks.delete_selected') }}
                </button>
            </div>
        </div>
    @endif

    {{-- List View Section --}}
    @if($viewMode === 'list')
        <section aria-label="Task List"
                 wire:loading.class="opacity-70"
                 wire:target="switchTab,setTab,setViewMode,search,statusFilter,priorityFilter,projectFilter,labelFilter,sortBy"
                 class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 sm:p-6 flex flex-col gap-5 transition-opacity">
            <header class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        @if ($view === 'unscheduled')
                            {{ __('ourtask.tasks.tabs.unscheduled') }}
                        @elseif ($view === 'completed')
                            {{ __('ourtask.tasks.statuses.completed') }}
                        @else
                            {{ __('ourtask.nav.' . ($view === 'all' ? 'all_tasks' : $view)) }}
                        @endif
                    </h2>
                    <div class="flex items-center gap-2">
                        <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                            {{ __('ourtask.dashboard.tasks_count', ['count' => $totalCount]) }}
                            @if($highPriorityCount > 0)
                                • {{ __('ourtask.dashboard.high_priority_count', ['count' => $highPriorityCount]) }}
                            @endif
                        </p>
                        @if($totalCount > 0)
                            <button
                                type="button"
                                @click="selectMode = !selectMode; if (!selectMode) $wire.clearSelection()"
                                class="sm:hidden px-2 py-0.5 rounded-lg text-[11px] font-semibold border border-light-border dark:border-dark-border transition"
                                :class="selectMode ? 'bg-[#F5F2FF] text-[#7655D9] border-[#D4C5FF]' : 'text-light-on-surface-muted'"
                                x-text="selectMode ? @js(__('ourtask.tasks.done_selecting')) : @js(__('ourtask.tasks.select_mode'))"
                            ></button>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col items-end gap-1 min-w-[180px]">
                    <span class="text-xs font-medium text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ __('ourtask.tasks.progress_summary', ['completed' => $completedCount, 'total' => $totalCount, 'percent' => $progressPct]) }}
                    </span>
                    <div class="w-44 h-2 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle overflow-hidden">
                        <div class="h-full rounded-full bg-[#25B987] transition-all duration-300" style="width: {{ $progressPct }}%;"></div>
                    </div>
                </div>
            </header>

            @if($view === 'today')
                @if($overdue->isNotEmpty())
                    <div class="flex flex-col gap-2.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#E05260] flex items-center gap-1.5">
                            <x-icon name="warning" class="w-4 h-4" />
                            <span>{{ __('ourtask.tasks.overdue') }} ({{ $overdue->count() }})</span>
                        </h3>
                        <div class="flex flex-col gap-2.5">
                            @foreach($overdue as $task)
                                @include('livewire.tasks.partials.task-row', ['task' => $task, 'activeProjects' => $activeProjects])
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($tasks->isEmpty() && $overdue->isEmpty())
                    <x-empty-state icon="task_alt" :message="__('ourtask.tasks.empty')" />
                @else
                    <div class="flex flex-col gap-2.5">
                        @foreach($tasks as $task)
                            @include('livewire.tasks.partials.task-row', ['task' => $task, 'activeProjects' => $activeProjects])
                        @endforeach
                    </div>
                @endif
            @elseif($view === 'upcoming')
                @if($groupedTasks->isEmpty())
                    <x-empty-state icon="calendar_today" :message="__('ourtask.tasks.empty')" />
                @else
                    <div class="flex flex-col gap-5">
                        @foreach($groupedTasks as $date => $dateTasks)
                            <div class="flex flex-col gap-2.5">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">{{ $date }}</h3>
                                <div class="flex flex-col gap-2.5">
                                    @foreach($dateTasks as $task)
                                        @include('livewire.tasks.partials.task-row', ['task' => $task, 'activeProjects' => $activeProjects])
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @else
                @if($tasks->isEmpty())
                    <x-empty-state icon="inbox" :message="__('ourtask.tasks.empty')" />
                @else
                    <div class="flex flex-col gap-2.5">
                        @foreach($tasks as $task)
                            @include('livewire.tasks.partials.task-row', ['task' => $task, 'activeProjects' => $activeProjects])
                        @endforeach
                    </div>
                @endif
            @endif
        </section>
    @else
        {{-- Responsive Kanban Board View (Horizontal Snap on Mobile/Tablet, 3 Columns on Desktop) --}}
        @php
            $allForBoard = $view === 'today' ? $overdue->concat($tasks) : $tasks;
            $boardColumns = [
                'todo' => [
                    'label' => __('ourtask.tasks.statuses.todo'),
                    'tasks' => $allForBoard->filter(fn ($t) => $t->status === \App\Enums\TaskStatus::Todo),
                    'containerClass' => 'bg-light-surface-subtle dark:bg-dark-surface border border-light-border dark:border-dark-border',
                    'dotClass' => 'bg-slate-400',
                    'titleClass' => 'text-light-on-surface dark:text-dark-on-surface',
                ],
                'in_progress' => [
                    'label' => __('ourtask.tasks.statuses.in_progress'),
                    'tasks' => $allForBoard->filter(fn ($t) => $t->status === \App\Enums\TaskStatus::InProgress),
                    'containerClass' => 'bg-light-surface-subtle dark:bg-dark-surface border border-light-border dark:border-dark-border',
                    'dotClass' => 'bg-info-text',
                    'titleClass' => 'text-info-text',
                ],
                'completed' => [
                    'label' => __('ourtask.tasks.statuses.completed'),
                    'tasks' => $allForBoard->filter(fn ($t) => $t->status === \App\Enums\TaskStatus::Completed),
                    'containerClass' => 'bg-[#F2FCF8] dark:bg-dark-mint-card border border-[#BFEAD9] dark:border-dark-border',
                    'dotClass' => 'bg-[#25B987]',
                    'titleClass' => 'text-[#25B987]',
                ],
            ];
        @endphp

        <section
            x-ref="kanbanBoard"
            x-data="kanbanAutoScroll($wire)"
            @dragover.prevent="handlePointerMove($event.clientX)"
            @dragenter.prevent="handlePointerMove($event.clientX)"
            @dragend.window="stopDrag()"
            @drop.window="stopDrag()"
            @click.capture="if (suppressClick) { $event.preventDefault(); $event.stopPropagation(); suppressClick = false; }"
            :class="(isDragging || isTouchDragging) ? 'snap-none scroll-auto' : 'snap-x snap-mandatory'"
            :style="isTouchDragging ? 'touch-action: none; scroll-snap-type: none; scroll-behavior: auto;' : ''"
            aria-label="Kanban Board View"
            class="flex overflow-x-auto gap-3 p-1.5 pb-4 lg:grid lg:grid-cols-3 lg:gap-4 lg:overflow-visible lg:p-1.5 items-stretch"
        >
            {{-- Floating Ghost Card for Touch Drag --}}
            <template x-if="isTouchDragging && ghostTask">
                <div
                    class="fixed z-50 pointer-events-none w-[260px] rounded-2xl border-2 border-[#7655D9] bg-white dark:bg-dark-surface-subtle shadow-2xl p-3 flex flex-col gap-2"
                    :style="`left: ${ghostX}px; top: ${ghostY}px; transform: translate(-50%, -50%);`"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-1.5 min-w-0 flex-1">
                            <span class="mt-0.5 text-[#7655D9] shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                    <circle cx="5.5" cy="3.5" r="1.25" />
                                    <circle cx="10.5" cy="3.5" r="1.25" />
                                    <circle cx="5.5" cy="8" r="1.25" />
                                    <circle cx="10.5" cy="8" r="1.25" />
                                    <circle cx="5.5" cy="12.5" r="1.25" />
                                    <circle cx="10.5" cy="12.5" r="1.25" />
                                </svg>
                            </span>
                            <p class="text-sm font-semibold text-light-on-surface dark:text-dark-on-surface line-clamp-2 break-words" x-text="ghostTask.title"></p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5" x-show="ghostTask.priorityLabel || ghostTask.dueDateLabel">
                        <template x-if="ghostTask.priorityLabel">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold" :class="ghostTask.priorityClass" x-text="ghostTask.priorityLabel"></span>
                        </template>
                        <template x-if="ghostTask.dueDateLabel">
                            <span class="text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums" x-text="ghostTask.dueDateLabel"></span>
                        </template>
                    </div>
                </div>
            </template>

            @foreach ($boardColumns as $colKey => $col)
                <div data-kanban-column="{{ $colKey }}"
                     @dragover.prevent="dragOverStatus = '{{ $colKey }}'; handlePointerMove($event.clientX)"
                     @dragleave.self="if (dragOverStatus === '{{ $colKey }}') dragOverStatus = null"
                     @drop.prevent="dropOnColumn('{{ $colKey }}', $event)"
                     :class="dragOverStatus === '{{ $colKey }}' ? 'ring-2 ring-inset ring-[#7655D9] bg-[#F5F2FF]/70 dark:bg-dark-lavender-card/50 shadow-md' : ''"
                     class="min-w-[85vw] sm:min-w-[300px] lg:min-w-0 snap-center {{ $col['containerClass'] }} rounded-2xl p-4 flex flex-col gap-3 min-h-[240px] flex-1 transition-all duration-150">
                    <div class="flex items-center justify-between px-1">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full {{ $col['dotClass'] }}"></span>
                            <h3 class="text-sm font-bold {{ $col['titleClass'] }}">{{ $col['label'] }}</h3>
                            <span class="px-2 py-0.5 rounded-full bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border text-xs font-semibold tabular-nums text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ $col['tasks']->count() }}</span>
                        </div>
                    </div>

                    <div data-kanban-list="{{ $colKey }}" class="flex flex-col gap-2.5 flex-1">
                        @foreach ($col['tasks'] as $task)
                            @php
                                $priorityLabel = $task->priority->value !== 'none'
                                    ? __('ourtask.tasks.priorities.' . $task->priority->value)
                                    : '';
                                $priorityClass = $task->priority->value === 'urgent' || $task->priority->value === 'high'
                                    ? 'bg-[#FFF0F1] text-[#E05260]'
                                    : ($task->priority->value === 'medium' ? 'bg-[#FFF8EB] text-[#D99016]' : 'bg-[#F4F2FC] text-[#7655D9]');
                                $cardDate = $task->due_date ?? $task->scheduled_date;
                                $dueDateLabel = $cardDate ? $cardDate->format('d M') : '';
                            @endphp
                            <div wire:key="board-{{ $colKey }}-{{ $task->id }}"
                                 data-kanban-card
                                 data-task-id="{{ $task->id }}"
                                 data-task-status="{{ $colKey }}"
                                 data-task-title="{{ $task->title }}"
                                 data-task-priority-label="{{ $priorityLabel }}"
                                 data-task-priority-class="{{ $priorityClass }}"
                                 data-task-date-label="{{ $dueDateLabel }}"
                                 draggable="true"
                                 @dragstart="startDrag({{ $task->id }}, '{{ $colKey }}', $event)"
                                 @dragend="stopDrag()"
                                 @touchstart="scheduleLongPress($event)"
                                 @contextmenu.prevent
                                 style="-webkit-touch-callout: none; -webkit-user-select: none; user-select: none;"
                                 :class="{ 'opacity-40 scale-95': draggedTaskId === {{ $task->id }} }"
                                 class="bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border rounded-xl p-3.5 flex flex-col gap-2.5 cursor-grab active:cursor-grabbing transition-all duration-150 select-none">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-start gap-1.5 min-w-0 flex-1">
                                        <button
                                            type="button"
                                            data-drag-handle
                                            aria-label="Drag task"
                                            style="touch-action: none;"
                                            @touchstart.stop="startTouchFromHandle($event)"
                                            @pointerdown="if ($event.pointerType !== 'mouse') startTouchFromHandle($event)"
                                            class="mt-0.5 p-1 -ml-1 rounded-md text-light-on-surface-muted/70 hover:text-[#7655D9] dark:text-dark-on-surface-muted/70 dark:hover:text-[#A488FF] cursor-grab active:cursor-grabbing touch-none shrink-0"
                                        >
                                            <svg class="w-4 h-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                                                <circle cx="5.5" cy="3.5" r="1.25" />
                                                <circle cx="10.5" cy="3.5" r="1.25" />
                                                <circle cx="5.5" cy="8" r="1.25" />
                                                <circle cx="10.5" cy="8" r="1.25" />
                                                <circle cx="5.5" cy="12.5" r="1.25" />
                                                <circle cx="10.5" cy="12.5" r="1.25" />
                                            </svg>
                                        </button>
                                        <button type="button" wire:click="openDetail({{ $task->id }})" class="text-left text-sm font-semibold text-light-on-surface dark:text-dark-on-surface hover:text-[#7655D9] break-words min-w-0 flex-1">
                                            {{ $task->title }}
                                        </button>
                                    </div>
                                    <button type="button" data-no-long-press wire:click="toggleComplete({{ $task->id }})" class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 {{ $task->isCompleted() ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border hover:border-[#7655D9]' }}">
                                        @if ($task->isCompleted())
                                            <x-icon name="check" class="w-3 h-3" />
                                        @endif
                                    </button>
                                </div>

                                @if ($priorityLabel !== '' || $dueDateLabel !== '')
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($priorityLabel !== '')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $priorityClass }}">
                                                {{ $priorityLabel }}
                                            </span>
                                        @endif
                                        @if ($dueDateLabel !== '')
                                            <span class="text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                                {{ $dueDateLabel }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                {{-- Quick Status Switcher (Unified across Desktop, Tablet, Mobile) --}}
                                <div class="flex flex-wrap items-center gap-1.5 pt-1.5 border-t border-light-border/60 dark:border-dark-border/60">
                                    @foreach (\App\Enums\TaskStatus::cases() as $targetStatus)
                                        @if ($targetStatus->value !== $colKey)
                                            <button
                                                type="button"
                                                data-no-long-press
                                                wire:click="moveTask({{ $task->id }}, '{{ $targetStatus->value }}')"
                                                class="px-2 py-1 rounded-lg text-[10px] font-semibold bg-light-surface-subtle dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-[#7655D9] hover:bg-[#F5F2FF] dark:hover:bg-dark-lavender-card/40 transition-colors"
                                            >
                                                &rarr; {{ __('ourtask.tasks.statuses.' . $targetStatus->value) }}
                                            </button>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    {{-- Quick Add Modal --}}
    @if ($showQuickAddModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="quick-add-task-title">
            <div class="w-full max-w-lg rounded-2xl border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface p-6 shadow-xl space-y-4 overflow-visible">
                <div class="flex items-center justify-between">
                    <h2 id="quick-add-task-title" class="text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.tasks.add_task') }}
                    </h2>
                    <button type="button" wire:click="closeQuickAdd" class="p-1.5 rounded-lg text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>

                <form wire:submit="createTask" class="space-y-4">
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.tasks.title_label') }}
                        </label>
                        <input
                            type="text"
                            wire:model="newTitle"
                            required
                            maxlength="255"
                            autofocus
                            placeholder="{{ __('ourtask.tasks.quick_capture_placeholder') }}"
                            class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.tasks.description') }}
                        </label>
                        <textarea
                            rows="2"
                            wire:model="newDescription"
                            placeholder="{{ __('ourtask.tasks.description_placeholder') }}"
                            class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                        ></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.scheduled_date') }}</span>
                            <x-custom-date-picker model="newScheduledDate" placeholder="{{ __('ourtask.tasks.set_scheduled_date') }}" position="top" />
                        </div>

                        <div class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.due_date') }}</span>
                            <x-custom-date-picker model="newDueDate" placeholder="{{ __('ourtask.tasks.set_due_date') }}" position="top" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.priority') }}</span>
                            <x-custom-select model="newPriority" :options="$priorityOptions" minWidth="w-full" />
                        </div>

                        <div class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.project') }}</span>
                            <x-custom-select model="newProjectId" :options="$projectOptions" minWidth="w-full" />
                        </div>

                        <div class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.recurring_label') }}</span>
                            <x-custom-select model="newRecurrence" :options="$recurrenceOptions" minWidth="w-full" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeQuickAdd" class="px-4 py-2 rounded-xl text-xs font-semibold border border-light-border dark:border-dark-border text-light-on-surface-muted hover:text-light-on-surface transition">
                            {{ __('ourtask.actions.cancel') }}
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm hover:opacity-95 transition">
                            {{ __('ourtask.tasks.add_task') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Task Detail Drawer --}}
    @include('livewire.tasks.partials.task-detail-drawer')

    <script>
        window.kanbanAutoScroll = function ($wire) {
            return {
                draggedTaskId: null,
                draggedFromStatus: null,
                dragOverStatus: null,
                isDragging: false,
                isTouchDragging: false,
                suppressClick: false,
                suppressClickTimer: null,
                ghostTask: null,
                ghostX: 0,
                ghostY: 0,
                lastClientX: 0,
                lastClientY: 0,
                touchStartX: 0,
                touchStartY: 0,
                longPressTimer: null,
                scrollVelocity: 0,
                rafId: null,
                edgeSize: 72,
                maxSpeed: 12,

                init() {
                    this._onTouchMove = (e) => this.handleTouchMove(e);
                    this._onTouchEnd = (e) => this.finishTouchDrag(e);

                    window.addEventListener('touchmove', this._onTouchMove, { passive: false });
                    window.addEventListener('touchend', this._onTouchEnd);
                    window.addEventListener('touchcancel', this._onTouchEnd);
                },

                destroy() {
                    this.clearLongPress();
                    this.stopScrollRaf();
                    window.removeEventListener('touchmove', this._onTouchMove);
                    window.removeEventListener('touchend', this._onTouchEnd);
                    window.removeEventListener('touchcancel', this._onTouchEnd);
                },

                startDrag(taskId, fromStatus, event) {
                    if (this.isTouchDragging) {
                        event?.preventDefault();
                        return;
                    }
                    this.draggedTaskId = taskId;
                    this.draggedFromStatus = fromStatus;
                    this.isDragging = true;
                    if (event?.dataTransfer) {
                        event.dataTransfer.effectAllowed = 'move';
                        event.dataTransfer.setData('text/plain', String(taskId));
                    }
                },

                extractCardData(target) {
                    const card = target?.closest?.('[data-kanban-card]');
                    if (!card) {
                        return null;
                    }
                    return {
                        card,
                        taskId: Number(card.dataset.taskId),
                        fromStatus: card.dataset.taskStatus || null,
                        title: card.dataset.taskTitle || '',
                        priorityLabel: card.dataset.taskPriorityLabel || '',
                        priorityClass: card.dataset.taskPriorityClass || '',
                        dueDateLabel: card.dataset.taskDateLabel || '',
                    };
                },

                startTouchFromHandle(event) {
                    if (this.isTouchDragging) {
                        return;
                    }
                    const data = this.extractCardData(event.target);
                    if (!data) {
                        return;
                    }
                    event.preventDefault();
                    event.stopPropagation();

                    const point = event.touches?.[0] ?? event;
                    this.activateTouchDrag(data, point.clientX, point.clientY);
                },

                scheduleLongPress(event) {
                    if (this.isTouchDragging || (event.touches && event.touches.length > 1)) {
                        return;
                    }
                    if (event.target?.closest('[data-no-long-press], [data-drag-handle], input, select, textarea')) {
                        return;
                    }

                    const data = this.extractCardData(event.target);
                    const touch = event.touches?.[0];
                    if (!data || !touch) {
                        return;
                    }

                    this.clearLongPress();
                    this.touchStartX = touch.clientX;
                    this.touchStartY = touch.clientY;

                    this.longPressTimer = setTimeout(() => {
                        this.longPressTimer = null;
                        this.suppressClick = true;
                        this.activateTouchDrag(data, this.touchStartX, this.touchStartY, 20);
                    }, 180);
                },

                clearLongPress() {
                    if (this.longPressTimer) {
                        clearTimeout(this.longPressTimer);
                        this.longPressTimer = null;
                    }
                },

                activateTouchDrag(data, clientX, clientY, vibrateMs = 15) {
                    this.clearLongPress();
                    if (this.suppressClickTimer) {
                        clearTimeout(this.suppressClickTimer);
                        this.suppressClickTimer = null;
                    }
                    this.draggedTaskId = data.taskId;
                    this.draggedFromStatus = data.fromStatus;
                    this.dragOverStatus = data.fromStatus;
                    this.isDragging = true;
                    this.isTouchDragging = true;
                    this.ghostTask = {
                        title: data.title,
                        priorityLabel: data.priorityLabel,
                        priorityClass: data.priorityClass,
                        dueDateLabel: data.dueDateLabel,
                    };

                    if (navigator.vibrate) {
                        navigator.vibrate(vibrateMs);
                    }

                    this.updateTouchPosition(clientX, clientY);
                },

                handleTouchMove(event) {
                    const touch = event.touches?.[0] ?? event.changedTouches?.[0];
                    if (!touch) {
                        return;
                    }

                    if (!this.isTouchDragging) {
                        if (this.longPressTimer) {
                            const dist = Math.hypot(touch.clientX - this.touchStartX, touch.clientY - this.touchStartY);
                            if (dist > 8) {
                                this.clearLongPress();
                            }
                        }
                        return;
                    }

                    event.preventDefault();
                    this.updateTouchPosition(touch.clientX, touch.clientY);
                },

                updateTouchPosition(clientX, clientY) {
                    if (!Number.isFinite(clientX) || !Number.isFinite(clientY)) {
                        return;
                    }

                    this.lastClientX = clientX;
                    this.lastClientY = clientY;
                    this.ghostX = clientX;
                    this.ghostY = clientY;

                    this.handlePointerMove(clientX, clientY);
                    this.updateDragOverColumn(clientX, clientY);
                },

                updateDragOverColumn(clientX, clientY) {
                    if (!Number.isFinite(clientX) || !Number.isFinite(clientY)) {
                        return;
                    }
                    const el = document.elementFromPoint(clientX, clientY);
                    const colEl = el ? el.closest('[data-kanban-column]') : null;
                    this.dragOverStatus = colEl ? colEl.getAttribute('data-kanban-column') : null;
                },

                dropOnColumn(targetStatus, event) {
                    const taskId = this.draggedTaskId || Number(event?.dataTransfer?.getData('text/plain'));
                    const fromStatus = this.draggedFromStatus;
                    this.stopDrag();

                    if (this.suppressClick) {
                        this.suppressClickTimer = setTimeout(() => {
                            this.suppressClick = false;
                            this.suppressClickTimer = null;
                        }, 350);
                    }

                    if (taskId && targetStatus && targetStatus !== fromStatus) {
                        this.performOptimisticMove(taskId, targetStatus);
                    }
                },

                finishTouchDrag(event) {
                    this.clearLongPress();
                    if (!this.isTouchDragging) {
                        return;
                    }

                    const touch = event?.changedTouches?.[0];
                    if (touch && Number.isFinite(touch.clientX) && Number.isFinite(touch.clientY)) {
                        this.lastClientX = touch.clientX;
                        this.lastClientY = touch.clientY;
                    }
                    this.updateDragOverColumn(this.lastClientX, this.lastClientY);

                    const taskId = this.draggedTaskId;
                    const fromStatus = this.draggedFromStatus;
                    const targetStatus = this.dragOverStatus;

                    this.stopDrag();

                    if (this.suppressClick) {
                        this.suppressClickTimer = setTimeout(() => {
                            this.suppressClick = false;
                            this.suppressClickTimer = null;
                        }, 350);
                    }

                    if (taskId && targetStatus && targetStatus !== fromStatus) {
                        this.performOptimisticMove(taskId, targetStatus);
                    }
                },

                performOptimisticMove(taskId, targetStatus) {
                    const board = this.$refs.kanbanBoard;
                    const sourceCard = board?.querySelector(`[data-kanban-card][data-task-id="${taskId}"]`);
                    const targetList = board?.querySelector(`[data-kanban-list="${targetStatus}"]`);
                    let clone = null;

                    if (sourceCard && targetList) {
                        clone = sourceCard.cloneNode(true);
                        clone.removeAttribute('wire:key');
                        clone.setAttribute('data-optimistic-clone', 'true');
                        clone.classList.remove('opacity-40', 'scale-95');
                        clone.classList.add('opacity-70');
                        targetList.appendChild(clone);
                        sourceCard.style.display = 'none';
                    }

                    Promise.resolve($wire.moveTask(taskId, targetStatus)).finally(() => {
                        if (clone && clone.isConnected) {
                            clone.remove();
                        }
                        if (sourceCard && sourceCard.isConnected) {
                            sourceCard.style.display = '';
                        }
                    });
                },

                handlePointerMove(clientX, clientY = null) {
                    if ((!this.isDragging && !this.isTouchDragging) || !Number.isFinite(clientX)) {
                        return;
                    }
                    this.lastClientX = clientX;
                    if (Number.isFinite(clientY)) {
                        this.lastClientY = clientY;
                    }

                    const board = this.$refs.kanbanBoard;
                    if (!board || board.scrollWidth <= board.clientWidth) {
                        this.scrollVelocity = 0;
                        this.stopScrollRaf();
                        return;
                    }

                    let velocity = 0;
                    if (this.isTouchDragging) {
                        const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
                        if (this.lastClientX >= viewportWidth - this.edgeSize) {
                            velocity = 12;
                        } else if (this.lastClientX <= this.edgeSize) {
                            velocity = -12;
                        }
                    } else {
                        const rect = board.getBoundingClientRect();
                        const distLeft = clientX - rect.left;
                        const distRight = rect.right - clientX;

                        if (distLeft < this.edgeSize) {
                            const ratio = (this.edgeSize - Math.max(0, distLeft)) / this.edgeSize;
                            velocity = -Math.ceil(ratio * this.maxSpeed);
                        } else if (distRight < this.edgeSize) {
                            const ratio = (this.edgeSize - Math.max(0, distRight)) / this.edgeSize;
                            velocity = Math.ceil(ratio * this.maxSpeed);
                        }
                    }

                    this.scrollVelocity = velocity;
                    if (velocity !== 0 && !this.rafId) {
                        this.rafId = requestAnimationFrame(() => this.tickScroll());
                    } else if (velocity === 0) {
                        this.stopScrollRaf();
                    }
                },

                tickScroll() {
                    if (!this.isDragging && !this.isTouchDragging) {
                        this.rafId = null;
                        return;
                    }

                    const board = this.$refs.kanbanBoard;
                    if (!board || board.scrollWidth <= board.clientWidth) {
                        this.rafId = null;
                        return;
                    }

                    let delta = this.scrollVelocity;
                    if (this.isTouchDragging) {
                        const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
                        if (this.lastClientX >= viewportWidth - this.edgeSize) {
                            delta = 12;
                        } else if (this.lastClientX <= this.edgeSize) {
                            delta = -12;
                        } else {
                            delta = 0;
                        }
                    }

                    if (delta === 0) {
                        this.rafId = null;
                        return;
                    }

                    const prevScrollLeft = board.scrollLeft;
                    board.scrollLeft += delta;

                    if (this.isTouchDragging && board.scrollLeft !== prevScrollLeft) {
                        this.updateDragOverColumn(this.lastClientX, this.lastClientY);
                    }

                    this.rafId = requestAnimationFrame(() => this.tickScroll());
                },

                stopScrollRaf() {
                    if (this.rafId) {
                        cancelAnimationFrame(this.rafId);
                        this.rafId = null;
                    }
                },

                stopDrag() {
                    this.clearLongPress();
                    this.isDragging = false;
                    this.isTouchDragging = false;
                    this.draggedTaskId = null;
                    this.draggedFromStatus = null;
                    this.dragOverStatus = null;
                    this.ghostTask = null;
                    this.scrollVelocity = 0;
                    this.stopScrollRaf();
                }
            };
        };
    </script>
</div>
