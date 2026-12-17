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
    $priorityBadgeStyles = [
        'high' => 'bg-[#FFF0F1] dark:bg-[#3D1B22] text-[#E05260]',
        'medium' => 'bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D9901A]',
        'low' => 'bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]',
        'none' => 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted',
    ];
@endphp

<div
    x-data="{ openOptionsMenu: false }"
    @keydown.window.ctrl.k.prevent="$refs.inboxSearch?.focus()"
    @keydown.window.meta.k.prevent="$refs.inboxSearch?.focus()"
    class="flex flex-col gap-5"
>
    {{-- Header, Search & Quick Add --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#7655D9] to-[#8C68F2] text-white flex items-center justify-center shadow-sm shadow-[#7655D9]/25 shrink-0">
                <x-icon name="inbox" class="w-5 h-5" />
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
                wire:click="openQuickAdd"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M12 3.75a.75.75 0 0 1 .75.75v6.75h6.75a.75.75 0 0 1 0 1.5h-6.75v6.75a.75.75 0 0 1-1.5 0v-6.75H4.5a.75.75 0 0 1 0-1.5h6.75V4.5a.75.75 0 0 1 .75-.75Z" clip-rule="evenodd" />
                </svg>
                <span>{{ __('ourtask.inbox.quick_add') }}</span>
            </button>
        </div>
    </div>

    {{-- Filter Tabs, Priority Filter & Sort Bar --}}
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

        <div class="flex flex-wrap items-center gap-2.5">
            <label class="inline-flex items-center gap-1.5 text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                <span class="font-medium">{{ __('ourtask.tasks.priority') }}:</span>
                <div class="relative">
                    <select
                        wire:model.live="priorityFilter"
                        class="appearance-none rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs font-medium text-light-on-surface dark:text-dark-on-surface pl-3.5 pr-8 py-1.5 min-w-[110px] focus:border-[#7655D9] focus:ring-[#7655D9]"
                    >
                        <option value="">{{ __('ourtask.inbox.filters.all') }}</option>
                        @foreach (\App\Enums\TaskPriority::cases() as $priority)
                            <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                        @endforeach
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-light-on-surface-muted dark:text-dark-on-surface-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </div>
            </label>

            <label class="inline-flex items-center gap-1.5 text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                <span class="font-medium">{{ __('ourtask.inbox.sort_label') }}</span>
                <div class="relative">
                    <select
                        wire:model.live="inboxSort"
                        class="appearance-none rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs font-medium text-light-on-surface dark:text-dark-on-surface pl-3.5 pr-8 py-1.5 min-w-[110px] focus:border-[#7655D9] focus:ring-[#7655D9]"
                    >
                        <option value="newest">{{ __('ourtask.inbox.sort.newest') }}</option>
                        <option value="oldest">{{ __('ourtask.inbox.sort.oldest') }}</option>
                        <option value="priority">{{ __('ourtask.inbox.sort.priority') }}</option>
                        <option value="due_date">{{ __('ourtask.inbox.sort.due_date') }}</option>
                    </select>
                    <svg class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-light-on-surface-muted dark:text-dark-on-surface-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </div>
            </label>
        </div>
    </div>

    {{-- Split-View 2-Column Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Left Column: Grouped Inbox Item List --}}
        <div class="lg:col-span-5 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 shadow-sm space-y-4">
            @if ($inboxGroups->isEmpty())
                <div class="py-12 px-4 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center">
                        <x-icon name="inbox" class="w-6 h-6" />
                    </div>
                    <h3 class="text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.inbox.empty_title') }}
                    </h3>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted max-w-xs mx-auto leading-relaxed">
                        {{ __('ourtask.inbox.empty_description') }}
                    </p>
                </div>
            @else
                <div class="space-y-5 max-h-[620px] overflow-y-auto pr-1">
                    @foreach ($inboxGroups as $groupKey => $groupItems)
                        <div class="space-y-2">
                            <div class="flex items-center justify-between px-1">
                                <h2 class="text-xs font-bold uppercase tracking-wider text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ $groupLabels[$groupKey] ?? $groupKey }}
                                </h2>
                                <span class="text-[11px] font-semibold tabular-nums text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ $groupItems->count() }}
                                </span>
                            </div>

                            <div class="space-y-2">
                                @foreach ($groupItems as $item)
                                    @php
                                        $isSelected = $selectedItemId === $item->id;
                                        $draftSubtasks = is_array($item->subtasks) ? $item->subtasks : [];
                                        $subtaskCount = count($draftSubtasks);
                                        $completedSubCount = collect($draftSubtasks)->where('is_completed', true)->count();
                                        $labels = is_array($item->labels) ? $item->labels : [];
                                    @endphp
                                    <div
                                        wire:key="inbox-row-{{ $item->id }}"
                                        wire:click="selectItem({{ $item->id }})"
                                        class="group cursor-pointer rounded-xl border p-3 transition {{ $isSelected ? 'bg-[#F5F2FF] dark:bg-[#2A2247] border-[#D4C5FF] dark:border-[#5033A9]' : 'bg-light-surface-subtle/50 dark:bg-dark-surface-subtle/40 border-light-border dark:border-dark-border hover:border-[#D4C5FF] dark:hover:border-[#5033A9]' }}"
                                    >
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <p class="text-sm font-semibold truncate {{ $item->isProcessed() ? 'text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                                        {{ $item->title }}
                                                    </p>
                                                </div>

                                                @if ($item->description)
                                                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted truncate mt-0.5">
                                                        {{ $item->description }}
                                                    </p>
                                                @endif

                                                <div class="flex flex-wrap items-center gap-1.5 mt-2">
                                                    @if ($item->isProcessed())
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]">
                                                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                                <path fill-rule="evenodd" d="M19.902 4.098a3.75 3.75 0 0 0-5.304 0l-4.5 4.5a3.75 3.75 0 0 0 1.035 6.037.75.75 0 0 1-.646 1.353 5.25 5.25 0 0 1-1.449-8.45l4.5-4.5a5.25 5.25 0 1 1 7.424 7.424l-1.757 1.757a.75.75 0 1 1-1.06-1.06l1.757-1.757a3.75 3.75 0 0 0 0-5.304Zm-7.389 4.267a.75.75 0 0 1 1-.353 5.25 5.25 0 0 1 1.449 8.45l-4.5 4.5a5.25 5.25 0 1 1-7.424-7.424l1.757-1.757a.75.75 0 1 1 1.06 1.06l-1.757 1.757a3.75 3.75 0 1 0 5.304 5.304l4.5-4.5a3.75 3.75 0 0 0-1.035-6.037.75.75 0 0 1-.354-1Z" clip-rule="evenodd" />
                                                            </svg>
                                                            <span>{{ __('ourtask.inbox.filters.processed') }}</span>
                                                        </span>
                                                    @elseif ($item->isArchived())
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                                            {{ __('ourtask.inbox.filters.archived') }}
                                                        </span>
                                                    @endif

                                                    @if ($item->priority->value !== 'none')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $priorityBadgeStyles[$item->priority->value] ?? $priorityBadgeStyles['none'] }}">
                                                            {{ __('ourtask.tasks.priorities.' . $item->priority->value) }}
                                                        </span>
                                                    @endif

                                                    @if ($item->due_date)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                                            {{ $item->due_date->format('d M') }}
                                                        </span>
                                                    @endif

                                                    @if ($subtaskCount > 0)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold tabular-nums bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                                            {{ $completedSubCount }}/{{ $subtaskCount }}
                                                        </span>
                                                    @endif

                                                    @foreach (array_slice($labels, 0, 2) as $label)
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                                                            #{{ $label }}
                                                        </span>
                                                    @endforeach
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

        {{-- Right Column: Detail Inspector --}}
        <div class="lg:col-span-7 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 shadow-sm min-h-[440px]">
            @if ($selectedItem === null)
                <div class="h-full min-h-[380px] flex flex-col items-center justify-center text-center px-6 space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center">
                        <x-icon name="inbox" class="w-7 h-7" />
                    </div>
                    <h3 class="text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.inbox.select_prompt_title') }}
                    </h3>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted max-w-md leading-relaxed">
                        {{ __('ourtask.inbox.select_prompt_description') }}
                    </p>
                </div>
            @else
                <div wire:key="inbox-inspector-{{ $selectedItem->id }}" class="space-y-5">
                    @if ($selectedItem->isConverted())
                        {{-- Processed / Converted Read-Only History View --}}
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
                                    </svg>
                                    <span>{{ __('ourtask.inbox.converted_badge') }}</span>
                                </span>
                                <h2 class="text-lg font-bold text-light-on-surface dark:text-dark-on-surface mt-2">
                                    {{ $selectedItem->title }}
                                </h2>
                            </div>
                            <button
                                type="button"
                                wire:click="closeInspector"
                                class="p-1.5 rounded-lg text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition"
                                title="{{ __('ourtask.actions.close') }}"
                            >
                                <x-icon name="close" class="w-4 h-4" />
                            </button>
                        </div>

                        <div class="rounded-2xl border border-[#BFEAD9] dark:border-[#215241] bg-[#F2FCF8] dark:bg-[#132922] p-4 space-y-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#25B987]">
                                {{ __('ourtask.inbox.conversion_history_title') }}
                            </h3>
                            <p class="text-sm text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.inbox.conversion_history_desc') }}
                            </p>
                            @if ($selectedItem->converted_at)
                                <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                                    {{ __('ourtask.inbox.converted_at_label', ['time' => $selectedItem->converted_at->format('d M Y H:i')]) }}
                                </p>
                            @endif

                            @if ($selectedItem->convertedTask)
                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <a
                                        href="{{ route('tasks.show', $selectedItem->convertedTask) }}"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#25B987] text-white hover:opacity-95 transition"
                                    >
                                        <span>{{ __('ourtask.inbox.view_converted_task') }}</span>
                                    </a>
                                    @if ($selectedItem->convertedTask->project)
                                        <a
                                            href="{{ route('projects.show', $selectedItem->convertedTask->project) }}"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:border-[#7655D9] transition"
                                        >
                                            <span>{{ $selectedItem->convertedTask->project->name }}</span>
                                        </a>
                                    @endif
                                </div>
                            @else
                                <p class="text-xs italic text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ __('ourtask.inbox.converted_task_deleted_note') }}
                                </p>
                            @endif
                        </div>

                        @if ($selectedItem->description || $selectedItem->notes)
                            <div class="space-y-2 text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                @if ($selectedItem->description)
                                    <p>{{ $selectedItem->description }}</p>
                                @endif
                                @if ($selectedItem->notes)
                                    <p class="whitespace-pre-line text-xs">{{ $selectedItem->notes }}</p>
                                @endif
                            </div>
                        @endif
                    @else
                        {{-- Unprocessed / Editable Draft Inspector --}}
                        <div class="flex items-start gap-3">
                            <div class="flex-1 min-w-0">
                                <input
                                    type="text"
                                    wire:model.blur="inspectorTitle"
                                    wire:change="saveInspector"
                                    class="w-full bg-transparent border-0 border-b border-transparent focus:border-[#7655D9] text-lg font-bold text-light-on-surface dark:text-dark-on-surface focus:ring-0 px-0 py-1"
                                >
                            </div>
                            <button
                                type="button"
                                wire:click="closeInspector"
                                class="p-1.5 rounded-lg text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition"
                                title="{{ __('ourtask.actions.close') }}"
                            >
                                <x-icon name="close" class="w-4 h-4" />
                            </button>
                        </div>

                        {{-- Inline Description --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ __('ourtask.inbox.description_label') }}
                            </label>
                            <textarea
                                rows="2"
                                wire:model.blur="inspectorDescription"
                                wire:change="saveInspector"
                                placeholder="{{ __('ourtask.tasks.description_placeholder') }}"
                                class="w-full rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-muted dark:placeholder:text-dark-on-surface-muted px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            ></textarea>
                        </div>

                        {{-- Due Date & Priority --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex flex-col gap-1 text-xs">
                                <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.due_date') }}</span>
                                <input
                                    type="date"
                                    wire:model.live="inspectorDueDate"
                                    wire:change="saveInspector"
                                    class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                                >
                            </label>

                            <label class="flex flex-col gap-1 text-xs">
                                <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.priority') }}</span>
                                <select
                                    wire:model.live="inspectorPriority"
                                    wire:change="saveInspector"
                                    class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                                >
                                    @foreach (\App\Enums\TaskPriority::cases() as $priority)
                                        <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>

                        {{-- Labels / Tags --}}
                        <div class="space-y-2">
                            <span class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ __('ourtask.inbox.labels_label') }}
                            </span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach ($inspectorLabels as $labelIdx => $label)
                                    <span wire:key="inbox-label-{{ $labelIdx }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                                        <span>#{{ $label }}</span>
                                        <button type="button" wire:click="removeLabel({{ $labelIdx }})" class="hover:text-[#E05260] transition" aria-label="Remove label">&times;</button>
                                    </span>
                                @endforeach
                            </div>
                            <form wire:submit="addLabel" class="flex items-center gap-2">
                                <input
                                    type="text"
                                    wire:model="newLabelInput"
                                    placeholder="{{ __('ourtask.inbox.add_label_placeholder') }}"
                                    class="flex-1 rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-1.5 focus:border-[#7655D9] focus:ring-[#7655D9]"
                                >
                                <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition">
                                    {{ __('ourtask.inbox.add_label_btn') }}
                                </button>
                            </form>
                        </div>

                        {{-- Notes --}}
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ __('ourtask.inbox.notes_label') }}
                            </label>
                            <textarea
                                rows="3"
                                wire:model.blur="inspectorNotes"
                                wire:change="saveInspector"
                                placeholder="{{ __('ourtask.inbox.notes_placeholder') }}"
                                class="w-full rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-muted dark:placeholder:text-dark-on-surface-muted px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            ></textarea>
                        </div>

                        {{-- Draft Subtasks & Green Progress Bar --}}
                        @php
                            $subTotal = count($inspectorSubtasks);
                            $subCompleted = collect($inspectorSubtasks)->where('is_completed', true)->count();
                            $subPct = $subTotal > 0 ? (int) round(($subCompleted / $subTotal) * 100) : 0;
                        @endphp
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
                                    @foreach ($inspectorSubtasks as $subIdx => $subtask)
                                        @php $subDone = (bool) ($subtask['is_completed'] ?? false); @endphp
                                        <div wire:key="inbox-draft-subtask-{{ $subIdx }}" class="flex items-center gap-2.5 rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border px-3 py-2">
                                            <button
                                                type="button"
                                                wire:click="toggleDraftSubtask({{ $subIdx }})"
                                                class="w-4 h-4 rounded border flex items-center justify-center shrink-0 transition {{ $subDone ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border hover:border-[#7655D9]' }}"
                                            >
                                                @if ($subDone)
                                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M19.916 4.626a.75.75 0 0 1 .208 1.04l-9 13.5a.75.75 0 0 1-1.154.114l-6-6a.75.75 0 0 1 1.06-1.06l5.353 5.353 8.493-12.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                                                    </svg>
                                                @endif
                                            </button>
                                            <span class="flex-1 text-xs {{ $subDone ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                                {{ $subtask['title'] ?? '' }}
                                            </span>
                                            <button
                                                type="button"
                                                wire:click="removeDraftSubtask({{ $subIdx }})"
                                                class="p-1 rounded text-light-on-surface-muted hover:text-[#E05260] transition"
                                                title="{{ __('ourtask.tasks.delete') }}"
                                            >
                                                <x-icon name="close" class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <form wire:submit="addDraftSubtask" class="flex items-center gap-2 pt-1">
                                <input
                                    type="text"
                                    wire:model="newSubtaskTitle"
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

                        {{-- Conversion Actions (Only shown when not yet converted) --}}
                        <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-light-border dark:border-dark-border">
                            <button
                                type="button"
                                wire:click="moveToTasks"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm hover:opacity-95 transition"
                            >
                                <span>{{ __('ourtask.inbox.move_to_tasks') }}</span>
                            </button>

                            <div class="flex items-center gap-1.5">
                                <select
                                    wire:model="targetProjectId"
                                    aria-label="{{ __('ourtask.inbox.move_to_project') }}"
                                    class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-2.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                                >
                                    <option value="">{{ __('ourtask.inbox.select_project_placeholder') }}</option>
                                    @foreach ($activeProjects as $project)
                                        <option value="{{ $project->id }}">{{ $project->name }}</option>
                                    @endforeach
                                </select>
                                <button
                                    type="button"
                                    wire:click="moveToProject"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition"
                                >
                                    <span>{{ __('ourtask.inbox.move_to_project') }}</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    {{-- Archive / Restore & Delete Bar --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                        <div class="flex items-center gap-2">
                            @if ($selectedItem->isArchived())
                                <button
                                    type="button"
                                    wire:click="restoreItem({{ $selectedItem->id }})"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface hover:border-[#25B987] hover:text-[#25B987] transition"
                                >
                                    <span>{{ __('ourtask.inbox.restore') }}</span>
                                </button>
                            @else
                                <button
                                    type="button"
                                    wire:click="archiveItem({{ $selectedItem->id }})"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface transition"
                                >
                                    <span>{{ __('ourtask.inbox.archive') }}</span>
                                </button>
                            @endif
                        </div>

                        <button
                            type="button"
                            wire:click="deleteItem({{ $selectedItem->id }})"
                            wire:confirm="{{ __('ourtask.inbox.delete_confirm') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] transition"
                        >
                            <span>{{ __('ourtask.tasks.delete') }}</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Quick Add Inbox Item Modal --}}
    @if ($showQuickAddModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="quick-add-inbox-title">
            <div class="w-full max-w-lg rounded-2xl border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h2 id="quick-add-inbox-title" class="text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.inbox.quick_add_modal_title') }}
                    </h2>
                    <button type="button" wire:click="closeQuickAdd" class="p-1.5 rounded-lg text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>

                <form wire:submit="createQuickItem" class="space-y-4">
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.tasks.title_label') }}
                        </label>
                        <input
                            type="text"
                            wire:model="quickTitle"
                            autofocus
                            placeholder="{{ __('ourtask.inbox.quick_title_placeholder') }}"
                            class="w-full rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                        >
                        @error('quickTitle')
                            <p class="text-xs text-[#E05260]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            {{ __('ourtask.inbox.description_label') }}
                        </label>
                        <textarea
                            rows="2"
                            wire:model="quickDescription"
                            placeholder="{{ __('ourtask.tasks.description_placeholder') }}"
                            class="w-full rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                        ></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.due_date') }}</span>
                            <input
                                type="date"
                                wire:model="quickDueDate"
                                class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            >
                        </label>

                        <label class="flex flex-col gap-1 text-xs">
                            <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.priority') }}</span>
                            <select
                                wire:model="quickPriority"
                                class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            >
                                @foreach (\App\Enums\TaskPriority::cases() as $priority)
                                    <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeQuickAdd" class="px-4 py-2 rounded-xl text-xs font-semibold border border-light-border dark:border-dark-border text-light-on-surface-muted hover:text-light-on-surface transition">
                            {{ __('ourtask.actions.cancel') }}
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm hover:opacity-95 transition">
                            {{ __('ourtask.inbox.capture_submit') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
