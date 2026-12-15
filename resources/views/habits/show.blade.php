<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight">{{ $habit->name }}</h1>
                <div class="flex items-center gap-4 text-xs mt-1">
                    <span class="text-primary font-semibold">{{ __('ourtask.habits.current_streak') }}: {{ $streaks['current_streak'] }} {{ __('ourtask.habits.days_unit') }}</span>
                    <span class="text-gray-500 dark:text-gray-400">{{ __('ourtask.habits.best_streak') }}: {{ $streaks['best_streak'] }} {{ __('ourtask.habits.days_unit') }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('habits.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium border border-gray-300 dark:border-white/15">
                    {{ __('ourtask.nav.habits') }}
                </a>
                <form method="POST" action="{{ route('habits.destroy', $habit) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10">
                        {{ __('ourtask.habits.delete') }}
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <!-- 30-Day Calendar History -->
    <div class="mb-6 rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-5 shadow-sm">
        <h2 class="text-sm font-semibold mb-3">{{ __('ourtask.habits.calendar_title') }}</h2>
        <div class="grid grid-cols-10 sm:grid-cols-15 gap-1.5">
            @foreach($calendar as $day)
                @php
                    $bg = match (true) {
                        $day['status'] === 'completed' => 'bg-accent text-white',
                        $day['status'] === 'skipped' => 'bg-amber-400/70 text-white',
                        $day['scheduled'] => 'bg-gray-200 dark:bg-white/10 text-gray-600 dark:text-gray-400',
                        default => 'bg-gray-100/60 dark:bg-white/5 text-gray-400',
                    };
                @endphp
                <div title="{{ $day['date'] }}"
                     class="h-8 rounded flex items-center justify-center text-[10px] font-medium {{ $bg }}">
                    {{ \Carbon\CarbonImmutable::parse($day['date'])->format('d') }}
                </div>
            @endforeach
        </div>
    </div>

    <!-- Edit Habit & Forward Schedule -->
    <div x-data="{ frequency: '{{ $habit->activeSchedule?->frequency_type->value ?? 'daily' }}' }"
         class="rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-5 shadow-sm">
        <h2 class="text-sm font-semibold mb-4">{{ __('ourtask.habits.edit_title') }}</h2>
        <form method="POST" action="{{ route('habits.update', $habit) }}" class="space-y-4">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium mb-1">{{ __('ourtask.habits.name') }}</label>
                    <input type="text" name="name" value="{{ $habit->name }}" required maxlength="150"
                           class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">{{ __('ourtask.habits.effective_from') }}</label>
                    <input type="date" name="effective_from" value="{{ $localToday }}"
                           class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">{{ __('ourtask.habits.frequency') }}</label>
                    <select name="frequency_type" x-model="frequency"
                            class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                        <option value="daily">{{ __('ourtask.habits.daily') }}</option>
                        <option value="weekdays">{{ __('ourtask.habits.weekdays') }}</option>
                    </select>
                </div>
            </div>

            <div x-show="frequency === 'weekdays'" class="flex flex-wrap gap-2">
                @foreach([1, 2, 3, 4, 5, 6, 7] as $day)
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-gray-200 dark:border-white/15 text-xs cursor-pointer">
                        <input type="checkbox" name="weekdays[]" value="{{ $day }}"
                               @checked(in_array($day, $habit->activeSchedule?->weekdays ?? [1, 2, 3, 4, 5]))
                               class="rounded border-gray-300 text-primary focus:ring-primary">
                        <span>{{ __('ourtask.habits.days.' . $day) }}</span>
                    </label>
                @endforeach
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">{{ __('ourtask.habits.description') }}</label>
                <textarea name="description" rows="2"
                          class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">{{ $habit->description }}</textarea>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-600 text-white text-sm font-medium">
                    {{ __('ourtask.habits.save') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
