<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold tracking-tight">{{ __('ourtask.nav.archived_projects') }}</h1>
    </x-slot>

    @if($projects->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-white/15 p-8 text-center text-sm text-gray-500 dark:text-gray-400">
            {{ __('ourtask.projects.archived_empty') }}
        </div>
    @else
        <div class="space-y-3">
            @foreach($projects as $project)
                <div class="rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-4 flex items-center justify-between gap-4 shadow-sm">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $project->color }}"></span>
                        <div class="min-w-0">
                            <a href="{{ route('projects.show', $project) }}" class="font-medium hover:text-primary truncate block">
                                {{ $project->name }}
                            </a>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ __('ourtask.projects.tasks_count', ['count' => $project->tasks_count]) }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('projects.unarchive', $project) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium bg-accent text-white hover:bg-accent-600">
                                {{ __('ourtask.projects.unarchive') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('projects.destroy', $project) }}"
                              onsubmit="return confirm('{{ __('ourtask.projects.delete_confirm') }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10">
                                {{ __('ourtask.projects.delete') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
