@php
    $filterTabs = [
        'all' => __('ourtask.inbox.filters.all'),
        'unprocessed' => __('ourtask.inbox.filters.unprocessed'),
        'processed' => __('ourtask.inbox.filters.processed'),
        'archived' => __('ourtask.inbox.filters.archived'),
    ];
    $groupLabels = [
        'today' => __('ourtask.inbox.groups.today'),
        'yesterday' => __('ourtask.inbox.groups.yesterday'),
        'earlier' => __('ourtask.inbox.groups.earlier'),
    ];
@endphp

<div
    x-data="{
        openOptionsMenu: false,
    }"
    @keydown.window.ctrl.k.prevent="$refs.inboxSearch?.focus()"
    @keydown.window.meta.k.prevent="$refs.inboxSearch?.focus()"
    class="flex flex-col gap-5"
>
    {{-- Header, Search & Quick Add --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#7655D9] to-[#8C68F2] text-white flex items-center justify-center shadow-sm shadow-[#7655D9]/25 shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.478 5.559A1.5 1.5 0 0 1 6.912 4.5H17.09a1.5 1.5 0 0 1 1.433 1.059l1.425 4.65A3.75 3.75 0 0 1 20.25 12v6.75A2.25 2.25 0 0 1 18 21H6a2.25 2.25 0 0 1-2.25-2.25V12c0-.617.1-1.224.303-1.791l1.425-4.65ZM6.912 6 5.66 10.086a2.25 2.25 0 0 1 .59-.086h2.712a1.5 1.5 0 0 1 1.342.83l.516 1.032a.75.75 0 0 0 .67.414h1.02a.75.75 0 0 0 .67-.414l.516-1.033a1.5 1.5 0 0 1 1.342-.829h2.712c.2 0 .398.03.59.086L17.088 6H6.912Z" clip-rule="evenodd" />
                </svg>
            </div>
            <div>
                <h1 class="font-headline text-2xl font-bold tracking-tight text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.nav.inbox') }}
                </h1>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">
                    {{ __('ourtask.inbox.subtitle') }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative flex-1 sm:w-72">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10.5 3.75a6.75 6.75 0 1 0 0 13.5 6.75 6.75 0 0 0 0-13.5ZM2.25 10.5a8.25 8.25 0 1 1 14.59 5.28l4.69 4.69a.75.75 0 1 1-1.06 1.06l-4.69-4.69A8.25 8.25 0 0 1 2.25 10.5Z" clip-rule="evenodd" />
                    </svg>
                </span>
                <input
                    x-ref="inboxSearch"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="{{ __('ourtask.inbox.search_placeholder') }}"
                    class="w-full rounded-xl border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface pl-9 pr-16 py-2 text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-muted dark:placeholder:text-dark-on-surface-muted focus:border-[#7655D9] focus:ring-[#7655D9]"
                >
                <kbd class="pointer-events-none absolute inset-y-1.5 right-2 hidden sm:inline-flex items-center px-1.5 rounded-md border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-[10px] font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    Ctrl+K
                </kbd>
            </div>

            <button
                type="button"
                @click="$dispatch('open-quick-create-task', { projectId: null })"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M12 3.75a.75.75 0 0 1 .75.75v6.75h6.75a.75.75 0 0 1 0 1.5h-6.75v6.75a.75.75 0 0 1-1.5 0v-6.75H4.5a.75.75 0 0 1 0-1.5h6.75V4.5a.75.75 0 0 1 .75-.75Z" clip-rule="evenodd" />
                </svg>
                <span>{{ __('ourtask.inbox.quick_add') }}</span>
            </button>
        </div>
    </div>

    {{-- Filter Tabs & Sort Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl px-4 py-2.5 shadow-sm">
        <div role="tablist" aria-label="{{ __('ourtask.nav.inbox') }}" class="flex flex-wrap items-center gap-1.5">
            @foreach ($filterTabs as $filterKey => $filterLabel)
                @php
                    $isActiveFilter = $inboxFilter === $filterKey;
                @endphp
                <button
                    type="button"
                    wire:click="setInboxFilter('{{ $filterKey }}')"
                    role="tab"
                    aria-selected="{{ $isActiveFilter ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $isActiveFilter ? 'bg-[#7655D9] text-white shadow-sm shadow-[#7655D9]/20' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-[#F4F2FC] dark:hover:bg-dark-surface-subtle hover:text-light-on-surface dark:hover:text-dark-on-surface' }}"
                >
                    <span>{{ $filterLabel }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $isActiveFilter ? 'bg-white/20 text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        {{ $inboxCounts[$filterKey] ?? 0 }}
                    </span>
                </button>
            @endforeach
        </div>

        <label class="inline-flex items-center gap-2 text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
            <span class="font-medium">{{ __('ourtask.inbox.sort_label') }}</span>
            <select
                wire:model.live="inboxSort"
                class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs font-medium text-light-on-surface dark:text-dark-on-surface px-2.5 py-1.5 focus:border-[#7655D9] focus:ring-[#7655D9]"
            >
                <option value="newest">{{ __('ourtask.inbox.sort.newest') }}</option>
                <option value="oldest">{{ __('ourtask.inbox.sort.oldest') }}</option>
                <option value="priority">{{ __('ourtask.inbox.sort.priority') }}</option>
            </select>
        </label>
    </div>

    {{-- Split-View 2-Column Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Left Column: Grouped Inbox Task List --}}
        <div class="lg:col-span-5 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 shadow-sm space-y-4">
            @if ($inboxGroups->isEmpty())
                <div class="py-12 px-4 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.478 5.559A1.5 1.5 0 0 1 6.912 4.5H17.09a1.5 1.5 0 0 1 1.433 1.059l1.425 4.65A3.75 3.75 0 0 1 20.25 12v6.75A2.25 2.25 0 0 1 18 21H6a2.25 2.25 0 0 1-2.25-2.25V12c0-.617.1-1.224.303-1.791l1.425-4.65ZM6.912 6 5.66 10.086a2.25 2.25 0 0 1 .59-.086h2.712a1.5 1.5 0 0 1 1.342.83l.516 1.032a.75.75 0 0 0 .67.414h1.02a.75.75 0 0 0 .67-.414l.516-1.033a1.5 1.5 0 0 1 1.342-.829h2.712c.2 0 .398.03.59.086L17.088 6H6.912Z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.inbox.empty_title') }}
                    </h3>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted max-w-xs mx-auto leading-relaxed">
                        {{ __('ourtask.inbox.empty_description') }}
                    </p>
                </div>
            @else
                <div class="space-y-5 max-h-[600px] overflow-y-auto pr-1">
                    @foreach ($inboxGroups as $groupKey => $groupTasks)
                        <div class="space-y-2">
                            <div class="flex items-center justify-between px-1">
                                <h2 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ $groupLabels[$groupKey] ?? $groupKey }}
                                </h2>
                                <span class="text-[11px] font-semibold tabular-nums text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ $groupTasks->count() }}
                                </span>
                            </div>

                            <div class="space-y-2">
                                @foreach ($groupTasks as $task)
                                    @php
                                        $isSelected = $selectedInboxTaskId === $task->id;
                                        $isCompleted = $task->isCompleted();
                                        $subtaskCount = $task->subtasks->count();
                                        $completedSubCount = $task->subtasks->where('status', \App\Enums\TaskStatus::Completed)->count();
                                    @endphp
                                    <div
                                        wire:key="inbox-row-{{ $task->id }}"
                                        wire:click="selectInboxTask({{ $task->id }})"
                                        class="group cursor-pointer rounded-xl border p-3 transition {{ $isSelected ? 'bg-[#F5F2FF] dark:bg-[#2A2247] border-[#D4C5FF] dark:border-[#5033A9]' : 'bg-light-surface-subtle/50 dark:bg-dark-surface-subtle/40 border-light-border dark:border-dark-border hover:border-[#D4C5FF] dark:hover:border-[#5033A9]' }}"
                                    >
                                        <div class="flex items-start gap-2.5">
                                            <button
                                                type="button"
                                                wire:click.stop="toggleComplete({{ $task->id }})"
                                                aria-label="{{ $isCompleted ? __('ourtask.tasks.reopen') : __('ourtask.tasks.complete') }}"
                                                class="mt-0.5 w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition {{ $isCompleted ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface hover:border-[#7655D9]' }}"
                                            >
                                                @if ($isCompleted)
                                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                                                    </svg>
                                                @endif
                                            </button>

                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-semibold truncate {{ $isCompleted ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                                    {{ $task->title }}
                                                </p>

                                                <div class="flex flex-wrap items-center gap-2 mt-1.5 text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                                    @if ($task->priority !== \App\Enums\TaskPriority::None)
                                                        @php
                                                            $prioClass = match ($task->priority) {
                                                                \App\Enums\TaskPriority::High => 'bg-[#FFF0F1] text-[#E05260] dark:bg-[#3D1B22] dark:text-[#F48B96]',
                                                                \App\Enums\TaskPriority::Medium => 'bg-[#FFF6E5] text-[#D99016] dark:bg-[#3B2E14] dark:text-[#F6C46A]',
                                                                default => 'bg-[#EDF4FF] text-[#4385E8] dark:bg-[#192D4A] dark:text-[#86B6FF]',
                                                            };
                                                        @endphp
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full font-semibold {{ $prioClass }}">
                                                            {{ __('ourtask.tasks.priorities.' . $task->priority->value) }}
                                                        </span>
                                                    @endif

                                                    @if ($task->due_date)
                                                        <span class="inline-flex items-center gap-1">
                                                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                                <path d="M12.75 12.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM7.5 15.75a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5ZM8.25 17.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM9.75 15.75a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5ZM10.5 17.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM12 15.75a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5ZM12.75 17.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM14.25 15.75a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5ZM15 17.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM16.5 15.75a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5ZM15 12.75a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0ZM16.5 13.5a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z" />
                                                                <path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 0 1 7.5 3v1.5h9V3A.75.75 0 0 1 18 3v1.5h.75a3 3 0 0 1 3 3v11.25a3 3 0 0 1-3 3H5.25a3 3 0 0 1-3-3V7.5a3 3 0 0 1 3-3H6V3a.75.75 0 0 1 .75-.75Zm13.5 9a1.5 1.5 0 0 0-1.5-1.5H5.25a1.5 1.5 0 0 0-1.5 1.5v7.5a1.5 1.5 0 0 0 1.5 1.5h13.5a1.5 1.5 0 0 0 1.5-1.5v-7.5Z" clip-rule="evenodd" />
                                                            </svg>
                                                            <span class="tabular-nums">{{ $task->due_date->format('Y-m-d') }}</span>
                                                        </span>
                                                    @endif

                                                    @if ($subtaskCount > 0)
                                                        <span class="inline-flex items-center gap-1 tabular-nums">
                                                            <svg class="w-3 h-3 text-[#25B987]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                                <path fill-rule="evenodd" d="M2.625 6.75a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Zm4.875 0A.75.75 0 0 1 8.25 6h12a.75.75 0 0 1 0 1.5h-12a.75.75 0 0 1-.75-.75ZM2.625 12a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0ZM7.5 12a.75.75 0 0 1 .75-.75h12a.75.75 0 0 1 0 1.5h-12A.75.75 0 0 1 7.5 12Zm-4.875 5.25a1.125 1.125 0 1 1 2.25 0 1.125 1.125 0 0 1-2.25 0Zm4.875 0a.75.75 0 0 1 .75-.75h12a.75.75 0 0 1 0 1.5h-12a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
                                                            </svg>
                                                            {{ $completedSubCount }}/{{ $subtaskCount }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Right Column: Task Detail Inspector & Subtasks --}}
        <div class="lg:col-span-7 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 shadow-sm min-h-[420px]">
            @if ($selectedInboxTask === null)
                <div class="h-full min-h-[360px] flex flex-col items-center justify-center text-center px-6 space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.478 5.559A1.5 1.5 0 0 1 6.912 4.5H17.09a1.5 1.5 0 0 1 1.433 1.059l1.425 4.65A3.75 3.75 0 0 1 20.25 12v6.75A2.25 2.25 0 0 1 18 21H6a2.25 2.25 0 0 1-2.25-2.25V12c0-.617.1-1.224.303-1.791l1.425-4.65ZM6.912 6 5.66 10.086a2.25 2.25 0 0 1 .59-.086h2.712a1.5 1.5 0 0 1 1.342.83l.516 1.032a.75.75 0 0 0 .67.414h1.02a.75.75 0 0 0 .67-.414l.516-1.033a1.5 1.5 0 0 1 1.342-.829h2.712c.2 0 .398.03.59.086L17.088 6H6.912Z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.inbox.select_prompt_title') }}
                    </h3>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted max-w-md leading-relaxed">
                        {{ __('ourtask.inbox.select_prompt_description') }}
                    </p>
                </div>
            @else
                @php
                    $subtasks = $selectedInboxTask->subtasks;
                    $subTotal = $subtasks->count();
                    $subCompleted = $subtasks->where('status', \App\Enums\TaskStatus::Completed)->count();
                    $subPct = $subTotal > 0 ? (int) round(($subCompleted / $subTotal) * 100) : 0;
                @endphp
                <div wire:key="inbox-inspector-{{ $selectedInboxTask->id }}" class="space-y-5">
                    {{-- Inspector Header & Inline Title --}}
                    <div class="flex items-start gap-3">
                        <button
                            type="button"
                            wire:click="toggleComplete({{ $selectedInboxTask->id }})"
                            class="mt-1.5 w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition {{ $selectedInboxTask->isCompleted() ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border hover:border-[#7655D9]' }}"
                        >
                            @if ($selectedInboxTask->isCompleted())
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                                </svg>
                            @endif
                        </button>

                        <div class="flex-1 min-w-0">
                            <input
                                type="text"
                                wire:model.blur="inspectorTitle"
                                wire:change="saveInboxInspector"
                                class="w-full bg-transparent border-0 border-b border-transparent focus:border-[#7655D9] text-lg font-bold text-light-on-surface dark:text-dark-on-surface focus:ring-0 px-0 py-1"
                            >
                        </div>

                        <button
                            type="button"
                            wire:click="closeInboxInspector"
                            class="p-1.5 rounded-lg text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition"
                            title="{{ __('ourtask.actions.close') }}"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.47 5.47a.75.75 0 0 1 1.06 0L12 10.94l5.47-5.47a.75.75 0 1 1 1.06 1.06L13.06 12l5.47 5.47a.75.75 0 1 1-1.06 1.06L12 13.06l-5.47 5.47a.75.75 0 0 1-1.06-1.06L10.94 12 5.47 6.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </div>

                    {{-- Inline Metadata Fields --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.due_date') }}</span>
                            <input
                                type="date"
                                wire:model.live="inspectorDueDate"
                                wire:change="saveInboxInspector"
                                class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            >
                        </label>

                        <label class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.priority') }}</span>
                            <select
                                wire:model.live="inspectorPriority"
                                wire:change="saveInboxInspector"
                                class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            >
                                @foreach (\App\Enums\TaskPriority::cases() as $priority)
                                    <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.project') }}</span>
                            <select
                                x-ref="inboxProjectSelect"
                                wire:model.live="inspectorProjectId"
                                wire:change="moveInboxTaskToProject"
                                class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            >
                                <option value="">{{ __('ourtask.tasks.inbox_option') }}</option>
                                @foreach ($activeProjects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    {{-- Inline Notes / Description --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.inbox.notes_label') }}
                        </label>
                        <textarea
                            rows="3"
                            wire:model.blur="inspectorDescription"
                            wire:change="saveInboxInspector"
                            placeholder="{{ __('ourtask.tasks.description_placeholder') }}"
                            class="w-full rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-muted dark:placeholder:text-dark-on-surface-muted px-3.5 py-2.5 focus:border-[#7655D9] focus:ring-[#7655D9]"
                        ></textarea>
                    </div>

                    {{-- Subtasks (X/Y) & Green Progress Bar --}}
                    <div class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle/40 dark:bg-dark-surface-subtle/30 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.inbox.subtasks_header', ['completed' => $subCompleted, 'total' => $subTotal]) }}
                            </h4>
                            <span class="text-xs font-semibold tabular-nums text-[#25B987]">
                                {{ $subPct }}%
                            </span>
                        </div>

                        <div class="w-full h-2 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle overflow-hidden">
                            <div class="h-full rounded-full bg-[#25B987] transition-all duration-300" style="width: {{ $subPct }}%"></div>
                        </div>

                        @if ($subTotal > 0)
                            <div class="space-y-1.5">
                                @foreach ($subtasks as $subtask)
                                    @php
                                        $subDone = $subtask->isCompleted();
                                    @endphp
                                    <div wire:key="inbox-subtask-{{ $subtask->id }}" class="flex items-center gap-2.5 rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border px-3 py-2">
                                        <button
                                            type="button"
                                            wire:click="toggleSubtaskComplete({{ $subtask->id }})"
                                            class="w-4 h-4 rounded border flex items-center justify-center shrink-0 transition {{ $subDone ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border hover:border-[#7655D9]' }}"
                                        >
                                            @if ($subDone)
                                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                                                </svg>
                                            @endif
                                        </button>
                                        <span class="flex-1 text-xs {{ $subDone ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                            {{ $subtask->title }}
                                        </span>
                                        <button
                                            type="button"
                                            wire:click="deleteSubtask({{ $subtask->id }})"
                                            class="p-1 rounded text-light-on-surface-muted hover:text-[#E05260] transition"
                                            title="{{ __('ourtask.tasks.delete') }}"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M5.47 5.47a.75.75 0 0 1 1.06 0L12 10.94l5.47-5.47a.75.75 0 1 1 1.06 1.06L13.06 12l5.47 5.47a.75.75 0 1 1-1.06 1.06L12 13.06l-5.47 5.47a.75.75 0 0 1-1.06-1.06L10.94 12 5.47 6.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <form wire:submit="addSubtask({{ $selectedInboxTask->id }})" class="flex items-center gap-2 pt-1">
                            <input
                                type="text"
                                wire:model="subtaskTitles.{{ $selectedInboxTask->id }}"
                                placeholder="{{ __('ourtask.inbox.add_subtask_placeholder') }}"
                                class="flex-1 rounded-xl border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            >
                            <button
                                type="submit"
                                class="px-3 py-2 rounded-xl text-xs font-semibold bg-[#7655D9] text-white hover:opacity-95 transition shrink-0"
                            >
                                {{ __('ourtask.inbox.add_subtask_btn') }}
                            </button>
                        </form>
                    </div>

                    {{-- Bottom Action Bar --}}
                    <div class="flex flex-wrap items-center justify-between gap-2.5 pt-3 border-t border-light-border dark:border-dark-border">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                wire:click="moveToTasksNotice"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface hover:border-[#7655D9] hover:text-[#7655D9] transition"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ __('ourtask.inbox.move_to_tasks') }}</span>
                            </button>

                            <button
                                type="button"
                                @click="$refs.inboxProjectSelect?.focus()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M19.5 21a3 3 0 0 0 3-3v-4.5a3 3 0 0 0-3-3h-15a3 3 0 0 0-3 3V18a3 3 0 0 0 3 3h15ZM1.5 10.146V6a3 3 0 0 1 3-3h5.379a2.25 2.25 0 0 1 1.59.659l2.122 2.121c.14.141.331.22.53.22H19.5a3 3 0 0 1 3 3v1.146A4.483 4.483 0 0 0 19.5 9h-15a4.483 4.483 0 0 0-3 1.146Z" />
                                </svg>
                                <span>{{ __('ourtask.inbox.move_to_project') }}</span>
                            </button>
                        </div>

                        <div class="relative">
                            <button
                                type="button"
                                @click="openOptionsMenu = !openOptionsMenu"
                                @click.outside="openOptionsMenu = false"
                                class="p-2 rounded-xl border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface transition"
                                aria-label="Options"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M4.5 12a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Zm6 0a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Zm6 0a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div
                                x-cloak
                                x-show="openOptionsMenu"
                                x-transition
                                class="absolute right-0 bottom-11 w-36 rounded-xl border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface shadow-lg py-1 z-20"
                            >
                                <button
                                    type="button"
                                    wire:click="deleteTask({{ $selectedInboxTask->id }})"
                                    @click="openOptionsMenu = false"
                                    class="w-full text-left px-3 py-2 text-xs font-semibold text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] flex items-center gap-2 transition"
                                >
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M16.5 4.478v.227a48.816 48.816 0 0 1 3.878.512.75.75 0 1 1-.256 1.478l-.209-.035-1.005 13.07a3 3 0 0 1-2.991 2.77H8.084a3 3 0 0 1-2.991-2.77L4.087 6.66l-.209.035a.75.75 0 0 1-.256-1.478A48.567 48.567 0 0 1 7.5 4.705v-.227c0-1.564 1.213-2.9 2.816-2.951a52.662 52.662 0 0 1 3.369 0c1.603.051 2.815 1.387 2.815 2.951Zm-6.136-1.452a51.196 51.196 0 0 1 3.273 0C14.39 3.05 15 3.684 15 4.478v.113a49.488 49.488 0 0 0-6 0v-.113c0-.794.609-1.428 1.364-1.452Zm-.355 5.945a.75.75 0 1 0-1.5.058l.347 9a.75.75 0 1 0 1.499-.058l-.346-9Zm5.48.058a.75.75 0 1 0-1.498-.058l-.347 9a.75.75 0 0 0 1.5.058l.345-9Z" clip-rule="evenodd" />
                                    </svg>
                                    <span>{{ __('ourtask.tasks.delete') }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
