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
@endphp

<div class="flex flex-col gap-6">
    {{-- Header & Primary Action --}}
    <section class="flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0 text-center sm:text-left">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                    <h1 class="font-headline text-2xl sm:text-headline-lg text-light-on-surface dark:text-dark-on-surface leading-none">
                        {{ __('ourtask.projects.title') }}
                    </h1>
                    @if(! $quota['is_pro'])
                        <span class="inline-flex items-center justify-center whitespace-nowrap shrink-0 gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] tabular-nums">
                            {{ __('ourtask.projects.quota_badge', ['used' => $quota['used'], 'limit' => $quota['limit']]) }}
                        </span>
                    @else
                        <span class="inline-flex items-center justify-center whitespace-nowrap shrink-0 gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#E6F8F2] dark:bg-[#16382E] text-[#1C986E] dark:text-[#4CD4A4]">
                            {{ __('ourtask.projects.pro_unlimited_badge') }}
                        </span>
                    @endif
                </div>
                <p class="mt-1.5 font-body text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.projects.subtitle') }}
                </p>
            </div>

            <button type="button"
                    wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl btn-primary-gradient font-label text-sm font-semibold shrink-0 shadow-sm">
                <x-icon name="add" class="w-4 h-4" />
                <span>{{ __('ourtask.projects.create') }}</span>
            </button>
        </div>

        {{-- Project Overview KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
            <div class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted whitespace-nowrap truncate">
                        {{ __('ourtask.projects.kpi_total') }}
                    </span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $stats['total'] }}
                    </p>
                    <span class="whitespace-nowrap shrink-0 rounded-full bg-emerald-50 text-emerald-600 px-2 py-0.5 text-xs font-semibold dark:bg-emerald-950/40 dark:text-emerald-400 tabular-nums">
                        {{ __('ourtask.projects.overall_progress_short', ['pct' => $stats['overall_progress']]) }}
                    </span>
                </div>
            </div>

            <div class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted whitespace-nowrap truncate">
                        {{ __('ourtask.projects.statuses.active') }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#25B987] shrink-0"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $stats['active'] }}
                    </p>
                </div>
            </div>

            <div class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted whitespace-nowrap truncate">
                        {{ __('ourtask.projects.statuses.on_hold') }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#D99016] shrink-0"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $stats['on_hold'] }}
                    </p>
                </div>
            </div>

            <div class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted whitespace-nowrap truncate">
                        {{ __('ourtask.projects.statuses.completed') }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#7655D9] shrink-0"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $stats['completed'] }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Toolbar: Search, Filters, Sort & View Switcher --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="relative flex-1 lg:max-w-sm">
                <span class="text-light-on-surface-muted dark:text-dark-on-surface-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                    <x-icon name="search" class="w-4 h-4" />
                </span>
                <input type="search"
                       wire:model.live.debounce.250ms="search"
                       placeholder="{{ __('ourtask.projects.search_placeholder') }}"
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-sm text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple">
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:flex lg:flex-row lg:items-center gap-2 flex-1">
                    <x-custom-select
                        model="statusFilter"
                        :options="$statusOptions"
                        :placeholder="__('ourtask.projects.all_statuses')"
                        :compact="true"
                        minWidth="w-full lg:w-[145px]"
                        :ariaLabel="__('ourtask.projects.status_label')"
                    />
                    <x-custom-select
                        model="priorityFilter"
                        :options="$priorityOptions"
                        :placeholder="__('ourtask.projects.all_priorities')"
                        :compact="true"
                        minWidth="w-full lg:w-[145px]"
                        :ariaLabel="__('ourtask.projects.priority_label')"
                    />
                    <div class="col-span-2 sm:col-span-1">
                        <x-custom-select
                            model="sortBy"
                            :options="$sortOptions"
                            :placeholder="__('ourtask.projects.sort_label')"
                            :compact="true"
                            minWidth="w-full lg:w-[145px]"
                            :ariaLabel="__('ourtask.projects.sort_label')"
                        />
                    </div>
                </div>

                <div class="flex items-center gap-1.5 self-end sm:self-auto shrink-0">
                    <button type="button"
                            wire:click="setViewMode('list')"
                            aria-label="List view"
                            class="w-9 h-9 rounded-xl flex items-center justify-center border border-light-border dark:border-dark-border transition-colors {{ $viewMode === 'list' ? 'bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface' }}">
                        <x-icon name="format_list_bulleted" class="w-4 h-4" />
                    </button>
                    <button type="button"
                            wire:click="setViewMode('grid')"
                            aria-label="Grid view"
                            class="w-9 h-9 rounded-xl flex items-center justify-center border border-light-border dark:border-dark-border transition-colors {{ $viewMode === 'grid' ? 'bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface' }}">
                        <x-icon name="apps" class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Projects Cards / List --}}
    <section wire:loading.class="opacity-70"
             wire:target="statusFilter,priorityFilter,sortBy,setViewMode,search"
             class="transition-opacity duration-150">
        @if($projects->isEmpty())
            <x-empty-state icon="layers" :message="__('ourtask.projects.empty')" />
        @else
            <div class="{{ $viewMode === 'grid' ? 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 items-stretch' : 'flex flex-col gap-3' }}">
                @foreach($projects as $project)
                    @php
                        $totalTasks = (int) $project->total_tasks_count;
                        $doneTasks = (int) $project->completed_tasks_count;
                        $milestonesCount = (int) $project->milestones_count;
                        $pct = $totalTasks > 0 ? (int) round(($doneTasks / $totalTasks) * 100) : 0;
                        $progressLabel = $totalTasks > 0 ? $pct.'%' : __('ourtask.projects.not_started');
                        $statusVal = $project->status->value;
                        $priorityVal = $project->priority?->value ?? 'medium';
                        $projectColor = $project->color ?: '#7655D9';
                    @endphp
                    <article wire:key="project-card-{{ $project->id }}"
                             x-data="{ menuOpen: false }"
                             class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-[#B69BFF] dark:hover:border-[#6A48D7] transition-colors">
                        {{-- Card Top --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <a href="{{ route('projects.show', $project) }}"
                                   class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center text-white shadow-sm"
                                   style="background-color: {{ $projectColor }};">
                                    <x-icon name="layers" class="w-5 h-5" />
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('projects.show', $project) }}"
                                       class="block font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple dark:hover:text-dark-primary break-words line-clamp-2">
                                        {{ $project->name }}
                                    </a>
                                    @if($project->description)
                                        <p class="mt-1 text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted line-clamp-2 break-words">
                                            {{ $project->description }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            {{-- Quick Actions Dropdown --}}
                            <div class="relative shrink-0">
                                <button type="button"
                                        @click="menuOpen = !menuOpen"
                                        @click.outside="menuOpen = false"
                                        aria-label="{{ __('ourtask.projects.actions_menu') }}"
                                        class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors">
                                    <x-icon name="more_vert" class="w-4 h-4" />
                                </button>

                                <div x-cloak x-show="menuOpen" x-transition
                                     class="absolute right-0 mt-1.5 w-44 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-lg p-1.5 z-30 space-y-0.5">
                                    <a href="{{ route('projects.show', $project) }}"
                                       class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                        {{ __('ourtask.projects.view_detail') }}
                                    </a>
                                    <button type="button"
                                            wire:click="openEditModal({{ $project->id }})"
                                            @click="menuOpen = false"
                                            class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                        {{ __('ourtask.projects.edit_title') }}
                                    </button>
                                    <button type="button"
                                            wire:click="duplicateProject({{ $project->id }})"
                                            @click="menuOpen = false"
                                            class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                        {{ __('ourtask.projects.duplicate') }}
                                    </button>
                                    @if($project->isArchived())
                                        <button type="button"
                                                wire:click="unarchiveProject({{ $project->id }})"
                                                @click="menuOpen = false"
                                                class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-[#25B987] hover:bg-[#E6F8F2] dark:hover:bg-[#16382E]">
                                            {{ __('ourtask.projects.unarchive') }}
                                        </button>
                                    @else
                                        <button type="button"
                                                wire:click="archiveProject({{ $project->id }})"
                                                @click="menuOpen = false"
                                                class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                            {{ __('ourtask.projects.archive') }}
                                        </button>
                                    @endif
                                    <button type="button"
                                            wire:click="confirmDeleteProject({{ $project->id }})"
                                            @click="menuOpen = false"
                                            class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22]">
                                        {{ __('ourtask.projects.delete') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Badges & Date Range --}}
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusBadgeMap[$statusVal] ?? $statusBadgeMap['active'] }}">
                                {{ __('ourtask.projects.statuses.'.$statusVal) }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $priorityBadgeMap[$priorityVal] ?? $priorityBadgeMap['medium'] }}">
                                {{ __('ourtask.projects.priorities.'.$priorityVal) }}
                            </span>
                            @if($project->start_date || $project->due_date)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                    <x-icon name="calendar_today" class="w-3 h-3" />
                                    <span>
                                        {{ $project->start_date?->format('d M Y') ?? '...' }}
                                        –
                                        {{ $project->due_date?->format('d M Y') ?? '...' }}
                                    </span>
                                </span>
                            @endif
                        </div>

                        {{-- Progress Bar & Counts --}}
                        <div class="flex flex-col gap-2 pt-2 border-t border-light-border/60 dark:border-dark-border/60">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ __('ourtask.projects.progress_label') }}
                                </span>
                                <span class="font-semibold tabular-nums {{ $totalTasks > 0 ? 'text-light-on-surface dark:text-dark-on-surface' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                                    {{ $progressLabel }}
                                </span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle overflow-hidden">
                                <div class="h-full rounded-full bg-[#25B987] transition-all duration-300"
                                     style="width: {{ $pct }}%;"></div>
                            </div>
                            <div class="flex items-center justify-between text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                <span>{{ __('ourtask.projects.tasks_ratio', ['done' => $doneTasks, 'total' => $totalTasks]) }}</span>
                                <span>{{ __('ourtask.projects.milestones_count', ['count' => $milestonesCount]) }}</span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Create / Edit Project Modal --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs p-0 sm:p-4"
             role="dialog" aria-modal="true">
            <div class="w-full sm:max-w-2xl h-full sm:h-auto sm:max-h-[90vh] overflow-y-auto bg-light-surface dark:bg-dark-surface sm:rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ $editingProjectId ? __('ourtask.projects.edit_title') : __('ourtask.projects.create_title') }}
                    </h2>
                    <button type="button" wire:click="closeModal"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="saveProject" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.projects.name') }} <span class="text-[#E05260]">*</span>
                        </label>
                        <input type="text" wire:model="name" required maxlength="150"
                               placeholder="{{ __('ourtask.projects.name_placeholder') }}"
                               class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                        @error('name') <p class="mt-1 text-xs text-[#E05260]">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.description') }}
                            </label>
                            <textarea wire:model="description" rows="2"
                                      placeholder="{{ __('ourtask.projects.description_placeholder') }}"
                                      class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.objective') }}
                            </label>
                            <textarea wire:model="objective" rows="2"
                                      placeholder="{{ __('ourtask.projects.objective_placeholder') }}"
                                      class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.status_label') }}
                            </label>
                            <x-custom-select
                                model="status"
                                :options="$formStatusOptions"
                                minWidth="w-full"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.priority_label') }}
                            </label>
                            <x-custom-select
                                model="priority"
                                :options="$formPriorityOptions"
                                minWidth="w-full"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.projects.color') }}
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach($colorPalette as $hex)
                                <button type="button"
                                        wire:click="$set('color', '{{ $hex }}')"
                                        aria-label="{{ $hex }}"
                                        class="w-8 h-8 rounded-full transition-transform {{ strtoupper($color) === strtoupper($hex) ? 'ring-2 ring-offset-2 ring-[#7655D9] scale-110' : 'hover:scale-105' }}"
                                        style="background-color: {{ $hex }};"></button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                        <div class="overflow-visible">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.start_date') }}
                            </label>
                            <x-custom-date-picker
                                model="startDate"
                                :placeholder="__('ourtask.projects.select_start_date')"
                                position="top"
                            />
                        </div>

                        <div class="overflow-visible">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.projects.due_date') }}
                            </label>
                            <x-custom-date-picker
                                model="dueDate"
                                :placeholder="__('ourtask.projects.select_due_date')"
                                position="top"
                            />
                            @error('dueDate') <p class="mt-1 text-xs text-[#E05260]">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.projects.notes') }}
                        </label>
                        <textarea wire:model="notes" rows="2"
                                  placeholder="{{ __('ourtask.projects.notes_placeholder') }}"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                        <x-secondary-button type="button" wire:click="closeModal">
                            {{ __('ourtask.actions.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="saveProject">
                            {{ $editingProjectId ? __('ourtask.projects.save') : __('ourtask.projects.create') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete Project Confirmation Modal (2 Options) --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <h3 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.projects.delete_modal_title', ['name' => $deletingProjectName]) }}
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

                <div class="flex items-center justify-end gap-2 pt-2">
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
