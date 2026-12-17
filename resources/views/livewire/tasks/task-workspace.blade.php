@php
    $tabBase = 'inline-flex items-center gap-gutter-sm px-gutter-md py-gutter-sm rounded-lg font-label text-label-md transition-colors duration-state-change ease-state-change';
    $tabActive = 'btn-primary-gradient';
    $tabIdle = 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface';
@endphp

<div x-data="{ showFilters: {{ $view === 'all' ? 'true' : 'false' }}, expandedQuickAdd: false }" class="flex flex-col gap-gutter-2xl">
@if ($view === 'inbox')
    @include('livewire.tasks.partials.inbox-split-view')
@else
    <!-- Page Header & Horizontal Filter Tabs -->
    <section class="flex flex-col gap-gutter-lg">
        <div class="flex flex-wrap items-end justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-xs">
                <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.nav.tasks') }}
                </h1>
                <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.tasks.subtitle') }}
                    @if($view === 'today')
                        <span class="tabular-nums">• {{ $localToday }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-gutter-md">
            <!-- Horizontal Filter Pills -->
            <div role="tablist" aria-label="Task views" class="flex flex-wrap items-center gap-gutter-sm">
                <button type="button"
                        wire:click="setTab('inbox')"
                        role="tab"
                        aria-selected="{{ $tab === 'inbox' ? 'true' : 'false' }}"
                        class="{{ $tabBase }} {{ $tab === 'inbox' ? $tabActive : $tabIdle }}">
                    <x-icon name="inbox" class="w-4 h-4" />
                    <span>{{ __('ourtask.nav.inbox') }}</span>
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

            <!-- Right View Switcher & Filter -->
            <div class="flex items-center gap-gutter-sm">
                <button type="button"
                        wire:click="setViewMode('list')"
                        aria-label="List view"
                        class="w-9 h-9 rounded-lg flex items-center justify-center border border-light-border dark:border-dark-border transition-colors {{ $viewMode === 'list' ? 'bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface' }}">
                    <x-icon name="format_list_bulleted" class="w-4 h-4" />
                </button>
                <button type="button"
                        wire:click="setViewMode('board')"
                        aria-label="Kanban board view"
                        class="w-9 h-9 rounded-lg flex items-center justify-center border border-light-border dark:border-dark-border transition-colors {{ $viewMode === 'board' ? 'bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface' }}">
                    <x-icon name="view_kanban" class="w-4 h-4" />
                </button>
                <button type="button"
                        @click="showFilters = !showFilters"
                        aria-label="Filter and sort"
                        :class="showFilters ? 'bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface'"
                        class="w-9 h-9 rounded-lg flex items-center justify-center border border-light-border dark:border-dark-border transition-colors">
                    <x-icon name="filter_alt" class="w-4 h-4" />
                </button>
            </div>
        </div>
    </section>

    <!-- Reactive Search & Filters -->
    <div x-show="showFilters" x-transition class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-gutter-lg" style="display: none;">
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-center">
            <input type="search"
                   wire:model.live.debounce.250ms="search"
                   placeholder="{{ __('ourtask.nav.search_placeholder') }}"
                   class="rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-label-md">
            <select wire:model.live="priorityFilter" class="rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-label-md">
                <option value="">{{ __('ourtask.tasks.all_priorities') }}</option>
                @foreach(\App\Enums\TaskPriority::cases() as $priority)
                    <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                @endforeach
            </select>
            <select wire:model.live="projectFilter" class="rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-label-md">
                <option value="">{{ __('ourtask.tasks.all_projects') }}</option>
                @foreach($activeProjects as $proj)
                    <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                @endforeach
            </select>
            <label class="inline-flex items-center gap-1.5 font-label text-label-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                <input type="checkbox" wire:model.live="showCompleted"
                       class="rounded-sm border-light-border dark:border-dark-border text-accent-emerald focus:ring-brand-purple">
                <span>{{ __('ourtask.tasks.show_completed') }}</span>
            </label>
        </div>
    </div>

    <!-- Quick Capture Form -->
    <div class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-gutter-lg shadow-sm">
        <form wire:submit="createTask" class="space-y-3">
            <div class="flex items-center gap-2">
                <input type="text"
                       wire:model="newTitle"
                       required
                       maxlength="255"
                       @focus="expandedQuickAdd = true"
                       placeholder="{{ __('ourtask.tasks.quick_capture_placeholder') }}"
                       class="flex-1 rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-muted dark:placeholder:text-dark-on-surface-muted focus:border-brand-purple focus:ring-brand-purple text-body-md">
                <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="createTask" class="shrink-0">
                    <x-icon name="add" class="w-4 h-4" />
                    <span>{{ __('ourtask.tasks.add_task') }}</span>
                </x-primary-button>
            </div>

            <div x-show="expandedQuickAdd" x-transition class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1" style="display: none;">
                <div>
                    <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.tasks.due_date') }}</label>
                    <input type="date" wire:model="newDueDate"
                           class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                </div>
                <div>
                    <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.tasks.priority') }}</label>
                    <select wire:model="newPriority" class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                        @foreach(\App\Enums\TaskPriority::cases() as $priority)
                            <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.tasks.project') }}</label>
                    <select wire:model="newProjectId" class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                        <option value="">{{ __('ourtask.tasks.inbox_option') }}</option>
                        @foreach($activeProjects as $proj)
                            <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>

    <!-- List View Section -->
    @if($viewMode === 'list')
        <section aria-label="Task List"
                 wire:loading.class="opacity-70"
                 wire:target="switchTab,setViewMode,search,priorityFilter,projectFilter,showCompleted"
                 class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-xl sm:p-gutter-2xl flex flex-col gap-gutter-xl transition-opacity duration-state-change">
            <header class="flex flex-wrap items-end justify-between gap-gutter-lg">
                <div class="flex flex-col gap-gutter-xs">
                    <h2 class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.nav.' . ($view === 'all' ? 'all_tasks' : $view)) }}
                    </h2>
                    <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                        {{ __('ourtask.dashboard.tasks_count', ['count' => $totalCount]) }}
                        @if($highPriorityCount > 0)
                            • {{ __('ourtask.dashboard.high_priority_count', ['count' => $highPriorityCount]) }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-col items-end gap-gutter-xs min-w-[200px]">
                    <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ __('ourtask.tasks.progress_summary', ['completed' => $completedCount, 'total' => $totalCount, 'percent' => $progressPct]) }}
                    </span>
                    <div class="w-48 h-2 rounded-full bg-light-track dark:bg-dark-track overflow-hidden">
                        <div class="h-full rounded-full progress-gradient transition-all duration-surface-enter" style="width: {{ $progressPct }}%;"></div>
                    </div>
                </div>
            </header>

            @if($view === 'today')
                @if($overdue->isNotEmpty())
                    <div class="flex flex-col gap-gutter-md">
                        <h3 class="font-headline text-headline-sm text-danger-text flex items-center gap-1.5">
                            <x-icon name="warning" class="w-4 h-4" />
                            <span>{{ __('ourtask.tasks.overdue') }} ({{ $overdue->count() }})</span>
                        </h3>
                        <div class="flex flex-col gap-gutter-md">
                            @foreach($overdue as $task)
                                @include('livewire.tasks.partials.task-row', ['task' => $task, 'activeProjects' => $activeProjects])
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($tasks->isEmpty() && $overdue->isEmpty())
                    <x-empty-state icon="task_alt" :message="__('ourtask.tasks.empty')" />
                @else
                    <div class="flex flex-col gap-gutter-md">
                        @foreach($tasks as $task)
                            @include('livewire.tasks.partials.task-row', ['task' => $task, 'activeProjects' => $activeProjects])
                        @endforeach
                    </div>
                @endif
            @elseif($view === 'upcoming')
                @if($groupedTasks->isEmpty())
                    <x-empty-state icon="calendar_today" :message="__('ourtask.tasks.empty')" />
                @else
                    <div class="flex flex-col gap-gutter-xl">
                        @foreach($groupedTasks as $date => $dateTasks)
                            <div class="flex flex-col gap-gutter-md">
                                <h3 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $date }}</h3>
                                <div class="flex flex-col gap-gutter-md">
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
                    <div class="flex flex-col gap-gutter-md">
                        @foreach($tasks as $task)
                            @include('livewire.tasks.partials.task-row', ['task' => $task, 'activeProjects' => $activeProjects])
                        @endforeach
                    </div>
                @endif
            @endif
        </section>
    @else
        <!-- Kanban Board View (3 Columns) -->
        @php
            $allForBoard = $view === 'today' ? $overdue->concat($tasks) : $tasks;
            $todoTasks = $allForBoard->filter(fn ($t) => $t->status === \App\Enums\TaskStatus::Todo);
            $inProgressTasks = $allForBoard->filter(fn ($t) => $t->status === \App\Enums\TaskStatus::InProgress);
            $doneTasks = $allForBoard->filter(fn ($t) => $t->status === \App\Enums\TaskStatus::Completed);
        @endphp

        <section x-data="{ draggingTaskId: null, dragOverColumn: null }"
                 aria-label="Kanban Board View"
                 class="grid grid-cols-1 lg:grid-cols-3 gap-gutter-xl items-start">
            <!-- Column 1: To Do -->
            <div @dragover.prevent="dragOverColumn = 'todo'"
                 @dragleave.self="if (dragOverColumn === 'todo') dragOverColumn = null"
                 @drop.prevent="const id = draggingTaskId || Number($event.dataTransfer.getData('text/plain')); dragOverColumn = null; draggingTaskId = null; if (id) $wire.moveTask(id, 'todo')"
                 :class="dragOverColumn === 'todo' ? 'ring-2 ring-[#7655D9] bg-[#F5F2FF]/60 dark:bg-dark-lavender-card/40' : ''"
                 class="bg-light-surface-subtle dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-lg flex flex-col gap-gutter-md min-h-[200px] transition-all duration-150">
                <div class="flex items-center justify-between px-gutter-xs">
                    <div class="flex items-center gap-gutter-sm">
                        <span class="w-2.5 h-2.5 rounded-full bg-light-on-surface-muted dark:bg-dark-on-surface-muted"></span>
                        <h3 class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.tasks.statuses.todo') }}</h3>
                        <span class="px-gutter-sm py-gutter-xs rounded-full bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">{{ $todoTasks->count() }}</span>
                    </div>
                </div>
                <div class="flex flex-col gap-gutter-md">
                    @foreach($todoTasks as $task)
                        <div wire:key="board-todo-{{ $task->id }}"
                             draggable="true"
                             @dragstart="draggingTaskId = {{ $task->id }}; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', '{{ $task->id }}')"
                             @dragend="draggingTaskId = null; dragOverColumn = null"
                             :class="{ 'opacity-50 scale-95': draggingTaskId === {{ $task->id }} }"
                             class="bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border rounded-xl p-gutter-lg flex flex-col gap-gutter-md cursor-grab active:cursor-grabbing transition-all duration-150">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('tasks.show', $task) }}" class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple">{{ $task->title }}</a>
                                <button type="button" wire:click="toggleComplete({{ $task->id }})" class="w-5 h-5 rounded-sm border border-light-border dark:border-dark-border hover:border-brand-purple shrink-0"></button>
                            </div>
                            <div class="flex flex-wrap items-center gap-gutter-md">
                                @if($task->priority->value !== 'none')
                                    <span class="px-gutter-sm py-gutter-xs rounded-full font-label text-label-sm {{ $task->priority->value === 'high' ? 'bg-danger-bg text-danger-text' : ($task->priority->value === 'medium' ? 'bg-warning-bg text-warning-text' : 'bg-info-bg text-info-text') }}">
                                        {{ __('ourtask.tasks.priorities.' . $task->priority->value) }}
                                    </span>
                                @endif
                                @if($task->due_date)
                                    <span class="inline-flex items-center gap-gutter-xs text-light-on-surface-muted dark:text-dark-on-surface-muted font-body text-body-sm tabular-nums">
                                        <x-icon name="calendar_today" class="w-3.5 h-3.5" />
                                        <span>{{ $task->due_date->format('Y-m-d') }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Column 2: In Progress -->
            <div @dragover.prevent="dragOverColumn = 'in_progress'"
                 @dragleave.self="if (dragOverColumn === 'in_progress') dragOverColumn = null"
                 @drop.prevent="const id = draggingTaskId || Number($event.dataTransfer.getData('text/plain')); dragOverColumn = null; draggingTaskId = null; if (id) $wire.moveTask(id, 'in_progress')"
                 :class="dragOverColumn === 'in_progress' ? 'ring-2 ring-[#7655D9] bg-[#F5F2FF]/60 dark:bg-dark-lavender-card/40' : ''"
                 class="bg-light-surface-subtle dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-lg flex flex-col gap-gutter-md min-h-[200px] transition-all duration-150">
                <div class="flex items-center justify-between px-gutter-xs">
                    <div class="flex items-center gap-gutter-sm">
                        <span class="w-5 h-5 rounded-full bg-info-bg text-info-text flex items-center justify-center">
                            <x-icon name="play_arrow" class="w-3 h-3" />
                        </span>
                        <h3 class="font-label text-label-lg text-info-text">{{ __('ourtask.tasks.statuses.in_progress') }}</h3>
                        <span class="px-gutter-sm py-gutter-xs rounded-full bg-info-bg text-info-text font-label text-label-sm tabular-nums">{{ $inProgressTasks->count() }}</span>
                    </div>
                </div>
                <div class="flex flex-col gap-gutter-md">
                    @foreach($inProgressTasks as $task)
                        <div wire:key="board-progress-{{ $task->id }}"
                             draggable="true"
                             @dragstart="draggingTaskId = {{ $task->id }}; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', '{{ $task->id }}')"
                             @dragend="draggingTaskId = null; dragOverColumn = null"
                             :class="{ 'opacity-50 scale-95': draggingTaskId === {{ $task->id }} }"
                             class="bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border rounded-xl p-gutter-lg flex flex-col gap-gutter-md cursor-grab active:cursor-grabbing transition-all duration-150">
                            <div class="flex items-start justify-between gap-2">
                                <a href="{{ route('tasks.show', $task) }}" class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple">{{ $task->title }}</a>
                                <button type="button" wire:click="toggleComplete({{ $task->id }})" class="w-5 h-5 rounded-sm border border-light-border dark:border-dark-border hover:border-brand-purple shrink-0"></button>
                            </div>
                            <div class="flex flex-wrap items-center gap-gutter-md">
                                @if($task->priority->value !== 'none')
                                    <span class="px-gutter-sm py-gutter-xs rounded-full font-label text-label-sm {{ $task->priority->value === 'high' ? 'bg-danger-bg text-danger-text' : ($task->priority->value === 'medium' ? 'bg-warning-bg text-warning-text' : 'bg-info-bg text-info-text') }}">
                                        {{ __('ourtask.tasks.priorities.' . $task->priority->value) }}
                                    </span>
                                @endif
                                @if($task->due_date)
                                    <span class="inline-flex items-center gap-gutter-xs text-light-on-surface-muted dark:text-dark-on-surface-muted font-body text-body-sm tabular-nums">
                                        <x-icon name="calendar_today" class="w-3.5 h-3.5" />
                                        <span>{{ $task->due_date->format('Y-m-d') }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Column 3: Completed -->
            <div @dragover.prevent="dragOverColumn = 'completed'"
                 @dragleave.self="if (dragOverColumn === 'completed') dragOverColumn = null"
                 @drop.prevent="const id = draggingTaskId || Number($event.dataTransfer.getData('text/plain')); dragOverColumn = null; draggingTaskId = null; if (id) $wire.moveTask(id, 'completed')"
                 :class="dragOverColumn === 'completed' ? 'ring-2 ring-[#7655D9] bg-[#F5F2FF]/60 dark:bg-dark-lavender-card/40' : ''"
                 class="bg-light-mint-card dark:bg-dark-mint-card border border-light-border dark:border-dark-border rounded-2xl p-gutter-lg flex flex-col gap-gutter-md min-h-[200px] transition-all duration-150">
                <div class="flex items-center justify-between px-gutter-xs">
                    <div class="flex items-center gap-gutter-sm">
                        <span class="w-5 h-5 rounded-full bg-accent-emerald text-light-on-primary flex items-center justify-center">
                            <x-icon name="check" class="w-3 h-3" />
                        </span>
                        <h3 class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.tasks.statuses.completed') }}</h3>
                        <span class="px-gutter-sm py-gutter-xs rounded-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border font-label text-label-sm text-accent-emerald tabular-nums">{{ $doneTasks->count() }}</span>
                    </div>
                </div>
                <div class="flex flex-col gap-gutter-sm">
                    @foreach($doneTasks as $task)
                        <div wire:key="board-done-{{ $task->id }}"
                             draggable="true"
                             @dragstart="draggingTaskId = {{ $task->id }}; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', '{{ $task->id }}')"
                             @dragend="draggingTaskId = null; dragOverColumn = null"
                             :class="{ 'opacity-50 scale-95': draggingTaskId === {{ $task->id }} }"
                             class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-md flex items-center justify-between gap-gutter-md cursor-grab active:cursor-grabbing transition-all duration-150">
                            <div class="flex items-center gap-gutter-md min-w-0">
                                <button type="button" wire:click="toggleComplete({{ $task->id }})" class="w-5 h-5 rounded-full bg-accent-emerald text-light-on-primary flex items-center justify-center shrink-0">
                                    <x-icon name="check" class="w-3 h-3" />
                                </button>
                                <a href="{{ route('tasks.show', $task) }}" class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface truncate">{{ $task->title }}</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endif
</div>
