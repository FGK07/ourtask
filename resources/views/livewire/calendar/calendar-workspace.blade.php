@php
    $pillBase = 'inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-xs rounded-lg font-label text-label-md transition-colors duration-state-change';
    $pillActive = 'btn-primary-gradient';
    $pillIdle = 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface';
@endphp

<div class="flex flex-col gap-gutter-2xl">
    <!-- Header & Date Controls -->
    <section class="flex flex-col gap-gutter-lg">
        <div class="flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex flex-col gap-gutter-xs">
                <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.calendar.title') }}
                </h1>
                <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.calendar.subtitle') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-gutter-sm">
                <button type="button"
                        wire:click="goToday"
                        class="px-gutter-md py-gutter-sm rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle font-label text-label-md">
                    {{ __('ourtask.nav.today') }}
                </button>

                <div class="inline-flex items-center gap-1">
                    <button type="button" wire:click="previousPeriod" aria-label="Previous"
                            class="w-9 h-9 rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border flex items-center justify-center text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="arrow_back" class="w-4 h-4" />
                    </button>
                    <button type="button" wire:click="nextPeriod" aria-label="Next"
                            class="w-9 h-9 rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border flex items-center justify-center text-light-on-surface-muted hover:text-light-on-surface rotate-180">
                        <x-icon name="arrow_back" class="w-4 h-4" />
                    </button>
                </div>

                <button type="button"
                        wire:click="openAddModal"
                        class="inline-flex items-center gap-gutter-sm h-10 px-gutter-lg rounded-lg btn-primary-gradient font-label text-label-lg shrink-0">
                    <x-icon name="add" class="w-4 h-4" />
                    <span>{{ __('ourtask.calendar.add_task') }}</span>
                </button>
            </div>
        </div>

        <!-- View Switcher & Category Filter Row -->
        <div class="flex flex-wrap items-center justify-between gap-gutter-md">
            <div class="flex items-center gap-gutter-xs" role="tablist" aria-label="Calendar views">
                <button type="button" wire:click="setViewMode('day')" role="tab" aria-selected="{{ $viewMode === 'day' ? 'true' : 'false' }}"
                        class="{{ $pillBase }} {{ $viewMode === 'day' ? $pillActive : $pillIdle }}">
                    {{ __('ourtask.calendar.view_day') }}
                </button>
                <button type="button" wire:click="setViewMode('week')" role="tab" aria-selected="{{ $viewMode === 'week' ? 'true' : 'false' }}"
                        class="{{ $pillBase }} {{ $viewMode === 'week' ? $pillActive : $pillIdle }}">
                    {{ __('ourtask.calendar.view_week') }}
                </button>
                <button type="button" wire:click="setViewMode('month')" role="tab" aria-selected="{{ $viewMode === 'month' ? 'true' : 'false' }}"
                        class="{{ $pillBase }} {{ $viewMode === 'month' ? $pillActive : $pillIdle }}">
                    {{ __('ourtask.calendar.view_month') }}
                </button>
                <button type="button" wire:click="setViewMode('agenda')" role="tab" aria-selected="{{ $viewMode === 'agenda' ? 'true' : 'false' }}"
                        class="{{ $pillBase }} {{ $viewMode === 'agenda' ? $pillActive : $pillIdle }}">
                    {{ __('ourtask.calendar.view_agenda') }}
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-gutter-xs" role="group" aria-label="Category filters">
                <button type="button" wire:click="setCategory('all')"
                        class="{{ $pillBase }} {{ $category === 'all' ? $pillActive : $pillIdle }}">
                    {{ __('ourtask.calendar.filter_all') }}
                </button>
                <button type="button" wire:click="setCategory('tasks')"
                        class="{{ $pillBase }} {{ $category === 'tasks' ? $pillActive : $pillIdle }}">
                    <x-icon name="check_box" class="w-3.5 h-3.5 {{ $category === 'tasks' ? 'text-white' : 'text-brand-purple' }}" />
                    <span>{{ __('ourtask.calendar.filter_tasks') }}</span>
                </button>
                <button type="button" wire:click="setCategory('projects')"
                        class="{{ $pillBase }} {{ $category === 'projects' ? $pillActive : $pillIdle }}">
                    <x-icon name="layers" class="w-3.5 h-3.5 {{ $category === 'projects' ? 'text-white' : 'text-warning-text' }}" />
                    <span>{{ __('ourtask.calendar.filter_projects') }}</span>
                </button>
                <button type="button" wire:click="setCategory('habits')"
                        class="{{ $pillBase }} {{ $category === 'habits' ? $pillActive : $pillIdle }}">
                    <x-icon name="local_fire_department" class="w-3.5 h-3.5 {{ $category === 'habits' ? 'text-white' : 'text-accent-emerald' }}" />
                    <span>{{ __('ourtask.calendar.filter_habits') }}</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Main 2-Column Asymmetric Grid -->
    <div wire:loading.class="opacity-70"
         wire:target="setViewMode,setCategory,goToday,previousPeriod,nextPeriod,selectDate"
         class="grid grid-cols-1 lg:grid-cols-12 gap-gutter-xl items-start transition-opacity duration-state-change">

        <!-- Left Schedule Grid Card (8 cols) -->
        <section class="lg:col-span-8 bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-lg flex flex-col gap-gutter-lg overflow-x-auto">
            <header class="flex items-center justify-between">
                <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface tabular-nums">
                    {{ $viewMode === 'month' ? $miniMonthLabel : ($viewMode === 'day' || $viewMode === 'agenda' ? $selectedLabel : $weekRangeLabel) }}
                </h2>
            </header>

            @if($viewMode === 'week')
                <div class="w-full min-w-[640px] flex flex-col">
                    <!-- Day Header Row -->
                    <div class="grid grid-cols-[56px_repeat(7,minmax(0,1fr))] border-b border-light-border dark:border-dark-border pb-gutter-sm">
                        <span></span>
                        @foreach($weekDays as $dayCol)
                            <button type="button"
                                    wire:click="selectDate('{{ $dayCol['date'] }}')"
                                    class="flex flex-col items-center gap-gutter-xs py-gutter-xs rounded-t-xl transition-colors {{ $dayCol['isSelected'] ? 'bg-light-lavender-card dark:bg-dark-lavender-card' : 'hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle' }}">
                                <span class="font-label text-label-sm {{ $dayCol['isToday'] || $dayCol['isSelected'] ? 'text-brand-purple dark:text-dark-primary' : 'text-light-on-surface-muted' }}">
                                    {{ $dayCol['dayName'] }}
                                </span>
                                <span class="w-7 h-7 rounded-full flex items-center justify-center font-label text-label-md tabular-nums {{ $dayCol['isToday'] ? 'btn-primary-gradient' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                    {{ $dayCol['dayNum'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <!-- Time Slot Rows -->
                    @foreach(['morning' => '07:00', 'midday' => '09:00', 'afternoon' => '14:00'] as $slotKey => $slotLabel)
                        <div class="grid grid-cols-[56px_repeat(7,minmax(0,1fr))] items-start min-h-[72px] py-gutter-sm gap-gutter-xs border-b border-light-border/60 dark:border-dark-border/60 last:border-b-0">
                            <span class="font-label text-label-sm text-light-on-surface-muted tabular-nums pt-1">{{ $slotLabel }}</span>
                            @foreach($weekDays as $dayCol)
                                <div class="flex flex-col gap-1 min-w-0">
                                    @foreach(collect($dayCol['items'])->where('slot', $slotKey) as $item)
                                        @if($item['kind'] === 'habit')
                                            <button type="button"
                                                    wire:click="checkInHabit({{ $item['id'] }})"
                                                    class="text-left rounded-lg bg-light-mint-card dark:bg-dark-mint-card border-l-4 border-accent-emerald px-1.5 py-1 flex flex-col hover:opacity-90">
                                                <span class="font-label text-[11px] text-light-on-surface dark:text-dark-on-surface leading-tight truncate {{ $item['done'] ? 'line-through opacity-70' : '' }}">{{ $item['title'] }}</span>
                                                <span class="font-body text-[10px] text-light-on-surface-muted tabular-nums">{{ $item['time'] }}</span>
                                            </button>
                                        @elseif($item['kind'] === 'task')
                                            <button type="button"
                                                    wire:click="toggleTask({{ $item['id'] }})"
                                                    class="text-left rounded-lg bg-purple-50 dark:bg-dark-lavender-card border-l-4 border-brand-purple px-1.5 py-1 flex flex-col hover:opacity-90">
                                                <span class="font-label text-[11px] text-light-on-surface dark:text-dark-on-surface leading-tight truncate {{ $item['done'] ? 'line-through opacity-70' : '' }}">{{ $item['title'] }}</span>
                                                <span class="font-body text-[10px] text-light-on-surface-muted tabular-nums">{{ $item['time'] }}</span>
                                            </button>
                                        @else
                                            <a href="{{ route('projects.show', $item['id']) }}"
                                               class="rounded-lg bg-warning-bg border-l-4 border-warning-text px-1.5 py-1 flex flex-col hover:opacity-90">
                                                <span class="font-label text-[11px] text-light-on-surface leading-tight truncate">{{ $item['title'] }}</span>
                                                <span class="font-body text-[10px] text-light-on-surface-muted tabular-nums">{{ $item['time'] }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @elseif($viewMode === 'month')
                <div class="grid grid-cols-7 gap-gutter-xs">
                    @foreach([1, 2, 3, 4, 5, 6, 7] as $dayIdx)
                        <div class="text-center font-label text-label-sm text-light-on-surface-muted py-1">{{ __('ourtask.habits.days.' . $dayIdx) }}</div>
                    @endforeach
                    @foreach($miniCells as $cell)
                        @if($cell['day'] === null)
                            <div class="min-h-[72px] rounded-lg bg-light-surface-subtle/40 dark:bg-dark-surface-subtle/20"></div>
                        @else
                            <button type="button"
                                    wire:click="selectDate('{{ $cell['date'] }}')"
                                    class="min-h-[72px] rounded-lg border p-1.5 flex flex-col items-start gap-1 text-left transition-colors {{ $cell['isSelected'] ? 'border-brand-purple bg-light-lavender-card/50 dark:bg-dark-lavender-card/40' : 'border-light-border dark:border-dark-border hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle' }}">
                                <span class="w-6 h-6 rounded-full flex items-center justify-center font-label text-label-sm tabular-nums {{ $cell['isToday'] ? 'btn-primary-gradient' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                    {{ $cell['day'] }}
                                </span>
                                @if(!empty($cell['items']))
                                    <span class="font-label text-[10px] text-brand-purple dark:text-dark-primary tabular-nums">
                                        {{ count($cell['items']) }} {{ __('ourtask.calendar.total') }}
                                    </span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                </div>
            @else
                <!-- Day / Agenda View -->
                @if(empty($agendaItems))
                    <x-empty-state icon="calendar_today" :message="__('ourtask.calendar.no_agenda')" />
                @else
                    <div class="flex flex-col gap-gutter-sm">
                        @foreach($agendaItems as $item)
                            <div class="flex items-center justify-between gap-gutter-md p-gutter-md rounded-xl border border-light-border dark:border-dark-border">
                                <div class="flex items-center gap-gutter-md min-w-0">
                                    @if($item['kind'] === 'task')
                                        <button type="button" wire:click="toggleTask({{ $item['id'] }})"
                                                class="w-5 h-5 rounded-sm border flex items-center justify-center shrink-0 {{ $item['done'] ? 'bg-accent-emerald border-accent-emerald text-white' : 'border-brand-purple' }}">
                                            @if($item['done'])<x-icon name="check" class="w-3.5 h-3.5" />@endif
                                        </button>
                                    @elseif($item['kind'] === 'habit')
                                        <button type="button" wire:click="checkInHabit({{ $item['id'] }})"
                                                class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 {{ $item['done'] ? 'bg-accent-emerald text-white' : 'border-2 border-accent-emerald' }}">
                                            @if($item['done'])<x-icon name="check" class="w-3.5 h-3.5" />@endif
                                        </button>
                                    @else
                                        <x-icon name="layers" class="w-5 h-5 text-warning-text shrink-0" />
                                    @endif
                                    <span class="font-label text-label-lg truncate {{ $item['done'] ? 'line-through text-light-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                        {{ $item['title'] }}
                                    </span>
                                </div>
                                <span class="font-body text-body-sm text-light-on-surface-muted tabular-nums shrink-0">{{ $item['time'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </section>

        <!-- Right Stacked Widgets (4 cols) -->
        <div class="lg:col-span-4 flex flex-col gap-gutter-xl">
            <!-- Widget 1: Mini Month Calendar -->
            <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-xl flex flex-col gap-gutter-md">
                <header class="flex items-center justify-between">
                    <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ $miniMonthLabel }}</h2>
                    <div class="flex items-center gap-gutter-xs">
                        <button type="button" wire:click="previousMiniMonth" aria-label="Previous month" class="w-7 h-7 rounded-lg hover:bg-light-surface-subtle flex items-center justify-center text-light-on-surface-muted">
                            <x-icon name="arrow_back" class="w-4 h-4" />
                        </button>
                        <button type="button" wire:click="nextMiniMonth" aria-label="Next month" class="w-7 h-7 rounded-lg hover:bg-light-surface-subtle flex items-center justify-center text-light-on-surface-muted rotate-180">
                            <x-icon name="arrow_back" class="w-4 h-4" />
                        </button>
                    </div>
                </header>

                <div class="grid grid-cols-7 gap-gutter-xs text-center">
                    @foreach([1, 2, 3, 4, 5, 6, 7] as $dayIdx)
                        <span class="font-label text-label-sm text-light-on-surface-muted">{{ __('ourtask.habits.days.' . $dayIdx) }}</span>
                    @endforeach

                    @foreach($miniCells as $cell)
                        @if($cell['day'] === null)
                            <span></span>
                        @else
                            <button type="button"
                                    wire:click="selectDate('{{ $cell['date'] }}')"
                                    class="flex flex-col items-center py-0.5 rounded-lg hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                <span class="w-7 h-7 rounded-full flex items-center justify-center font-label text-label-sm tabular-nums {{ $cell['isSelected'] ? 'btn-primary-gradient' : ($cell['isToday'] ? 'bg-light-lavender-card text-brand-purple font-semibold' : 'text-light-on-surface dark:text-dark-on-surface') }}">
                                    {{ $cell['day'] }}
                                </span>
                                @if($cell['hasTask'] || $cell['hasHabit'])
                                    <span class="w-1 h-1 rounded-full mt-0.5 {{ $cell['hasTask'] ? 'bg-brand-purple' : 'bg-accent-emerald' }}"></span>
                                @endif
                            </button>
                        @endif
                    @endforeach
                </div>
            </article>

            <!-- Widget 2: Today's Agenda -->
            <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-xl flex flex-col gap-gutter-md">
                <header class="flex items-center justify-between gap-2">
                    <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.calendar.todays_agenda') }}</h2>
                    <span class="font-body text-body-sm text-light-on-surface-muted tabular-nums">{{ $selectedLabel }}</span>
                </header>

                @if(empty($agendaItems))
                    <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ __('ourtask.calendar.no_agenda') }}
                    </p>
                @else
                    <div class="flex flex-col gap-gutter-md">
                        @foreach($agendaItems as $item)
                            <div class="flex items-center justify-between gap-gutter-sm">
                                <div class="flex items-center gap-gutter-md min-w-0">
                                    @if($item['kind'] === 'task')
                                        <button type="button" wire:click="toggleTask({{ $item['id'] }})"
                                                class="w-5 h-5 rounded-sm border flex items-center justify-center shrink-0 {{ $item['done'] ? 'bg-accent-emerald border-accent-emerald text-white' : 'border-brand-purple' }}">
                                            @if($item['done'])<x-icon name="check" class="w-3.5 h-3.5" />@endif
                                        </button>
                                    @elseif($item['kind'] === 'habit')
                                        <button type="button" wire:click="checkInHabit({{ $item['id'] }})"
                                                class="w-5 h-5 rounded-sm flex items-center justify-center shrink-0 {{ $item['done'] ? 'bg-accent-emerald text-white' : 'border border-accent-emerald' }}">
                                            @if($item['done'])<x-icon name="check" class="w-3.5 h-3.5" />@endif
                                        </button>
                                    @else
                                        <x-icon name="layers" class="w-5 h-5 text-warning-text shrink-0" />
                                    @endif
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-label text-label-md truncate {{ $item['done'] ? 'line-through text-light-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                            {{ $item['title'] }}
                                        </span>
                                        <span class="font-body text-label-sm text-light-on-surface-muted tabular-nums">{{ $item['time'] }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>

            <!-- Widget 3: Calendar Insights -->
            <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-gutter-xl flex flex-col gap-gutter-md">
                <header class="flex items-center gap-gutter-sm">
                    <x-icon name="bar_chart" class="w-4 h-4 text-brand-purple" />
                    <h2 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.calendar.insights') }}</h2>
                </header>

                <div class="grid grid-cols-4 gap-gutter-xs">
                    <div class="rounded-xl bg-light-lavender-card dark:bg-dark-lavender-card p-gutter-sm flex flex-col items-center text-center gap-gutter-xs">
                        <span class="font-headline text-headline-sm text-brand-purple dark:text-dark-primary tabular-nums">{{ $insights['total'] }}</span>
                        <span class="font-label text-label-sm text-light-on-surface dark:text-dark-on-surface leading-tight">{{ __('ourtask.calendar.total') }}</span>
                    </div>
                    <div class="rounded-xl bg-info-bg p-gutter-sm flex flex-col items-center text-center gap-gutter-xs">
                        <span class="font-headline text-headline-sm text-info-text tabular-nums">{{ $insights['tasks'] }}</span>
                        <span class="font-label text-label-sm text-light-on-surface leading-tight">{{ __('ourtask.calendar.filter_tasks') }}</span>
                    </div>
                    <div class="rounded-xl bg-warning-bg p-gutter-sm flex flex-col items-center text-center gap-gutter-xs">
                        <span class="font-headline text-headline-sm text-warning-text tabular-nums">{{ $insights['projects'] }}</span>
                        <span class="font-label text-label-sm text-light-on-surface leading-tight">{{ __('ourtask.calendar.filter_projects') }}</span>
                    </div>
                    <div class="rounded-xl bg-light-mint-card dark:bg-dark-mint-card p-gutter-sm flex flex-col items-center text-center gap-gutter-xs">
                        <span class="font-headline text-headline-sm text-accent-emerald tabular-nums">{{ $insights['habits'] }}</span>
                        <span class="font-label text-label-sm text-light-on-surface dark:text-dark-on-surface leading-tight">{{ __('ourtask.calendar.filter_habits') }}</span>
                    </div>
                </div>
            </article>
        </div>
    </div>

    <!-- Add Scheduled Task Modal -->
    @if($showAddModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="$wire.closeAddModal()"
                 class="w-full max-w-md rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-6 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.calendar.add_task') }}</h3>
                    <button type="button" wire:click="closeAddModal" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="createTask" class="space-y-4">
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.tasks.title') }}</label>
                        <input type="text" wire:model="newTitle" required maxlength="255"
                               placeholder="{{ __('ourtask.tasks.quick_capture_placeholder') }}"
                               class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-md">
                        @error('newTitle')
                            <p class="mt-1 font-body text-body-sm text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.tasks.due_date') }}</label>
                            <input type="date" wire:model="newDueDate" required
                                   class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                        </div>
                        <div>
                            <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.tasks.priority') }}</label>
                            <select wire:model="newPriority" class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                @foreach(\App\Enums\TaskPriority::cases() as $priority)
                                    <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.tasks.project') }}</label>
                        <select wire:model="newProjectId" class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                            <option value="">{{ __('ourtask.tasks.inbox_option') }}</option>
                            @foreach($activeProjects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <x-secondary-button wire:click="closeAddModal">{{ __('ourtask.tasks.cancel') }}</x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="createTask">{{ __('ourtask.tasks.add_task') }}</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
