<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight">{{ __('ourtask.habits.title') }}</h1>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    @if($quota['is_pro'])
                        {{ __('ourtask.habits.quota_unlimited') }}
                    @else
                        {{ __('ourtask.habits.quota_label', ['used' => $quota['used'], 'limit' => $quota['limit']]) }}
                    @endif
                </p>
            </div>

            <a href="{{ route('habits.archived') }}"
               class="px-3 py-1.5 rounded-lg text-xs font-medium border border-gray-300 dark:border-white/15 hover:bg-gray-100 dark:hover:bg-white/5">
                {{ __('ourtask.nav.archived_habits') }}
            </a>
        </div>
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 p-3 text-sm text-red-700 dark:text-red-300">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Freemium Limit / Upgrade Prompt -->
    @if(! $quota['can_create'])
        <div x-data="{ showModal: false }" class="mb-6 rounded-xl bg-primary/10 border border-primary/30 p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-primary">{{ __('ourtask.habits.upgrade_title') }}</h2>
                <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5">{{ __('ourtask.habits.free_limit_reached') }}</p>
            </div>
            <button type="button" @click="showModal = true"
                    class="px-4 py-2 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-primary-600">
                {{ __('ourtask.habits.upgrade_cta') }}
            </button>

            <div x-show="showModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" style="display: none;">
                <div @click.away="showModal = false" class="w-full max-w-md rounded-xl bg-white dark:bg-[#1E1C2E] border border-gray-200 dark:border-white/10 p-6 shadow-xl">
                    <h3 class="text-lg font-bold text-primary mb-2">{{ __('ourtask.habits.upgrade_title') }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">{{ __('ourtask.habits.free_limit_reached') }}</p>
                    <div class="flex justify-end">
                        <button type="button" @click="showModal = false" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-medium">
                            {{ __('ourtask.tasks.cancel') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- Create Habit Form -->
        <div x-data="{ frequency: '{{ old('frequency_type', 'daily') }}', expanded: false }"
             class="mb-6 rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-4 shadow-sm">
            <form method="POST" action="{{ route('habits.store') }}" class="space-y-3">
                @csrf
                <div class="flex items-center gap-2">
                    <input type="text" name="name" value="{{ old('name') }}" required maxlength="150"
                           @focus="expanded = true"
                           placeholder="{{ __('ourtask.habits.name_placeholder') }}"
                           class="flex-1 rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-600 text-white text-sm font-medium shrink-0">
                        {{ __('ourtask.habits.create') }}
                    </button>
                </div>

                <div x-show="expanded" x-transition class="space-y-3 pt-1" style="display: none;">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.habits.frequency') }}</label>
                            <select name="frequency_type" x-model="frequency"
                                    class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">
                                <option value="daily">{{ __('ourtask.habits.daily') }}</option>
                                <option value="weekdays">{{ __('ourtask.habits.weekdays') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.habits.start_date') }}</label>
                            <input type="date" name="start_date" value="{{ old('start_date', $localToday) }}"
                                   class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">
                        </div>
                    </div>

                    <div x-show="frequency === 'weekdays'" class="flex flex-wrap gap-2">
                        @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-gray-200 dark:border-white/15 text-xs cursor-pointer">
                                <input type="checkbox" name="weekdays[]" value="{{ $day }}"
                                       @checked(in_array($day, old('weekdays', [1, 2, 3, 4, 5])))
                                       class="rounded border-gray-300 text-primary focus:ring-primary">
                                <span>{{ __('ourtask.habits.days.' . $day) }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div>
                        <textarea name="description" rows="2" placeholder="{{ __('ourtask.habits.description') }}"
                                  class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">{{ old('description') }}</textarea>
                    </div>
                </div>
            </form>
        </div>
    @endif

    <!-- Habits List -->
    @if($habits->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-white/15 p-8 text-center text-sm text-gray-500 dark:text-gray-400">
            {{ __('ourtask.habits.empty') }}
        </div>
    @else
        <div class="space-y-3">
            @foreach($habits as $habit)
                @php
                    $habitStreak = $streaks[$habit->id] ?? ['current_streak' => 0, 'best_streak' => 0];
                    $isCheckedToday = $checkedInToday[$habit->id] ?? false;
                @endphp
                <div class="rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-4 shadow-sm flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2.5">
                            <a href="{{ route('habits.show', $habit) }}" class="font-semibold text-sm sm:text-base hover:text-primary truncate">
                                {{ $habit->name }}
                            </a>
                            <span class="px-2 py-0.5 rounded text-xs bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300">
                                {{ $habit->activeSchedule?->frequency_type === \App\Enums\HabitFrequencyType::Weekdays ? __('ourtask.habits.weekdays') : __('ourtask.habits.daily') }}
                            </span>
                        </div>
                        @if($habit->description)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-1">{{ $habit->description }}</p>
                        @endif
                        <div class="mt-2 flex flex-wrap items-center gap-4 text-xs">
                            <span class="text-primary font-medium">
                                {{ __('ourtask.habits.current_streak') }}: {{ $habitStreak['current_streak'] }} {{ __('ourtask.habits.days_unit') }}
                            </span>
                            <span class="text-gray-500 dark:text-gray-400">
                                {{ __('ourtask.habits.best_streak') }}: {{ $habitStreak['best_streak'] }} {{ __('ourtask.habits.days_unit') }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('habits.check-in', $habit) }}">
                            @csrf
                            <input type="hidden" name="scheduled_local_date" value="{{ $localToday }}">
                            <button type="submit"
                                    class="px-3.5 py-2 rounded-lg text-xs font-semibold transition {{ $isCheckedToday ? 'bg-accent text-white' : 'bg-primary/10 text-primary hover:bg-primary hover:text-white' }}">
                                {{ $isCheckedToday ? __('ourtask.habits.checked_in_today') : __('ourtask.habits.check_in') }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('habits.archive', $habit) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-2.5 py-2 rounded-lg text-xs font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5">
                                {{ __('ourtask.habits.archive') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
