<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-xl font-bold tracking-tight">{{ __('ourtask.nav.archived_habits') }}</h1>
            <a href="{{ route('habits.index') }}" class="text-xs font-medium text-primary hover:underline">
                {{ __('ourtask.nav.habits') }}
            </a>
        </div>
    </x-slot>

    @if($habits->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-white/15 p-8 text-center text-sm text-gray-500 dark:text-gray-400">
            {{ __('ourtask.habits.archived_empty') }}
        </div>
    @else
        <div class="space-y-3">
            @foreach($habits as $habit)
                <div class="rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-4 flex items-center justify-between gap-4 shadow-sm">
                    <div class="min-w-0">
                        <a href="{{ route('habits.show', $habit) }}" class="font-medium hover:text-primary truncate block">
                            {{ $habit->name }}
                        </a>
                        @if($habit->description)
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $habit->description }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('habits.unarchive', $habit) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium bg-accent text-white hover:bg-accent-600">
                                {{ __('ourtask.habits.unarchive') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('habits.destroy', $habit) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10">
                                {{ __('ourtask.habits.delete') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
