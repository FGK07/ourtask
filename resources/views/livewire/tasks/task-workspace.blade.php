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
            <div role="tablist" aria-label="Task views" class="flex overflow-x-auto gap-1.5 pb-1 sm:pb-0 no-scrollbar">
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
            x-data="{
                draggingTaskId: null,
                dragOverColumn: null,
                isDragging: false,
                scrollVelocity: 0,
                rafId: null,
                edgeSize: 72,
                maxSpeed: 14,
                startDrag(taskId, event) {
                    this.draggingTaskId = taskId;
                    this.isDragging = true;
                    if (event?.dataTransfer) {
                        event.dataTransfer.effectAllowed = 'move';
                        event.dataTransfer.setData('text/plain', String(taskId));
                    }
                },
                handlePointerMove(clientX) {
                    if (!this.isDragging || !Number.isFinite(clientX) || clientX <= 0) {
                        return;
                    }
                    const board = this.$refs.kanbanBoard;
                    if (!board) {
                        return;
                    }
                    const rect = board.getBoundingClientRect();
                    const distLeft = clientX - rect.left;
                    const distRight = rect.right - clientX;
                    let velocity = 0;

                    if (distLeft < this.edgeSize) {
                        const ratio = (this.edgeSize - Math.max(0, distLeft)) / this.edgeSize;
                        velocity = -Math.ceil(ratio * this.maxSpeed);
                    } else if (distRight < this.edgeSize) {
                        const ratio = (this.edgeSize - Math.max(0, distRight)) / this.edgeSize;
                        velocity = Math.ceil(ratio * this.maxSpeed);
                    }

                    this.scrollVelocity = velocity;
                    if (velocity !== 0 && !this.rafId) {
                        this.rafId = requestAnimationFrame(() => this.tickScroll());
                    } else if (velocity === 0 && this.rafId) {
                        cancelAnimationFrame(this.rafId);
                        this.rafId = null;
                    }
                },
                tickScroll() {
                    if (!this.isDragging || this.scrollVelocity === 0) {
                        this.rafId = null;
                        return;
                    }
                    this.$refs.kanbanBoard.scrollLeft += this.scrollVelocity;
                    this.rafId = requestAnimationFrame(() => this.tickScroll());
                },
                stopDrag() {
                    this.isDragging = false;
                    this.draggingTaskId = null;
                    this.dragOverColumn = null;
                    this.scrollVelocity = 0;
                    if (this.rafId) {
                        cancelAnimationFrame(this.rafId);
                        this.rafId = null;
                    }
                }
            }"
            @dragover.prevent="handlePointerMove($event.clientX)"
            @dragenter.prevent="handlePointerMove($event.clientX)"
            @touchmove.passive="if (isDragging && $event.touches[0]) handlePointerMove($event.touches[0].clientX)"
            @pointermove="if (isDragging && $event.pointerType !== 'mouse') handlePointerMove($event.clientX)"
            @dragend.window="stopDrag()"
            @drop.window="stopDrag()"
            @touchend.window="stopDrag()"
            @touchcancel.window="stopDrag()"
            @pointerup.window="stopDrag()"
            :class="isDragging ? '' : 'snap-x snap-mandatory'"
            aria-label="Kanban Board View"
            class="flex overflow-x-auto gap-3 pb-4 lg:grid lg:grid-cols-3 lg:gap-4 lg:overflow-visible lg:pb-0 items-start"
        >
            @foreach ($boardColumns as $colKey => $col)
                <div @dragover.prevent="dragOverColumn = '{{ $colKey }}'; handlePointerMove($event.clientX)"
                     @dragleave.self="if (dragOverColumn === '{{ $colKey }}') dragOverColumn = null"
                     @drop.prevent="const id = draggingTaskId || Number($event.dataTransfer.getData('text/plain')); stopDrag(); if (id) $wire.moveTask(id, '{{ $colKey }}')"
                     :class="dragOverColumn === '{{ $colKey }}' ? 'ring-2 ring-[#7655D9] bg-[#F5F2FF]/70 dark:bg-dark-lavender-card/50 shadow-md' : ''"
                     class="min-w-[85vw] sm:min-w-[300px] lg:min-w-0 snap-center {{ $col['containerClass'] }} rounded-2xl p-4 flex flex-col gap-3 min-h-[240px] transition-all duration-150">
                    <div class="flex items-center justify-between px-1">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full {{ $col['dotClass'] }}"></span>
                            <h3 class="text-sm font-bold {{ $col['titleClass'] }}">{{ $col['label'] }}</h3>
                            <span class="px-2 py-0.5 rounded-full bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border text-xs font-semibold tabular-nums text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ $col['tasks']->count() }}</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        @foreach ($col['tasks'] as $task)
                            <div wire:key="board-{{ $colKey }}-{{ $task->id }}"
                                 draggable="true"
                                 @dragstart="startDrag({{ $task->id }}, $event)"
                                 @dragend="stopDrag()"
                                 :class="{ 'opacity-50 scale-95': draggingTaskId === {{ $task->id }} }"
                                 class="bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border rounded-xl p-3.5 flex flex-col gap-2.5 cursor-grab active:cursor-grabbing transition-all duration-150">
                                <div class="flex items-start justify-between gap-2">
                                    <button type="button" wire:click="openDetail({{ $task->id }})" class="text-left text-sm font-semibold text-light-on-surface dark:text-dark-on-surface hover:text-[#7655D9] break-words min-w-0">
                                        {{ $task->title }}
                                    </button>
                                    <button type="button" wire:click="toggleComplete({{ $task->id }})" class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 {{ $task->isCompleted() ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border hover:border-[#7655D9]' }}">
                                        @if ($task->isCompleted())
                                            <x-icon name="check" class="w-3 h-3" />
                                        @endif
                                    </button>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($task->priority->value !== 'none')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $task->priority->value === 'urgent' || $task->priority->value === 'high' ? 'bg-[#FFF0F1] text-[#E05260]' : ($task->priority->value === 'medium' ? 'bg-[#FFF8EB] text-[#D99016]' : 'bg-[#F4F2FC] text-[#7655D9]') }}">
                                            {{ __('ourtask.tasks.priorities.' . $task->priority->value) }}
                                        </span>
                                    @endif
                                    @if ($task->due_date)
                                        <span class="text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                            {{ $task->due_date->format('d M') }}
                                        </span>
                                    @endif
                                </div>

                                {{-- Mobile-friendly Quick Status Switcher --}}
                                <div class="flex items-center gap-1 pt-1 border-t border-light-border/60 dark:border-dark-border/60 lg:hidden">
                                    @foreach (\App\Enums\TaskStatus::cases() as $targetStatus)
                                        @if ($targetStatus->value !== $colKey)
                                            <button
                                                type="button"
                                                wire:click="moveTask({{ $task->id }}, '{{ $targetStatus->value }}')"
                                                class="px-2 py-1 rounded-lg text-[10px] font-semibold bg-light-surface-subtle dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-[#7655D9]"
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
</div>
