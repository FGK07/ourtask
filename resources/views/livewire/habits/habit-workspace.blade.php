<div x-data="{ expanded: false }" class="flex flex-col gap-gutter-2xl">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">
                {{ __('ourtask.habits.title') }}
            </h1>
            <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">
                @if($quota['is_pro'])
                    {{ __('ourtask.habits.quota_unlimited') }}
                @else
                    {{ __('ourtask.habits.quota_label', ['used' => $quota['used'], 'limit' => $quota['limit']]) }}
                @endif
            </p>
        </div>

        <a href="{{ route('habits.archived') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg font-label text-label-md border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors">
            <x-icon name="inventory_2" class="w-4 h-4" />
            <span>{{ __('ourtask.nav.archived_habits') }}</span>
        </a>
    </div>

    <!-- Freemium Limit Banner or Create Habit Form -->
    @if(! $quota['can_create'])
        <div class="rounded-xl bg-light-lavender-card dark:bg-dark-lavender-card border border-[#D4C5FF] dark:border-dark-border p-gutter-xl flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-headline text-headline-sm text-brand-purple dark:text-dark-primary">{{ __('ourtask.habits.upgrade_title') }}</h2>
                <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">{{ __('ourtask.habits.free_limit_reached') }}</p>
            </div>
            <button type="button"
                    wire:click="$set('showUpgradeModal', true)"
                    class="px-4 py-2 rounded-lg btn-primary-gradient font-label text-label-md">
                {{ __('ourtask.habits.upgrade_cta') }}
            </button>
        </div>
    @else
        <!-- Create Habit Form -->
        <div class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-gutter-lg shadow-sm">
            <form wire:submit="createHabit" class="space-y-3">
                <div class="flex items-center gap-2">
                    <input type="text"
                           wire:model="name"
                           required
                           maxlength="150"
                           @focus="expanded = true"
                           placeholder="{{ __('ourtask.habits.name_placeholder') }}"
                           class="flex-1 rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-md">
                    <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="createHabit" class="shrink-0">
                        <x-icon name="add" class="w-4 h-4" />
                        <span>{{ __('ourtask.habits.create') }}</span>
                    </x-primary-button>
                </div>

                <div x-show="expanded" x-transition class="space-y-3 pt-1" style="display: none;">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.habits.frequency') }}</label>
                            <select wire:model.live="frequencyType"
                                    class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                <option value="daily">{{ __('ourtask.habits.daily') }}</option>
                                <option value="weekdays">{{ __('ourtask.habits.weekdays') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.habits.start_date') }}</label>
                            <input type="date" wire:model="startDate"
                                   class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                        </div>
                    </div>

                    @if($frequencyType === 'weekdays')
                        <div class="flex flex-wrap gap-2">
                            @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-light-border dark:border-dark-border text-label-sm cursor-pointer">
                                    <input type="checkbox" wire:model="weekdays" value="{{ $day }}"
                                           class="rounded-sm border-light-border dark:border-dark-border text-brand-purple focus:ring-brand-purple">
                                    <span>{{ __('ourtask.habits.days.' . $day) }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <div>
                        <textarea wire:model="description" rows="2" placeholder="{{ __('ourtask.habits.description') }}"
                                  class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm"></textarea>
                    </div>
                </div>
            </form>
        </div>
    @endif

    <!-- Habits List -->
    @if($habits->isEmpty())
        <x-empty-state icon="schedule" :message="__('ourtask.habits.empty')" />
    @else
        <div class="space-y-3">
            @foreach($habits as $habit)
                @php
                    $habitStreak = $streaks[$habit->id] ?? ['current_streak' => 0, 'best_streak' => 0];
                    $isCheckedToday = $checkedInToday[$habit->id] ?? false;
                    $isEditing = $editingHabitId === $habit->id;
                @endphp
                <div wire:key="habit-row-{{ $habit->id }}"
                     class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-gutter-lg shadow-sm space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2.5">
                                <a href="{{ route('habits.show', $habit) }}" class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface hover:text-brand-purple truncate">
                                    {{ $habit->name }}
                                </a>
                                <span class="px-2.5 py-0.5 rounded-full text-label-sm bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary">
                                    {{ $habit->activeSchedule?->frequency_type === \App\Enums\HabitFrequencyType::Weekdays ? __('ourtask.habits.weekdays') : __('ourtask.habits.daily') }}
                                </span>
                            </div>
                            @if($habit->description)
                                <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mt-1 line-clamp-1">{{ $habit->description }}</p>
                            @endif
                            <div class="mt-2 flex flex-wrap items-center gap-4 font-label text-label-sm">
                                <span class="text-brand-purple dark:text-dark-primary flex items-center gap-1">
                                    <x-icon name="local_fire_department" class="w-4 h-4 text-flame-orange" />
                                    <span>{{ __('ourtask.habits.current_streak') }}: {{ $habitStreak['current_streak'] }} {{ __('ourtask.habits.days_unit') }}</span>
                                </span>
                                <span class="text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    {{ __('ourtask.habits.best_streak') }}: {{ $habitStreak['best_streak'] }} {{ __('ourtask.habits.days_unit') }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    wire:click="checkIn({{ $habit->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="checkIn({{ $habit->id }})"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg font-label text-label-md transition-all disabled:opacity-50 {{ $isCheckedToday ? 'bg-accent-emerald text-white' : 'btn-primary-gradient' }}">
                                <x-icon name="check" class="w-4 h-4" />
                                <span>{{ $isCheckedToday ? __('ourtask.habits.checked_in_today') : __('ourtask.habits.check_in') }}</span>
                            </button>

                            <button type="button"
                                    wire:click="{{ $isEditing ? 'cancelEdit' : 'startEdit(' . $habit->id . ')' }}"
                                    class="px-2.5 py-2 rounded-lg font-label text-label-md text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                                {{ __('ourtask.tasks.edit_task') }}
                            </button>

                            <button type="button"
                                    wire:click="archiveHabit({{ $habit->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="archiveHabit({{ $habit->id }})"
                                    class="px-2.5 py-2 rounded-lg font-label text-label-md text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle disabled:opacity-50">
                                {{ __('ourtask.habits.archive') }}
                            </button>

                            <button type="button"
                                    wire:click="deleteHabit({{ $habit->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="deleteHabit({{ $habit->id }})"
                                    class="px-2.5 py-2 rounded-lg font-label text-label-md text-danger-text hover:bg-danger-bg dark:hover:bg-danger-text/15 disabled:opacity-50">
                                {{ __('ourtask.habits.delete') }}
                            </button>
                        </div>
                    </div>

                    @if($isEditing)
                        <div class="pt-3 border-t border-light-border dark:border-dark-border">
                            <form wire:submit="updateHabit" class="space-y-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.habits.name') }}</label>
                                        <input type="text" wire:model="editName" required maxlength="150"
                                               class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                    </div>
                                    <div>
                                        <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.habits.frequency') }}</label>
                                        <select wire:model.live="editFrequencyType"
                                                class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                            <option value="daily">{{ __('ourtask.habits.daily') }}</option>
                                            <option value="weekdays">{{ __('ourtask.habits.weekdays') }}</option>
                                        </select>
                                    </div>
                                    @if($editFrequencyType === 'weekdays')
                                        <div class="sm:col-span-2 flex flex-wrap gap-2">
                                            @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-light-border dark:border-dark-border text-label-sm cursor-pointer">
                                                    <input type="checkbox" wire:model="editWeekdays" value="{{ $day }}"
                                                           class="rounded-sm border-light-border dark:border-dark-border text-brand-purple focus:ring-brand-purple">
                                                    <span>{{ __('ourtask.habits.days.' . $day) }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="sm:col-span-2">
                                        <textarea wire:model="editDescription" rows="2" placeholder="{{ __('ourtask.habits.description') }}"
                                                  class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm"></textarea>
                                    </div>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <x-secondary-button wire:click="cancelEdit">
                                        {{ __('ourtask.tasks.cancel') }}
                                    </x-secondary-button>
                                    <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="updateHabit">
                                        {{ __('ourtask.habits.save') }}
                                    </x-primary-button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    <!-- Upgrade Pro Modal -->
    @if($showUpgradeModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-headline text-headline-sm text-brand-purple dark:text-dark-primary">{{ __('ourtask.habits.upgrade_title') }}</h3>
                    <button type="button" wire:click="$set('showUpgradeModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>
                <p class="font-body text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.habits.free_limit_reached') }}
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
