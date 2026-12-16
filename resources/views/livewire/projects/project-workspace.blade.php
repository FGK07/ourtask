@php
    $pillBase = 'inline-flex items-center gap-gutter-sm px-gutter-lg py-gutter-xs rounded-full font-label text-label-md transition-colors duration-state-change ease-state-change';
    $pillActive = 'btn-primary-gradient';
    $pillIdle = 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface hover:bg-light-lavender-card dark:hover:bg-dark-lavender-card';
@endphp

<div class="flex flex-col gap-gutter-2xl">
    <!-- Page Title & Actions -->
    <section class="flex flex-col gap-gutter-lg">
        <div class="flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-xs">
                <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.projects.title') }}
                </h1>
                <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.projects.subtitle') }}
                </p>
            </div>

            <button type="button"
                    wire:click="openCreateModal"
                    class="inline-flex items-center gap-gutter-sm h-10 px-gutter-lg rounded-lg btn-primary-gradient font-label text-label-lg shrink-0">
                <x-icon name="add" class="w-4 h-4" />
                <span>{{ __('ourtask.nav.new_project') }}</span>
            </button>
        </div>

        <!-- Filter Pills, Search & View Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex flex-wrap items-center gap-gutter-sm" role="tablist" aria-label="Project status filters">
                <button type="button" wire:click="setFilter('all')" role="tab" aria-selected="{{ $filter === 'all' ? 'true' : 'false' }}"
                        class="{{ $pillBase }} {{ $filter === 'all' ? $pillActive : $pillIdle }}">
                    <span>{{ __('ourtask.projects.all_projects') }}</span>
                    <span class="px-1.5 py-0.5 rounded-full font-label text-label-sm tabular-nums leading-none {{ $filter === 'all' ? 'bg-brand-purple-dark text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        {{ $counts['all'] }}
                    </span>
                </button>

                <button type="button" wire:click="setFilter('active')" role="tab" aria-selected="{{ $filter === 'active' ? 'true' : 'false' }}"
                        class="{{ $pillBase }} {{ $filter === 'active' ? $pillActive : $pillIdle }}">
                    <span>{{ __('ourtask.projects.active') }}</span>
                    <span class="px-1.5 py-0.5 rounded-full font-label text-label-sm tabular-nums leading-none {{ $filter === 'active' ? 'bg-brand-purple-dark text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        {{ $counts['active'] }}
                    </span>
                </button>

                <button type="button" wire:click="setFilter('completed')" role="tab" aria-selected="{{ $filter === 'completed' ? 'true' : 'false' }}"
                        class="{{ $pillBase }} {{ $filter === 'completed' ? $pillActive : $pillIdle }}">
                    <x-icon name="check_circle" class="w-4 h-4 {{ $filter === 'completed' ? 'text-white' : 'text-accent-emerald' }}" />
                    <span>{{ __('ourtask.projects.completed') }}</span>
                    <span class="px-1.5 py-0.5 rounded-full font-label text-label-sm tabular-nums leading-none {{ $filter === 'completed' ? 'bg-brand-purple-dark text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        {{ $counts['completed'] }}
                    </span>
                </button>

                <button type="button" wire:click="setFilter('archived')" role="tab" aria-selected="{{ $filter === 'archived' ? 'true' : 'false' }}"
                        class="{{ $pillBase }} {{ $filter === 'archived' ? $pillActive : $pillIdle }}">
                    <x-icon name="inventory_2" class="w-4 h-4 {{ $filter === 'archived' ? 'text-white' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted' }}" />
                    <span>{{ __('ourtask.projects.archived') }}</span>
                    <span class="px-1.5 py-0.5 rounded-full font-label text-label-sm tabular-nums leading-none {{ $filter === 'archived' ? 'bg-brand-purple-dark text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        {{ $counts['archived'] }}
                    </span>
                </button>
            </div>

            <div class="flex items-center gap-gutter-sm">
                <div class="relative">
                    <span class="text-light-on-surface-muted dark:text-dark-on-surface-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="search"
                           wire:model.live.debounce.250ms="search"
                           placeholder="{{ __('ourtask.projects.search_placeholder') }}"
                           class="pl-9 pr-3 py-1.5 rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-body-sm text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple">
                </div>

                <button type="button"
                        wire:click="setViewMode('list')"
                        aria-label="List view"
                        class="w-9 h-9 rounded-lg flex items-center justify-center border border-light-border dark:border-dark-border transition-colors {{ $viewMode === 'list' ? 'bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface' }}">
                    <x-icon name="format_list_bulleted" class="w-4 h-4" />
                </button>
                <button type="button"
                        wire:click="setViewMode('grid')"
                        aria-label="Grid view"
                        class="w-9 h-9 rounded-lg flex items-center justify-center border border-light-border dark:border-dark-border transition-colors {{ $viewMode === 'grid' ? 'bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary' : 'bg-light-surface dark:bg-dark-surface text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface' }}">
                    <x-icon name="apps" class="w-4 h-4" />
                </button>
            </div>
        </div>
    </section>

    <!-- Projects List / Grid -->
    <section wire:loading.class="opacity-70"
             wire:target="setFilter,setViewMode,search"
             class="transition-opacity duration-state-change">
        @if($projects->isEmpty())
            <x-empty-state icon="layers" :message="__('ourtask.projects.empty')" />
        @else
            <div class="{{ $viewMode === 'grid' ? 'grid grid-cols-1 lg:grid-cols-2 gap-gutter-xl items-stretch' : 'flex flex-col gap-gutter-md' }}">
                @foreach($projects as $project)
                    @php
                        $totalTasks = (int) $project->total_tasks_count;
                        $doneTasks = (int) $project->completed_tasks_count;
                        $pct = $totalTasks > 0 ? (int) round(($doneTasks / $totalTasks) * 100) : 0;
                        $isDone = $project->status === \App\Enums\ProjectStatus::Active && $totalTasks > 0 && $doneTasks === $totalTasks;
                        $isArchived = $project->isArchived();
                    @endphp
                    <article wire:key="project-card-{{ $project->id }}"
                             x-data="{ menuOpen: false }"
                             class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl p-gutter-2xl flex flex-col justify-between gap-gutter-xl h-full hover:border-brand-purple/40 transition-colors duration-state-change">
                        <div class="flex items-start justify-between gap-gutter-md">
                            <div class="flex items-start gap-gutter-lg min-w-0">
                                <a href="{{ route('projects.show', $project) }}"
                                   class="w-12 h-12 shrink-0 rounded-xl bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center">
                                    <x-icon name="layers" class="w-6 h-6" />
                                </a>
                                <div class="flex flex-col gap-gutter-xs min-w-0">
                                    <a href="{{ route('projects.show', $project) }}"
                                       class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple truncate">
                                        {{ $project->name }}
                                    </a>
                                    @if($project->description)
                                        <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted line-clamp-2">
                                            {{ $project->description }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0 relative">
                                @if($isArchived)
                                    <span class="inline-flex items-center gap-1 px-gutter-md py-gutter-xs rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted font-label text-label-sm">
                                        <x-icon name="inventory_2" class="w-3.5 h-3.5" />
                                        <span>{{ __('ourtask.projects.archived') }}</span>
                                    </span>
                                @elseif($isDone)
                                    <span class="inline-flex items-center gap-1 px-gutter-md py-gutter-xs rounded-full bg-light-mint-card dark:bg-dark-mint-card text-accent-emerald font-label text-label-sm">
                                        <x-icon name="check_circle" class="w-3.5 h-3.5" />
                                        <span>{{ __('ourtask.projects.completed') }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-gutter-md py-gutter-xs rounded-full bg-light-mint-card dark:bg-dark-mint-card text-accent-emerald font-label text-label-sm">
                                        <x-icon name="check_circle" class="w-3.5 h-3.5" />
                                        <span>{{ __('ourtask.projects.active') }}</span>
                                    </span>
                                @endif

                                <!-- ... Action Menu -->
                                <button type="button"
                                        @click="menuOpen = !menuOpen"
                                        aria-label="Project actions"
                                        class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                    <x-icon name="more_horiz" class="w-5 h-5" />
                                </button>

                                <div x-show="menuOpen"
                                     @click.away="menuOpen = false"
                                     x-transition
                                     class="absolute right-0 top-10 z-20 w-44 rounded-xl bg-light-surface dark:bg-dark-surface-elevated border border-light-border dark:border-dark-border shadow-lg py-1"
                                     style="display: none;">
                                    <button type="button"
                                            wire:click="openEditModal({{ $project->id }})"
                                            @click="menuOpen = false"
                                            class="w-full text-left px-3 py-2 font-label text-label-md text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                        {{ __('ourtask.projects.edit_title') }}
                                    </button>
                                    @if($isArchived)
                                        <button type="button"
                                                wire:click="unarchiveProject({{ $project->id }})"
                                                @click="menuOpen = false"
                                                class="w-full text-left px-3 py-2 font-label text-label-md text-accent-emerald hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                            {{ __('ourtask.projects.unarchive') }}
                                        </button>
                                    @else
                                        <button type="button"
                                                wire:click="archiveProject({{ $project->id }})"
                                                @click="menuOpen = false"
                                                class="w-full text-left px-3 py-2 font-label text-label-md text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                            {{ __('ourtask.projects.archive') }}
                                        </button>
                                    @endif
                                    <button type="button"
                                            wire:click="deleteProject({{ $project->id }})"
                                            @click="menuOpen = false"
                                            class="w-full text-left px-3 py-2 font-label text-label-md text-danger-text hover:bg-danger-bg dark:hover:bg-danger-text/15">
                                        {{ __('ourtask.projects.delete') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-gutter-lg pt-gutter-sm">
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $project->color }}"></span>
                                <span class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                    {{ __('ourtask.projects.tasks_completed_summary', ['completed' => $doneTasks, 'total' => $totalTasks]) }}
                                </span>
                            </div>
                            <div class="flex flex-col items-end gap-gutter-xs w-44">
                                <span class="font-label text-label-md text-light-on-surface dark:text-dark-on-surface tabular-nums">{{ $pct }}%</span>
                                <div class="w-full h-2 rounded-full bg-light-track dark:bg-dark-track overflow-hidden">
                                    <div class="h-full rounded-full progress-gradient transition-all duration-surface-enter" style="width: {{ $pct }}%;"></div>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Create / Edit Project Modal -->
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="$wire.closeModal()"
                 class="w-full max-w-md rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-6 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">
                        {{ $editingProjectId ? __('ourtask.projects.edit_title') : __('ourtask.projects.create_title') }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="saveProject" class="space-y-4">
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.projects.name') }}</label>
                        <input type="text" wire:model="name" required maxlength="150"
                               placeholder="{{ __('ourtask.projects.name_placeholder') }}"
                               class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple text-body-md">
                        @error('name')
                            <p class="mt-1 font-body text-body-sm text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.projects.description') }}</label>
                        <textarea wire:model="description" rows="2"
                                  class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple text-body-md"></textarea>
                    </div>
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.projects.color') }}</label>
                        <input type="color" wire:model="color"
                               class="h-10 w-16 rounded border border-light-border dark:border-dark-border cursor-pointer bg-transparent">
                        @error('color')
                            <p class="mt-1 font-body text-body-sm text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-secondary-button wire:click="closeModal">
                            {{ __('ourtask.tasks.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="saveProject">
                            {{ $editingProjectId ? __('ourtask.projects.save') : __('ourtask.projects.create') }}
                        </x-primary-button>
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
                    <h3 class="font-headline text-headline-sm text-brand-purple dark:text-dark-primary">{{ __('ourtask.upgrade.modal_title') }}</h3>
                    <button type="button" wire:click="$set('showUpgradeModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>
                <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.upgrade.description') }}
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
