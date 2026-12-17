<div class="flex flex-col gap-6">
    {{-- Header & Primary Action --}}
    <section class="flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <h1 class="font-headline text-2xl sm:text-headline-lg text-light-on-surface dark:text-dark-on-surface leading-none">
                        {{ __('ourtask.habits.title') }}
                    </h1>
                    @if(! $quota['is_pro'])
                        <span class="inline-flex items-center whitespace-nowrap shrink-0 leading-none translate-y-[1.5px] px-1.5 py-0.5 rounded-full text-sm font-medium bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] tabular-nums">
                            {{ __('ourtask.habits.quota_badge', ['used' => $quota['used'], 'limit' => $quota['limit']]) }}
                        </span>
                    @else
                        <span class="inline-flex items-center whitespace-nowrap shrink-0 leading-none translate-y-[1.5px] px-1.5 py-0.5 rounded-full text-sm font-medium bg-[#E6F8F2] dark:bg-[#16382E] text-[#1C986E] dark:text-[#4CD4A4]">
                            {{ __('ourtask.habits.pro_unlimited_badge') }}
                        </span>
                    @endif
                </div>
                <p class="mt-1.5 font-body text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.habits.subtitle') }}
                </p>
            </div>

            <button type="button"
                    wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl btn-primary-gradient font-label text-sm font-semibold shrink-0 shadow-sm">
                <x-icon name="add" class="w-4 h-4" />
                <span>{{ __('ourtask.habits.create_habit') }}</span>
            </button>
        </div>

        {{-- Habit Overview KPI Cards (4 uniform cards) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 items-stretch">
            <div class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted whitespace-nowrap truncate">
                        {{ __('ourtask.habits.active_habits') }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#7655D9] shrink-0"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $stats['active_count'] }}
                    </p>
                </div>
            </div>

            <div class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted whitespace-nowrap truncate">
                        {{ __('ourtask.habits.completion_rate') }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#25B987] shrink-0"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $stats['completion_rate'] }}%
                    </p>
                </div>
            </div>

            <div class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted whitespace-nowrap truncate">
                        {{ __('ourtask.habits.current_streak') }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B] shrink-0"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $stats['current_streak'] }}
                        <span class="text-xs font-medium text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.habits.days_unit') }}</span>
                    </p>
                </div>
            </div>

            <div class="h-full rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2 min-w-0">
                    <span class="text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted whitespace-nowrap truncate">
                        {{ __('ourtask.habits.best_streak') }}
                    </span>
                    <span class="w-2.5 h-2.5 rounded-full bg-[#EC4899] shrink-0"></span>
                </div>
                <div class="flex items-baseline justify-between gap-2">
                    <p class="font-headline text-2xl font-bold text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ $stats['best_streak'] }}
                        <span class="text-xs font-medium text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.habits.days_unit') }}</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Toolbar: Search & Custom Select Filters --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="relative flex-1 lg:max-w-sm">
                <span class="text-light-on-surface-muted dark:text-dark-on-surface-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                    <x-icon name="search" class="w-4 h-4" />
                </span>
                <input type="search"
                       wire:model.live.debounce.250ms="search"
                       placeholder="{{ __('ourtask.habits.search_placeholder') }}"
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-sm text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:flex lg:flex-row lg:items-center gap-2">
                <x-custom-select
                    model="categoryFilter"
                    :options="$categoryOptions"
                    :placeholder="__('ourtask.habits.all_categories')"
                    :compact="true"
                    minWidth="w-full lg:w-[165px]"
                />
                <x-custom-select
                    model="frequencyFilter"
                    :options="$frequencyOptions"
                    :placeholder="__('ourtask.habits.all_frequencies')"
                    :compact="true"
                    minWidth="w-full lg:w-[155px]"
                />
                <div class="col-span-2 sm:col-span-1">
                    <x-custom-select
                        model="statusFilter"
                        :options="$statusOptions"
                        :placeholder="__('ourtask.habits.status_active')"
                        :compact="true"
                        minWidth="w-full lg:w-[135px]"
                    />
                </div>
            </div>
        </div>
    </section>

    {{-- My Habits & Daily Quick Check-in --}}
    <section wire:loading.class="opacity-70"
             wire:target="search,categoryFilter,frequencyFilter,statusFilter"
             class="transition-opacity duration-150">
        @if($habitCards->isEmpty())
            <x-empty-state icon="bolt" :message="__('ourtask.habits.empty')" />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
                @foreach($habitCards as $card)
                    @php
                        $habit = $card['habit'];
                        $streaks = $card['streaks'];
                        $weekly = $card['weekly'];
                        $checkedToday = $card['checked_in_today'];
                        $scheduledToday = $card['is_scheduled_today'];
                        $habitColor = $habit->color ?: '#7655D9';
                        $habitIcon = $habit->icon ?: 'check_circle';
                        $catLabel = $habit->category?->label() ?? __('ourtask.habits.categories.personal_growth');
                        $freqValue = $habit->activeSchedule?->frequency_type?->value ?? $habit->frequency?->value ?? 'daily';
                        $freqLabel = __('ourtask.habits.frequencies.'.$freqValue);
                    @endphp
                    <article wire:key="habit-card-{{ $habit->id }}"
                             x-data="{ menuOpen: false }"
                             class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-[#B69BFF] dark:hover:border-[#6A48D7] transition-colors">
                        {{-- Top: Icon, Title, Streak & Menu --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0 flex-1">
                                <a href="{{ route('habits.show', $habit) }}"
                                   class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center text-white shadow-sm"
                                   style="background-color: {{ $habitColor }};">
                                    <x-icon :name="$habitIcon" class="w-5 h-5" />
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('habits.show', $habit) }}"
                                       class="block font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple dark:hover:text-dark-primary break-words line-clamp-1">
                                        {{ $habit->name }}
                                    </a>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                                            {{ $catLabel }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                            {{ $freqLabel }}
                                            @if($habit->target_value && $habit->target_unit)
                                                • {{ $habit->target_value }} {{ $habit->target_unit }}
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D99016] tabular-nums">
                                    <x-icon name="local_fire_department" class="w-3.5 h-3.5" />
                                    <span>{{ $streaks['current_streak'] }}</span>
                                </span>

                                <div class="relative">
                                    <button type="button"
                                            @click="menuOpen = !menuOpen"
                                            @click.outside="menuOpen = false"
                                            aria-label="{{ __('ourtask.habits.actions_menu') }}"
                                            class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                        <x-icon name="more_vert" class="w-4 h-4" />
                                    </button>

                                    <div x-cloak x-show="menuOpen" x-transition
                                         class="absolute right-0 mt-1.5 w-40 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-lg p-1.5 z-30 space-y-0.5">
                                        <a href="{{ route('habits.show', $habit) }}"
                                           class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                            {{ __('ourtask.habits.view_detail') }}
                                        </a>
                                        <button type="button"
                                                wire:click="openEditModal({{ $habit->id }})"
                                                @click="menuOpen = false"
                                                class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                            {{ __('ourtask.habits.edit_short') }}
                                        </button>
                                        @if($habit->isArchived())
                                            <button type="button"
                                                    wire:click="unarchiveHabit({{ $habit->id }})"
                                                    @click="menuOpen = false"
                                                    class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-[#25B987] hover:bg-[#E6F8F2] dark:hover:bg-[#16382E]">
                                                {{ __('ourtask.habits.unarchive') }}
                                            </button>
                                        @else
                                            <button type="button"
                                                    wire:click="archiveHabit({{ $habit->id }})"
                                                    @click="menuOpen = false"
                                                    class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                                {{ __('ourtask.habits.archive') }}
                                            </button>
                                        @endif
                                        <button type="button"
                                                wire:click="confirmDeleteHabit({{ $habit->id }})"
                                                @click="menuOpen = false"
                                                class="block w-full text-left px-2.5 py-2 rounded-lg text-xs font-medium text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22]">
                                            {{ __('ourtask.habits.delete') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Weekly Strip (Mon-Sun) --}}
                        <div class="space-y-2 pt-2 border-t border-light-border/60 dark:border-dark-border/60">
                            <div class="flex items-center justify-between text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                <span>{{ __('ourtask.habits.this_week') }}</span>
                                <span class="font-semibold tabular-nums">
                                    {{ __('ourtask.habits.weekly_ratio', ['done' => $weekly['completed_count'], 'total' => max(1, $weekly['scheduled_count'])]) }}
                                </span>
                            </div>

                            <div class="grid grid-cols-7 gap-1.5">
                                @foreach($weekly['days'] as $day)
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="text-[10px] font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                            {{ $day['short_label'] }}
                                        </span>
                                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-bold transition {{ $day['completed'] ? 'bg-[#25B987] text-white' : ($day['scheduled'] ? ($day['is_today'] ? 'ring-2 ring-[#7655D9] bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted') : 'bg-transparent border border-dashed border-light-border dark:border-dark-border text-light-on-surface-muted/40') }}">
                                            @if($day['completed'])
                                                <x-icon name="check" class="w-3.5 h-3.5" />
                                            @else
                                                ·
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Quick Check-in Footer --}}
                        @if(! $habit->isArchived())
                            <div class="pt-1 flex items-center justify-between gap-3">
                                <span class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ $scheduledToday ? __('ourtask.habits.scheduled_today') : __('ourtask.habits.off_schedule_today') }}
                                </span>

                                @if($scheduledToday)
                                    <button type="button"
                                            wire:click="quickCheckIn({{ $habit->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="quickCheckIn({{ $habit->id }})"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ $checkedToday ? 'bg-[#25B987] text-white hover:opacity-90' : 'bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:bg-[#EAE3FF] dark:hover:bg-[#362B5C]' }}">
                                        <x-icon name="{{ $checkedToday ? 'check_circle' : 'radio_button_unchecked' }}" class="w-4 h-4" />
                                        <span>{{ $checkedToday ? __('ourtask.habits.done_today') : __('ourtask.habits.check_in_today') }}</span>
                                    </button>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                        {{ __('ourtask.habits.rest_day') }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Create / Edit Habit Modal --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs p-0 sm:p-4"
             role="dialog" aria-modal="true">
            <div class="w-full sm:max-w-2xl h-full sm:h-auto sm:max-h-[90vh] overflow-y-auto bg-light-surface dark:bg-dark-surface sm:rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ $editingHabitId ? __('ourtask.habits.edit_title') : __('ourtask.habits.create_title') }}
                    </h2>
                    <button type="button" wire:click="closeModal"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-light-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="saveHabit" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.name') }} <span class="text-[#E05260]">*</span>
                        </label>
                        <input type="text" wire:model="name" required maxlength="150"
                               placeholder="{{ __('ourtask.habits.name_placeholder') }}"
                               class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                        @error('name') <p class="mt-1 text-xs text-[#E05260]">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.description') }}
                        </label>
                        <textarea wire:model="description" rows="2"
                                  placeholder="{{ __('ourtask.habits.description_placeholder') }}"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-visible">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.category_label') }}
                            </label>
                            <x-custom-select model="category" :options="$formCategoryOptions" minWidth="w-full" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.frequency') }}
                            </label>
                            <x-custom-select model="frequencyType" :options="$formFrequencyOptions" minWidth="w-full" />
                        </div>
                    </div>

                    @if($frequencyType !== 'daily')
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.schedule_days') }}
                            </label>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                                    @php $activeDay = in_array($day, array_map('intval', $weekdays), true); @endphp
                                    <button type="button"
                                            wire:click="toggleWeekday({{ $day }})"
                                            class="px-3 py-1.5 rounded-full text-xs font-semibold transition {{ $activeDay ? 'bg-[#7655D9] text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                                        {{ __('ourtask.habits.days.'.$day) }}
                                    </button>
                                @endforeach
                            </div>
                            @error('weekdays') <p class="mt-1 text-xs text-[#E05260]">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 overflow-visible">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.target_value') }}
                            </label>
                            <input type="number" wire:model="targetValue" min="1"
                                   class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.target_unit') }}
                            </label>
                            <input type="text" wire:model="targetUnit" maxlength="40"
                                   placeholder="{{ __('ourtask.habits.target_unit_placeholder') }}"
                                   class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]">
                        </div>
                        <div class="overflow-visible">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.start_date') }}
                            </label>
                            <x-custom-date-picker
                                model="startDate"
                                :placeholder="__('ourtask.habits.select_start_date')"
                                position="top"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.color') }}
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                @foreach($colorPalette as $hex)
                                    <button type="button"
                                            wire:click="$set('color', '{{ $hex }}')"
                                            class="w-7 h-7 rounded-full transition-transform {{ strtoupper($color) === strtoupper($hex) ? 'ring-2 ring-offset-2 ring-[#7655D9] scale-110' : 'hover:scale-105' }}"
                                            style="background-color: {{ $hex }};"></button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                                {{ __('ourtask.habits.icon') }}
                            </label>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach($iconPalette as $ic)
                                    <button type="button"
                                            wire:click="$set('icon', '{{ $ic }}')"
                                            class="w-8 h-8 rounded-lg flex items-center justify-center transition {{ $icon === $ic ? 'bg-[#7655D9] text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted' }}">
                                        <x-icon :name="$ic" class="w-4 h-4" />
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-xl bg-light-surface-subtle/60 dark:bg-dark-surface-subtle/60">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-light-on-surface dark:text-dark-on-surface cursor-pointer">
                            <input type="checkbox" wire:model.live="reminderEnabled" class="rounded text-[#7655D9] focus:ring-[#7655D9]">
                            <span>{{ __('ourtask.habits.reminder_enable') }}</span>
                        </label>
                        @if($reminderEnabled)
                            <input type="time" wire:model="reminderTime"
                                   class="rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface px-3 py-1.5 text-xs text-light-on-surface dark:text-dark-on-surface">
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface mb-1.5">
                            {{ __('ourtask.habits.notes') }}
                        </label>
                        <textarea wire:model="notes" rows="2"
                                  placeholder="{{ __('ourtask.habits.notes_placeholder') }}"
                                  class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9]"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-light-border dark:border-dark-border">
                        <x-secondary-button type="button" wire:click="closeModal">
                            {{ __('ourtask.actions.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="saveHabit">
                            {{ $editingHabitId ? __('ourtask.habits.save') : __('ourtask.habits.create_habit') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete Confirmation Modal --}}
    @if($showDeleteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <h3 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.habits.delete_modal_title', ['name' => $deletingHabitName]) }}
                </h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.habits.delete_modal_body') }}
                </p>
                <div class="flex justify-end gap-2 pt-2">
                    <x-secondary-button type="button" wire:click="$set('showDeleteModal', false)">
                        {{ __('ourtask.actions.cancel') }}
                    </x-secondary-button>
                    <button type="button"
                            wire:click="deleteHabit"
                            class="px-4 py-2 rounded-full bg-[#E05260] hover:bg-[#C93B49] text-white text-xs font-semibold transition">
                        {{ __('ourtask.habits.delete') }}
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
                    {{ __('ourtask.habits.upgrade_title') }}
                </h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.habits.upgrade_body') }}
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
