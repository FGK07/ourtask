<x-app-layout>
    <x-slot name="header">
        <div x-data="{ editingProject: false }" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-3.5 h-3.5 rounded-full shrink-0" style="background-color: {{ $project->color }}"></span>
                    <h1 class="text-xl font-bold tracking-tight truncate">{{ $project->name }}</h1>
                    @if($project->isArchived())
                        <span class="px-2 py-0.5 rounded text-xs font-medium bg-gray-200 dark:bg-white/10 text-gray-700 dark:text-gray-300">
                            {{ __('ourtask.projects.archived_badge') }}
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="editingProject = !editingProject"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium border border-gray-300 dark:border-white/15 hover:bg-gray-100 dark:hover:bg-white/5">
                        {{ __('ourtask.projects.edit_title') }}
                    </button>

                    @if($project->isArchived())
                        <form method="POST" action="{{ route('projects.unarchive', $project) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium bg-accent text-white hover:bg-accent-600">
                                {{ __('ourtask.projects.unarchive') }}
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('projects.archive', $project) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium border border-gray-300 dark:border-white/15 hover:bg-gray-100 dark:hover:bg-white/5">
                                {{ __('ourtask.projects.archive') }}
                            </button>
                        </form>
                    @endif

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

            @if($project->description)
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $project->description }}</p>
            @endif

            <!-- Edit Project Form -->
            <div x-show="editingProject" x-transition class="pt-3 border-t border-gray-200 dark:border-white/10" style="display: none;">
                <form method="POST" action="{{ route('projects.update', $project) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    @csrf
                    @method('PATCH')
                    <div class="sm:col-span-2">
                        <input type="text" name="name" value="{{ $project->name }}" required maxlength="150"
                               class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                    </div>
                    <div>
                        <input type="color" name="color" value="{{ $project->color }}"
                               class="h-9 w-full rounded border border-gray-300 dark:border-white/15 cursor-pointer bg-transparent">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white text-xs font-medium hover:bg-primary-600">
                            {{ __('ourtask.projects.save') }}
                        </button>
                    </div>
                    <div class="sm:col-span-4">
                        <textarea name="description" rows="2" placeholder="{{ __('ourtask.projects.description') }}"
                                  class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">{{ $project->description }}</textarea>
                    </div>
                </form>
            </div>
        </div>
    </x-slot>

    <!-- Quick Capture into Project -->
    @if(! $project->isArchived())
        <div class="mb-6 rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-4 shadow-sm">
            <form method="POST" action="{{ route('tasks.store') }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="hidden" name="project_id" value="{{ $project->id }}">
                <input type="text" name="title" required maxlength="255"
                       placeholder="{{ __('ourtask.tasks.quick_capture_placeholder') }}"
                       class="flex-1 min-w-[200px] rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                <input type="date" name="due_date"
                       class="rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-600 text-white text-sm font-medium">
                    {{ __('ourtask.tasks.add_task') }}
                </button>
            </form>
        </div>
    @endif

    @if($tasks->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 dark:border-white/15 p-8 text-center text-sm text-gray-500 dark:text-gray-400">
            {{ __('ourtask.tasks.empty') }}
        </div>
    @else
        <div class="space-y-3">
            @foreach($tasks as $task)
                @include('tasks.partials.task-item', ['task' => $task, 'activeProjects' => $activeProjects])
            @endforeach
        </div>
    @endif
</x-app-layout>
