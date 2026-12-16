@php
    $pillBase = 'inline-flex items-center gap-gutter-sm px-gutter-lg py-gutter-xs rounded-full font-label text-label-md transition-colors duration-state-change';
    $pillActive = 'btn-primary-gradient';
    $pillIdle = 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface hover:bg-light-lavender-card dark:hover:bg-dark-lavender-card';

    $circ = 289.03;
    $doneDash = round(($completedPct / 100) * $circ, 2);
    $progDash = round(($inProgressPct / 100) * $circ, 2);
    $todoDash = round(($todoPct / 100) * $circ, 2);
    $progOffset = -$doneDash;
    $todoOffset = -($doneDash + $progDash);
@endphp

<div class="flex flex-col gap-gutter-2xl">
    <!-- Breadcrumb & Project Header -->
    <section class="flex flex-col gap-gutter-lg">
        <nav aria-label="Breadcrumb" class="flex items-center gap-gutter-sm text-light-on-surface-muted dark:text-dark-on-surface-muted font-label text-label-md">
            <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-gutter-xs hover:text-brand-purple dark:hover:text-dark-primary transition-colors">
                <x-icon name="arrow_back" class="w-4 h-4" />
                <span>{{ __('ourtask.projects.title') }}</span>
            </a>
            <span>&gt;</span>
            <span class="text-light-on-surface dark:text-dark-on-surface truncate">{{ $project->name }}</span>
        </nav>

        <div class="flex flex-wrap items-center justify-between gap-gutter-lg">
            <div class="flex items-center gap-gutter-lg min-w-0">
                <span class="w-12 h-12 shrink-0 rounded-xl bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center">
                    <x-icon name="layers" class="w-6 h-6" />
                </span>
                <div class="flex flex-col gap-gutter-xs min-w-0">
                    <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface truncate">
                        {{ $project->name }}
                    </h1>
                    @if($project->description)
                        <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ $project->description }}
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-gutter-sm">
                <button type="button"
                        wire:click="toggleEditProject"
                        class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle font-label text-label-md">
                    {{ __('ourtask.projects.edit_title') }}
                </button>

                <button type="button"
                        wire:click="toggleArchive"
                        wire:loading.attr="disabled"
                        wire:target="toggleArchive"
                        class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded-lg font-label text-label-md border border-light-border dark:border-dark-border disabled:opacity-50 {{ $project->isArchived() ? 'bg-accent-emerald text-white border-transparent' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle' }}">
                    {{ $project->isArchived() ? __('ourtask.projects.unarchive') : __('ourtask.projects.archive') }}
                </button>

                <button type="button"
                        wire:click="deleteProject"
                        wire:confirm="{{ __('ourtask.projects.delete_confirm') }}"
                        class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded-lg font-label text-label-md text-danger-text hover:bg-danger-bg dark:hover:bg-danger-text/15">
                    {{ __('ourtask.projects.delete') }}
                </button>
            </div>
        </div>

        <!-- Inline Edit Project Form -->
        @if($editingProject)
            <div class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-gutter-lg">
                <form wire:submit="updateProject" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <input type="text" wire:model="editName" required maxlength="150"
                               class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-md">
                    </div>
                    <div>
                        <input type="color" wire:model="editColor"
                               class="h-10 w-full rounded border border-light-border dark:border-dark-border cursor-pointer bg-transparent">
                    </div>
                    <div class="flex justify-end gap-2">
                        <x-secondary-button wire:click="toggleEditProject">{{ __('ourtask.tasks.cancel') }}</x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="updateProject">{{ __('ourtask.projects.save') }}</x-primary-button>
                    </div>
                    <div class="sm:col-span-4">
                        <textarea wire:model="editDescription" rows="2" placeholder="{{ __('ourtask.projects.description') }}"
                                  class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm"></textarea>
                    </div>
                </form>
            </div>
        @endif

        <!-- Sub-navigation Tabs -->
        <div class="flex flex-wrap items-center gap-gutter-sm" role="tablist" aria-label="Project sections">
            <button type="button" wire:click="setTab('overview')" role="tab" aria-selected="{{ $activeTab === 'overview' ? 'true' : 'false' }}"
                    class="{{ $pillBase }} {{ $activeTab === 'overview' ? $pillActive : $pillIdle }}">
                <span>{{ __('ourtask.projects.overview') }}</span>
            </button>

            <button type="button" wire:click="setTab('tasks')" role="tab" aria-selected="{{ $activeTab === 'tasks' ? 'true' : 'false' }}"
                    class="{{ $pillBase }} {{ $activeTab === 'tasks' ? $pillActive : $pillIdle }}">
                <span>{{ __('ourtask.projects.tasks') }}</span>
                <span class="px-1.5 py-0.5 rounded-full font-label text-label-sm tabular-nums leading-none {{ $activeTab === 'tasks' ? 'bg-brand-purple-dark text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                    {{ $totalTasks }}
                </span>
            </button>

            <button type="button" wire:click="setTab('milestones')" role="tab" aria-selected="{{ $activeTab === 'milestones' ? 'true' : 'false' }}"
                    class="{{ $pillBase }} {{ $activeTab === 'milestones' ? $pillActive : $pillIdle }}">
                <span>{{ __('ourtask.projects.milestones') }}</span>
            </button>
        </div>
    </section>

    <!-- Top KPI Row -->
    <section aria-label="Project metrics" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-gutter-lg items-stretch">
        <!-- Project Progress -->
        <article class="lg:col-span-6 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-xl flex flex-col justify-between gap-gutter-md h-full">
            <div class="flex items-center justify-between gap-gutter-md">
                <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.projects.project_progress') }}</h2>
                <span class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $progressPct }}%</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-light-track dark:bg-dark-track overflow-hidden">
                <div class="h-full rounded-full progress-gradient transition-all duration-surface-enter" style="width: {{ $progressPct }}%;"></div>
            </div>
            <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                {{ __('ourtask.projects.tasks_completed_summary', ['completed' => $completedCount, 'total' => $totalTasks]) }}
            </p>
        </article>

        <!-- Next Due / Created -->
        <article class="lg:col-span-3 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-xl flex flex-col justify-between gap-gutter-md h-full">
            <div class="flex items-center gap-gutter-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                <x-icon name="calendar_today" class="w-4 h-4 text-brand-purple dark:text-dark-primary" />
                <span class="font-label text-label-md">{{ $nearestDueDate ? __('ourtask.tasks.due_date') : __('ourtask.projects.created_at') }}</span>
            </div>
            <p class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
                {{ $nearestDueDate ?? $project->created_at?->format('d M Y') }}
            </p>
        </article>

        <!-- Status -->
        <article class="lg:col-span-3 bg-light-mint-card dark:bg-dark-mint-card border border-light-border dark:border-dark-border rounded-2xl p-gutter-xl flex flex-col justify-between gap-gutter-md h-full">
            <div class="flex items-center gap-gutter-sm text-accent-emerald">
                <x-icon name="check_circle" class="w-4 h-4" />
                <span class="font-label text-label-md">{{ __('ourtask.projects.status_label') }}</span>
            </div>
            <span class="font-headline text-headline-sm text-accent-emerald">
                {{ $project->isArchived() ? __('ourtask.projects.archived') : __('ourtask.projects.active') }}
            </span>
        </article>
    </section>

    <!-- Tab Panels -->
    @if($activeTab === 'overview')
        <section aria-label="Overview breakdown" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-stretch">
            <!-- Left: Summary & Milestones -->
            <article class="lg:col-span-6 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-2xl flex flex-col gap-gutter-lg h-full">
                <header class="flex items-center justify-between gap-gutter-md">
                    <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.projects.milestones') }}</h2>
                    <button type="button" wire:click="setTab('tasks')" class="font-label text-label-md text-brand-purple dark:text-dark-primary hover:underline">
                        {{ __('ourtask.dashboard.see_all') }}
                    </button>
                </header>

                @if($tasks->isEmpty())
                    <x-empty-state icon="layers" :message="__('ourtask.projects.no_milestones')" />
                @else
                    <div class="flex flex-col gap-gutter-sm">
                        @foreach($tasks->take(4) as $milestone)
                            @php $mDone = $milestone->isCompleted(); @endphp
                            <div class="flex items-center justify-between gap-gutter-md px-gutter-md py-gutter-md rounded-xl border {{ $milestone->status === \App\Enums\TaskStatus::InProgress ? 'bg-light-lavender-card dark:bg-dark-lavender-card border-brand-purple/25' : 'border-light-border dark:border-dark-border' }}">
                                <div class="flex items-center gap-gutter-md min-w-0">
                                    <button type="button" wire:click="toggleTaskComplete({{ $milestone->id }})" class="shrink-0">
                                        @if($mDone)
                                            <x-icon name="check_circle" class="w-5 h-5 text-accent-emerald" />
                                        @elseif($milestone->status === \App\Enums\TaskStatus::InProgress)
                                            <x-icon name="track_changes" class="w-5 h-5 text-brand-purple dark:text-dark-primary" />
                                        @else
                                            <x-icon name="check_circle" class="w-5 h-5 text-light-border dark:text-dark-border" />
                                        @endif
                                    </button>
                                    <span class="font-label text-label-lg truncate {{ $mDone ? 'line-through text-light-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                        {{ $milestone->title }}
                                    </span>
                                </div>
                                @if($milestone->due_date)
                                    <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums shrink-0">
                                        {{ $milestone->due_date->format('d M') }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>

            <!-- Right: Task Progress by Status Donut Card -->
            <article class="lg:col-span-6 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-2xl flex flex-col justify-between gap-gutter-xl h-full">
                <header>
                    <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.projects.task_progress_by_status') }}</h2>
                </header>

                <div class="flex flex-wrap items-center justify-center sm:justify-between gap-gutter-2xl my-auto">
                    <!-- Donut Ring Chart -->
                    <div class="relative w-40 h-40 shrink-0 flex items-center justify-center">
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 120 120" aria-label="Task progress donut chart">
                            <circle cx="60" cy="60" r="46" fill="none" stroke="var(--neutral-100)" stroke-width="14"></circle>
                            @if($completedCount > 0)
                                <circle cx="60" cy="60" r="46" fill="none" stroke="#25B987" stroke-width="14" stroke-dasharray="{{ $doneDash }} {{ $circ }}" stroke-linecap="round"></circle>
                            @endif
                            @if($inProgressCount > 0)
                                <circle cx="60" cy="60" r="46" fill="none" stroke="#7655D9" stroke-width="14" stroke-dasharray="{{ $progDash }} {{ $circ }}" stroke-dashoffset="{{ $progOffset }}" stroke-linecap="round"></circle>
                            @endif
                            @if($todoCount > 0)
                                <circle cx="60" cy="60" r="46" fill="none" stroke="#D5D4E2" stroke-width="14" stroke-dasharray="{{ $todoDash }} {{ $circ }}" stroke-dashoffset="{{ $todoOffset }}" stroke-linecap="round"></circle>
                            @endif
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $totalTasks }}</span>
                            <span class="font-label text-label-md text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.projects.tasks') }}</span>
                        </div>
                    </div>

                    <!-- Legend -->
                    <div class="flex-1 min-w-[200px] flex flex-col gap-gutter-md">
                        <div class="flex items-center justify-between gap-gutter-md">
                            <span class="inline-flex items-center gap-gutter-sm">
                                <x-icon name="check_circle" class="w-4 h-4 text-accent-emerald" />
                                <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.tasks.statuses.completed') }}</span>
                            </span>
                            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $completedCount }} ({{ $completedPct }}%)</span>
                        </div>

                        <div class="flex items-center justify-between gap-gutter-md">
                            <span class="inline-flex items-center gap-gutter-sm">
                                <x-icon name="track_changes" class="w-4 h-4 text-brand-purple dark:text-dark-primary" />
                                <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.tasks.statuses.in_progress') }}</span>
                            </span>
                            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $inProgressCount }} ({{ $inProgressPct }}%)</span>
                        </div>

                        <div class="flex items-center justify-between gap-gutter-md">
                            <span class="inline-flex items-center gap-gutter-sm">
                                <x-icon name="default" class="w-4 h-4 text-light-on-surface-muted dark:text-dark-on-surface-muted" />
                                <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.tasks.statuses.todo') }}</span>
                            </span>
                            <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $todoCount }} ({{ $todoPct }}%)</span>
                        </div>
                    </div>
                </div>
            </article>
        </section>
    @endif

    <!-- Tasks Section (always visible in Tasks/Milestones tab, or below Overview) -->
    <section class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-xl flex flex-col gap-gutter-lg">
        <header class="flex flex-wrap items-center justify-between gap-gutter-md">
            <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">
                {{ __('ourtask.projects.tasks') }} ({{ $totalTasks }})
            </h2>
        </header>

        @if(! $project->isArchived())
            <form wire:submit="addTask" class="flex flex-wrap items-center gap-2">
                <input type="text"
                       wire:model="newTaskTitle"
                       required
                       maxlength="255"
                       placeholder="{{ __('ourtask.tasks.quick_capture_placeholder') }}"
                       class="flex-1 min-w-[200px] rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-md">
                <input type="date"
                       wire:model="newTaskDueDate"
                       class="rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="addTask">
                    <x-icon name="add" class="w-4 h-4" />
                    <span>{{ __('ourtask.tasks.add_task') }}</span>
                </x-primary-button>
            </form>
        @endif

        @if($tasks->isEmpty())
            <x-empty-state icon="task_alt" :message="__('ourtask.projects.no_tasks')" />
        @else
            <div class="flex flex-col gap-gutter-sm">
                @foreach($tasks as $task)
                    @php $isDone = $task->isCompleted(); @endphp
                    <div wire:key="proj-task-{{ $task->id }}"
                         wire:loading.class="opacity-60 pointer-events-none"
                         wire:target="toggleTaskComplete({{ $task->id }})"
                         class="flex items-center justify-between gap-gutter-md p-gutter-md rounded-xl border border-light-border dark:border-dark-border hover:bg-light-lavender-card/40 dark:hover:bg-dark-lavender-card/30 transition-all duration-state-change">
                        <div class="flex items-center gap-gutter-md min-w-0">
                            <button type="button"
                                    wire:click="toggleTaskComplete({{ $task->id }})"
                                    class="w-5 h-5 rounded-sm border flex items-center justify-center shrink-0 {{ $isDone ? 'bg-accent-emerald border-accent-emerald text-white' : 'border-light-border dark:border-dark-border hover:border-brand-purple' }}">
                                @if($isDone)
                                    <x-icon name="check" class="w-3.5 h-3.5" />
                                @endif
                            </button>
                            <a href="{{ route('tasks.show', $task) }}"
                               class="font-label text-label-lg truncate {{ $isDone ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple' }}">
                                {{ $task->title }}
                            </a>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if($task->due_date)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted font-body text-body-sm tabular-nums">
                                    <x-icon name="calendar_today" class="w-3.5 h-3.5" />
                                    <span>{{ $task->due_date->format('Y-m-d') }}</span>
                                </span>
                            @endif
                            <button type="button"
                                    wire:click="deleteTask({{ $task->id }})"
                                    class="px-2 py-1 rounded-md font-label text-label-sm text-danger-text hover:bg-danger-bg dark:hover:bg-danger-text/15">
                                {{ __('ourtask.tasks.delete') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
