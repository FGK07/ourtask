@php
    $statusBadgeMap = [
        'active' => 'bg-[#E6F8F2] dark:bg-[#16382E] text-[#1C986E] dark:text-[#4CD4A4]',
        'on_hold' => 'bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D99016]',
        'completed' => 'bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]',
        'archived' => 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted',
    ];

    $priorityBadgeMap = [
        'urgent' => 'bg-[#FFE5E8] dark:bg-[#4A1820] text-[#D12C3E] dark:text-[#FF8A96] ring-1 ring-[#D12C3E]/20',
        'high' => 'bg-[#FFF0F1] dark:bg-[#3D1B22] text-[#E05260]',
        'medium' => 'bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D99016]',
        'low' => 'bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]',
    ];

    $milestoneBadgeMap = [
        'not_started' => 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted',
        'in_progress' => 'bg-info-bg text-info-text',
        'completed' => 'bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]',
    ];

    $projectColor = $project->color ?: '#7655D9';
    $statusVal = $project->status->value;
    $priorityVal = $project->priority?->value ?? 'medium';
@endphp

<div class="flex flex-col gap-6">
    {{-- Breadcrumb & Header --}}
    <section class="flex flex-col gap-4">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-medium text-light-on-surface-muted dark:text-dark-on-surface-muted">
            <a href="{{ route('projects.index') }}" class="inline-flex items-center gap-1 hover:text-brand-purple dark:hover:text-dark-primary transition-colors">
                <x-icon name="arrow_back" class="w-4 h-4" />
                <span>{{ __('ourtask.projects.title') }}</span>
            </a>
            <span>/</span>
            <span class="text-light-on-surface dark:text-dark-on-surface truncate">{{ $project->name }}</span>
        </nav>

        <div class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 sm:p-6 space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="w-12 h-12 shrink-0 rounded-2xl flex items-center justify-center text-white shadow-sm"
                          style="background-color: {{ $projectColor }};">
                        <x-icon name="layers" class="w-6 h-6" />
                    </span>
                    <div class="min-w-0 space-y-2">
                        <h1 class="font-headline text-xl sm:text-2xl font-bold text-light-on-surface dark:text-dark-on-surface break-words">
                            {{ $project->name }}
                        </h1>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusBadgeMap[$statusVal] ?? $statusBadgeMap['active'] }}">
                                {{ __('ourtask.projects.statuses.'.$statusVal) }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $priorityBadgeMap[$priorityVal] ?? $priorityBadgeMap['medium'] }}">
                                {{ __('ourtask.projects.priorities.'.$priorityVal) }}
                            </span>
                            @if($project->start_date || $project->due_date)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                    <x-icon name="calendar_today" class="w-3.5 h-3.5" />
                                    <span>
                                        {{ $project->start_date?->translatedFormat('d M Y') ?? '...' }}
                                        –
                                        {{ $project->due_date?->translatedFormat('d M Y') ?? '...' }}
                                    </span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button"
                            wire:click="openEditModal"
                            class="px-4 py-2 rounded-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-xs font-semibold text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition">
                        {{ __('ourtask.projects.edit_title') }}
                    </button>

                    <button type="button"
                            wire:click="duplicateProject"
                            class="px-4 py-2 rounded-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-xs font-semibold text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition">
                        {{ __('ourtask.projects.duplicate') }}
                    </button>

                    @if($project->isCompleted())
                        <button type="button"
                                wire:click="reopenProject"
                                class="px-4 py-2 rounded-full bg-[#F4F2FC] dark:bg-[#2A2247] border border-transparent text-xs font-semibold text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition">
                            {{ __('ourtask.projects.reopen') }}
                        </button>
                    @elseif(! $project->isArchived())
                        <button type="button"
                                wire:click="requestCompleteProject"
                                class="px-4 py-2 rounded-full bg-[#E6F8F2] dark:bg-[#16382E] border border-transparent text-xs font-semibold text-[#1C986E] dark:text-[#4CD4A4] hover:opacity-90 transition">
                            {{ __('ourtask.projects.complete_project') }}
                        </button>
                    @endif

                    <button type="button"
                            wire:click="toggleArchive"
                            class="px-4 py-2 rounded-full border border-light-border dark:border-dark-border text-xs font-semibold transition {{ $project->isArchived() ? 'bg-[#25B987] text-white border-transparent' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle' }}">
                        {{ $project->isArchived() ? __('ourtask.projects.unarchive') : __('ourtask.projects.archive') }}
                    </button>

                    <button type="button"
                            wire:click="openDeleteModal"
                            class="px-4 py-2 rounded-full bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-950/30 dark:text-red-400 dark:border-red-900/50 dark:hover:bg-red-950/50 text-xs font-semibold transition">
                        {{ __('ourtask.projects.delete') }}
                    </button>
                </div>
            </div>

            {{-- Overall Progress Bar --}}
            <div class="pt-4 border-t border-light-border/70 dark:border-dark-border/70 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.projects.project_progress') }}
                        </span>
                        <span class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                            ({{ __('ourtask.projects.tasks_completed_summary', ['completed' => $metrics['completed_count'], 'total' => $metrics['total_tasks']]) }})
                        </span>
                    </div>
                    <span class="font-headline text-lg font-bold tabular-nums {{ $metrics['is_not_started'] ? 'text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-[#25B987]' }}">
                        {{ $metrics['progress_label'] }}
                    </span>
                </div>
                <div class="w-full h-3 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle overflow-hidden">
                    <div class="h-full rounded-full bg-[#25B987] transition-all duration-300"
                         style="width: {{ $metrics['progress_pct'] }}%;"></div>
                </div>
            </div>
        </div>

        {{-- Horizontal Scrollable Tabs --}}
        <div class="flex overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden gap-2 px-0.5 pb-1.5 whitespace-nowrap shrink-0" role="tablist" aria-label="Project sections">
            <button type="button"
                    wire:click="setTab('overview')"
                    role="tab"
                    aria-selected="{{ $activeTab === 'overview' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === 'overview' ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface hover:bg-light-lavender-card dark:hover:bg-dark-lavender-card' }}">
                <span>{{ __('ourtask.projects.tab_overview_tasks') }}</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $activeTab === 'overview' ? 'bg-white/20 text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted' }}">
                    {{ $metrics['total_tasks'] }}
                </span>
            </button>

            <button type="button"
                    wire:click="setTab('milestones')"
                    role="tab"
                    aria-selected="{{ $activeTab === 'milestones' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === 'milestones' ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface hover:bg-light-lavender-card dark:hover:bg-dark-lavender-card' }}">
                <span>{{ __('ourtask.projects.tab_milestones') }}</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $activeTab === 'milestones' ? 'bg-white/20 text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted' }}">
                    {{ $metrics['total_milestones'] }}
                </span>
            </button>

            <button type="button"
                    wire:click="setTab('timeline')"
                    role="tab"
                    aria-selected="{{ $activeTab === 'timeline' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === 'timeline' ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface hover:bg-light-lavender-card dark:hover:bg-dark-lavender-card' }}">
                <span>{{ __('ourtask.projects.tab_timeline_gantt') }}</span>
            </button>
        </div>
    </section>

    {{-- TAB 1: OVERVIEW & TASKS --}}
    @if($activeTab === 'overview')
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Left Column: Description, Objective, Notes, Attachments --}}
            <div class="lg:col-span-4 space-y-4">
                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.projects.description') }}
                        </h2>
                        <p class="mt-1.5 text-sm text-light-on-surface dark:text-dark-on-surface whitespace-pre-line break-words">
                            {{ $project->description ?: __('ourtask.projects.empty_description') }}
                        </p>
                    </div>

                    <div class="pt-3 border-t border-light-border/60 dark:border-dark-border/60">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.projects.objective') }}
                        </h2>
                        <p class="mt-1.5 text-sm text-light-on-surface dark:text-dark-on-surface whitespace-pre-line break-words">
                            {{ $project->objective ?: __('ourtask.projects.empty_objective') }}
                        </p>
                    </div>

                    <div class="pt-3 border-t border-light-border/60 dark:border-dark-border/60">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.projects.notes') }}
                        </h2>
                        <p class="mt-1.5 text-sm text-light-on-surface dark:text-dark-on-surface whitespace-pre-line break-words">
                            {{ $project->notes ?: __('ourtask.projects.empty_notes') }}
                        </p>
                    </div>
                </div>

                {{-- Attachments Coming Soon Placeholder --}}
                <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-dashed border-light-border dark:border-dark-border p-5 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.projects.attachments') }}
                        </h2>
                        <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">
                            {{ __('ourtask.projects.attachments_desc') }}
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] shrink-0">
                        {{ __('ourtask.projects.coming_soon') }}
                    </span>
                </div>
            </div>

            {{-- Right Column: Quick Add Task & Project Tasks --}}
            <div class="lg:col-span-8 space-y-4">
                {{-- Quick Add Task Bar --}}
                <form wire:submit="addTask"
                      class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 space-y-3 overflow-visible">
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <input type="text"
                               wire:model="newTaskTitle"
                               required
                               maxlength="255"
                               placeholder="{{ __('ourtask.projects.quick_add_task_placeholder') }}"
                               class="flex-1 rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">

                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="addTask"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl btn-primary-gradient text-xs font-semibold shrink-0">
                            <x-icon name="add" class="w-4 h-4" />
                            <span>{{ __('ourtask.projects.add_task') }}</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 overflow-visible">
                        <x-custom-select
                            model="newTaskPriority"
                            :options="$taskPriorityOptions"
                            :compact="true"
                            minWidth="w-full"
                        />
                        <x-custom-date-picker
                            model="newTaskDueDate"
                            :placeholder="__('ourtask.tasks.set_due_date')"
                        />
                    </div>
                </form>

                {{-- Tasks List --}}
                @if($tasks->isEmpty())
                    <x-empty-state icon="check_circle" :message="__('ourtask.projects.no_tasks')" />
                @else
                    <div class="space-y-2.5">
                        @foreach($tasks as $task)
                            @php
                                $isDone = $task->isCompleted();
                                $subProgress = $task->subtaskProgress();
                                $taskPriority = $task->priority->value;
                                $taskPriorityClasses = [
                                    'urgent' => 'bg-[#FFE5E8] dark:bg-[#4A1820] text-[#D12C3E] dark:text-[#FF8A96]',
                                    'high' => 'bg-[#FFF0F1] dark:bg-[#3D1B22] text-[#E05260]',
                                    'medium' => 'bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D99016]',
                                    'low' => 'bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]',
                                    'none' => 'hidden',
                                ];
                            @endphp
                            <div wire:key="project-task-{{ $task->id }}"
                                 class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-3.5 sm:p-4 flex items-start gap-3 hover:border-[#D4C5FF] dark:hover:border-[#5033A9] transition-colors">
                                <button type="button"
                                        wire:click="toggleTaskComplete({{ $task->id }})"
                                        aria-label="{{ $isDone ? __('ourtask.tasks.reopen') : __('ourtask.tasks.complete') }}"
                                        class="mt-0.5 w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors {{ $isDone ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-[#CFC9E8] dark:border-dark-border hover:border-[#7655D9]' }}">
                                    @if($isDone)
                                        <x-icon name="check" class="w-3.5 h-3.5" />
                                    @endif
                                </button>

                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <a href="{{ route('tasks.show', $task) }}"
                                           class="text-sm font-semibold break-words hover:text-[#7655D9] dark:hover:text-[#D4C5FF] {{ $isDone ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                            {{ $task->title }}
                                        </a>
                                        <button type="button"
                                                wire:click="deleteTask({{ $task->id }})"
                                                wire:confirm="{{ __('ourtask.tasks.delete_confirm') }}"
                                                class="px-2 py-1 rounded-lg text-[11px] font-semibold text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] shrink-0">
                                            {{ __('ourtask.tasks.delete') }}
                                        </button>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                        @if($taskPriority !== 'none')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $taskPriorityClasses[$taskPriority] ?? '' }}">
                                                {{ __('ourtask.tasks.priorities.'.$taskPriority) }}
                                            </span>
                                        @endif
                                        @if($task->due_date)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                                <x-icon name="calendar_today" class="w-3 h-3" />
                                                <span>{{ $task->due_date->format('d M Y') }}</span>
                                            </span>
                                        @endif
                                        @if($subProgress['total'] > 0)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                                {{ __('ourtask.tasks.subtasks') }}: {{ $subProgress['completed'] }}/{{ $subProgress['total'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

    {{-- TAB 2: MILESTONES --}}
    @elseif($activeTab === 'milestones')
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.projects.tab_milestones') }}
                    </h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ __('ourtask.projects.milestones_subtitle') }}
                    </p>
                </div>

                <button type="button"
                        wire:click="openCreateMilestoneModal"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl btn-primary-gradient text-xs font-semibold">
                    <x-icon name="add" class="w-4 h-4" />
                    <span>{{ __('ourtask.projects.add_milestone') }}</span>
                </button>
            </div>

            @if($milestones->isEmpty())
                <x-empty-state icon="flag" :message="__('ourtask.projects.no_milestones_yet')" />
            @else
                <div class="space-y-3">
                    @foreach($milestones as $index => $milestone)
                        @php
                            $mStatus = $milestone->status->value;
                        @endphp
                        <div wire:key="milestone-{{ $milestone->id }}"
                             class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <button type="button"
                                        wire:click="cycleMilestoneStatus({{ $milestone->id }})"
                                        title="{{ __('ourtask.projects.cycle_milestone_status') }}"
                                        class="mt-0.5 w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0 transition {{ $milestone->isCompleted() ? 'bg-[#25B987] text-white' : 'bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]' }}">
                                    @if($milestone->isCompleted())
                                        <x-icon name="check" class="w-4 h-4" />
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </button>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-bold text-light-on-surface dark:text-dark-on-surface break-words {{ $milestone->isCompleted() ? 'line-through opacity-70' : '' }}">
                                            {{ $milestone->title }}
                                        </h3>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $milestoneBadgeMap[$mStatus] ?? $milestoneBadgeMap['not_started'] }}">
                                            {{ __('ourtask.projects.milestone_statuses.'.$mStatus) }}
                                        </span>
                                    </div>
                                    @if($milestone->description)
                                        <p class="mt-1 text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted break-words">
                                            {{ $milestone->description }}
                                        </p>
                                    @endif
                                    @if($milestone->due_date)
                                        <p class="mt-1 text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                            {{ __('ourtask.projects.target_date') }}: {{ $milestone->due_date->translatedFormat('d M Y') }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                                <button type="button"
                                        wire:click="cycleMilestoneStatus({{ $milestone->id }})"
                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface hover:bg-[#F4F2FC] dark:hover:bg-[#2A2247]">
                                    {{ __('ourtask.projects.next_status') }}
                                </button>
                                <button type="button"
                                        wire:click="openEditMilestoneModal({{ $milestone->id }})"
                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold text-[#7655D9] dark:text-[#D4C5FF] hover:bg-[#F4F2FC] dark:hover:bg-[#2A2247]">
                                    {{ __('ourtask.projects.edit_short') }}
                                </button>
                                <button type="button"
                                        wire:click="deleteMilestone({{ $milestone->id }})"
                                        wire:confirm="{{ __('ourtask.projects.milestone_delete_confirm') }}"
                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22]">
                                    {{ __('ourtask.actions.delete') }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

    {{-- TAB 3: TIMELINE & GANTT CHART --}}
    @else
        <section class="space-y-6">
            {{-- Chronological Timeline (Free & Pro) --}}
            <div class="rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4">
                <div>
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.projects.timeline_title') }}
                    </h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ __('ourtask.projects.timeline_subtitle') }}
                    </p>
                </div>

                @if(empty($timeline['dated']) && empty($timeline['undated']))
                    <x-empty-state icon="schedule" :message="__('ourtask.projects.timeline_empty')" />
                @else
                    @if(! empty($timeline['dated']))
                        <div class="relative pl-5 border-l-2 border-[#E4DFF5] dark:border-dark-border space-y-3">
                            @foreach($timeline['dated'] as $item)
                                <div class="relative rounded-xl bg-light-surface-subtle/60 dark:bg-dark-surface-subtle/60 p-3 flex flex-wrap items-center justify-between gap-2">
                                    <span class="absolute -left-[27px] top-4 w-3 h-3 rounded-full border-2 border-white dark:border-dark-surface {{ $item['type'] === 'milestone' ? 'bg-[#25B987]' : 'bg-[#7655D9]' }}"></span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $item['type'] === 'milestone' ? 'bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]' : 'bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]' }}">
                                                {{ $item['type'] === 'milestone' ? __('ourtask.projects.milestone_badge') : __('ourtask.projects.task_badge') }}
                                            </span>
                                            <span class="text-sm font-semibold text-light-on-surface dark:text-dark-on-surface {{ $item['is_completed'] ? 'line-through opacity-65' : '' }}">
                                                {{ $item['title'] }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                        <span>{{ $item['status_label'] }}</span>
                                        <span>•</span>
                                        <span class="font-semibold">{{ $item['display_date'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if(! empty($timeline['undated']))
                        <div class="pt-3 border-t border-light-border/60 dark:border-dark-border/60 space-y-2">
                            <p class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ __('ourtask.projects.timeline_undated') }}
                            </p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($timeline['undated'] as $item)
                                    <span class="px-2.5 py-1 rounded-lg text-xs bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface">
                                        {{ $item['title'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            {{-- Gantt Chart (Pro Feature with Free Preview Overlay) --}}
            <div class="relative rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4 overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.projects.gantt_title') }}
                            </h2>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                                PRO
                            </span>
                        </div>
                        <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                            {{ $gantt['window_start'] }} – {{ $gantt['window_end'] }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto pb-2 {{ ! $isPro ? 'blur-[2px] select-none pointer-events-none opacity-60' : '' }}">
                    <div class="min-w-[640px] space-y-2.5">
                        {{-- Axis Ticks --}}
                        <div class="grid grid-cols-12 gap-3 items-center text-[11px] font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted pb-2 border-b border-light-border dark:border-dark-border">
                            <div class="col-span-4">{{ __('ourtask.projects.gantt_item') }}</div>
                            <div class="col-span-8 relative h-5">
                                @foreach($gantt['ticks'] as $tick)
                                    <span class="absolute top-0 -translate-x-1/2 tabular-nums whitespace-nowrap"
                                          style="left: {{ $tick['left_pct'] }}%;">
                                        {{ $tick['label'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>

                        @forelse($gantt['rows'] as $row)
                            <div class="grid grid-cols-12 gap-3 items-center py-1.5">
                                <div class="col-span-4 min-w-0">
                                    <p class="text-xs font-semibold text-light-on-surface dark:text-dark-on-surface truncate">
                                        {{ $row['title'] }}
                                    </p>
                                    <p class="text-[10px] text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                        {{ $row['date_label'] }}
                                    </p>
                                </div>
                                <div class="col-span-8 relative h-6 rounded-lg bg-light-surface-subtle dark:bg-dark-surface-subtle">
                                    <div class="absolute top-1 bottom-1 rounded-md transition-all"
                                         style="left: {{ $row['left_pct'] }}%; width: {{ $row['width_pct'] }}%; background-color: {{ $row['color'] }};"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted py-4 text-center">
                                {{ __('ourtask.projects.gantt_empty') }}
                            </p>
                        @endforelse
                    </div>
                </div>

                @if(! $isPro)
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-light-surface/75 dark:bg-dark-surface/80 backdrop-blur-[1px] p-6 text-center">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] mb-2">
                            {{ __('ourtask.projects.gantt_pro_badge') }}
                        </span>
                        <h3 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.projects.gantt_pro_title') }}
                        </h3>
                        <p class="mt-1 max-w-md text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.projects.gantt_pro_desc') }}
                        </p>
                        <a href="{{ route('profile.edit') }}"
                           class="mt-3 px-4 py-2 rounded-xl btn-primary-gradient text-xs font-semibold">
                            {{ __('ourtask.upgrade.cta') }}
                        </a>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Edit Project Modal --}}
    @if($showEditModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs p-0 sm:p-4"
             role="dialog" aria-modal="true">
            <div class="w-full sm:max-w-2xl h-full sm:h-auto sm:max-h-[90vh] overflow-y-auto bg-light-surface dark:bg-dark-surface sm:rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.projects.edit_title') }}
                    </h2>
                    <button type="button" wire:click="closeEditModal"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="updateProject" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.projects.name') }} <span class="text-[#E05260]">*</span>
                        </label>
                        <input type="text" wire:model="editName" required maxlength="150"
                               class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.description') }}
                            </label>
                            <textarea wire:model="editDescription" rows="2"
                                      class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.objective') }}
                            </label>
                            <textarea wire:model="editObjective" rows="2"
                                      class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.status_label') }}
                            </label>
                            <x-custom-select model="editStatus" :options="$statusOptions" minWidth="w-full" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.priority_label') }}
                            </label>
                            <x-custom-select model="editPriority" :options="$priorityOptions" minWidth="w-full" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.projects.color') }}
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach($colorPalette as $hex)
                                <button type="button"
                                        wire:click="$set('editColor', '{{ $hex }}')"
                                        class="w-8 h-8 rounded-full transition-transform {{ strtoupper($editColor) === strtoupper($hex) ? 'ring-2 ring-offset-2 ring-[#7655D9] scale-110' : 'hover:scale-105' }}"
                                        style="background-color: {{ $hex }};"></button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                        <div class="overflow-visible">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.start_date') }}
                            </label>
                            <x-custom-date-picker model="editStartDate" :placeholder="__('ourtask.projects.select_start_date')" position="top" />
                        </div>

                        <div class="overflow-visible">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.due_date') }}
                            </label>
                            <x-custom-date-picker model="editDueDate" :placeholder="__('ourtask.projects.select_due_date')" position="top" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.projects.notes') }}
                        </label>
                        <textarea wire:model="editNotes" rows="2"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                        <x-secondary-button type="button" wire:click="closeEditModal">
                            {{ __('ourtask.actions.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="updateProject">
                            {{ __('ourtask.projects.save') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Milestone Modal --}}
    @if($showMilestoneModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs p-0 sm:p-4"
             role="dialog" aria-modal="true">
            <div class="w-full sm:max-w-lg bg-light-surface dark:bg-dark-surface sm:rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ $editingMilestoneId ? __('ourtask.projects.edit_milestone') : __('ourtask.projects.add_milestone') }}
                    </h2>
                    <button type="button" wire:click="$set('showMilestoneModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="saveMilestone" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.projects.milestone_title') }} <span class="text-[#E05260]">*</span>
                        </label>
                        <input type="text" wire:model="milestoneTitle" required maxlength="150"
                               class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.projects.description') }}
                        </label>
                        <textarea wire:model="milestoneDescription" rows="2"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.status_label') }}
                            </label>
                            <x-custom-select model="milestoneStatus" :options="$milestoneStatusOptions" minWidth="w-full" />
                        </div>

                        <div class="overflow-visible">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.target_date') }}
                            </label>
                            <x-custom-date-picker model="milestoneDueDate" :placeholder="__('ourtask.projects.select_due_date')" position="top" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                        <x-secondary-button type="button" wire:click="$set('showMilestoneModal', false)">
                            {{ __('ourtask.actions.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit">
                            {{ __('ourtask.projects.save') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Complete Project Manual Confirmation Modal --}}
    @if($showCompleteConfirmModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <h3 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.projects.complete_confirm_title') }}
                </h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.projects.incomplete_tasks_confirm') }}
                </p>
                <div class="flex justify-end gap-2 pt-2">
                    <x-secondary-button type="button" wire:click="$set('showCompleteConfirmModal', false)">
                        {{ __('ourtask.actions.cancel') }}
                    </x-secondary-button>
                    <x-primary-button type="button" wire:click="confirmCompleteProject">
                        {{ __('ourtask.projects.complete_confirm_cta') }}
                    </x-primary-button>
                </div>
            </div>
        </div>
    @endif

    {{-- Delete Project Confirmation Modal (2 Options) --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <h3 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.projects.delete_modal_title', ['name' => $project->name]) }}
                </h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.projects.delete_modal_subtitle') }}
                </p>

                <div class="space-y-2.5">
                    <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition {{ ! $deleteTasksWithProject ? 'border-[#7655D9] bg-[#F5F2FF] dark:bg-[#2A2247]' : 'border-light-border dark:border-dark-border' }}">
                        <input type="radio" wire:model.live="deleteTasksWithProject" value="0" class="mt-0.5 text-[#7655D9] focus:ring-[#7655D9]">
                        <div class="text-xs">
                            <p class="font-semibold text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.projects.delete_option_keep_tasks') }}
                            </p>
                            <p class="text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">
                                {{ __('ourtask.projects.delete_option_keep_tasks_desc') }}
                            </p>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition {{ $deleteTasksWithProject ? 'border-[#E05260] bg-[#FFF0F1] dark:bg-[#3D1B22]' : 'border-light-border dark:border-dark-border' }}">
                        <input type="radio" wire:model.live="deleteTasksWithProject" value="1" class="mt-0.5 text-[#E05260] focus:ring-[#E05260]">
                        <div class="text-xs">
                            <p class="font-semibold text-[#E05260]">
                                {{ __('ourtask.projects.delete_option_delete_tasks') }}
                            </p>
                            <p class="text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">
                                {{ __('ourtask.projects.delete_option_delete_tasks_desc') }}
                            </p>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-secondary-button type="button" wire:click="$set('showDeleteModal', false)">
                        {{ __('ourtask.actions.cancel') }}
                    </x-secondary-button>
                    <button type="button"
                            wire:click="deleteProject"
                            class="px-4 py-2 rounded-xl bg-[#E05260] hover:bg-[#C93B49] text-white text-sm font-semibold transition">
                        {{ __('ourtask.projects.delete') }}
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
                    {{ __('ourtask.projects.upgrade_title') }}
                </h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.projects.upgrade_body') }}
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
