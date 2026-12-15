<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight">
                    {{ __('ourtask.nav.' . ($view === 'all' ? 'all_tasks' : $view)) }}
                </h1>
                @if($view === 'today')
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $localToday }}</p>
                @endif
            </div>

            @if($view === 'all')
                <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="view" value="all">
                    <select name="priority" class="rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">
                        <option value="">{{ __('ourtask.tasks.all_priorities') }}</option>
                        @foreach(\App\Enums\TaskPriority::cases() as $priority)
                            <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>
                                {{ __('ourtask.tasks.priorities.' . $priority->value) }}
                            </option>
                        @endforeach
                    </select>
                    <select name="project_id" class="rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">
                        <option value="">{{ __('ourtask.tasks.all_projects') }}</option>
                        @foreach($activeProjects as $proj)
                            <option value="{{ $proj->id }}" @selected((int) ($filters['project_id'] ?? 0) === $proj->id)>{{ $proj->name }}</option>
                        @endforeach
                    </select>
                    <label class="inline-flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-300">
                        <input type="checkbox" name="show_completed" value="1" @checked(!empty($filters['show_completed']))
                               class="rounded border-gray-300 text-primary focus:ring-primary">
                        <span>{{ __('ourtask.tasks.show_completed') }}</span>
                    </label>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-medium hover:bg-primary-600">
                        {{ __('ourtask.tasks.filter') }}
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <!-- Validation Errors -->
    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20 p-3 text-sm text-red-700 dark:text-red-300">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Quick Capture Form -->
    <div x-data="{ expanded: false }" class="mb-6 rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-4 shadow-sm">
        <form method="POST" action="{{ route('tasks.store') }}" class="space-y-3">
            @csrf
            <div class="flex items-center gap-2">
                <input type="text" name="title" required maxlength="255"
                       @focus="expanded = true"
                       placeholder="{{ __('ourtask.tasks.quick_capture_placeholder') }}"
                       class="flex-1 rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm">
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-600 text-white text-sm font-medium shrink-0">
                    {{ __('ourtask.tasks.add_task') }}
                </button>
            </div>

            <div x-show="expanded" x-transition class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1" style="display: none;">
                <div>
                    <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.tasks.due_date') }}</label>
                    <input type="date" name="due_date"
                           value="{{ $view === 'today' ? $localToday : '' }}"
                           class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.tasks.priority') }}</label>
                    <select name="priority" class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">
                        @foreach(\App\Enums\TaskPriority::cases() as $priority)
                            <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.tasks.project') }}</label>
                    <select name="project_id" class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs">
                        <option value="">{{ __('ourtask.tasks.inbox_option') }}</option>
                        @foreach($activeProjects as $proj)
                            <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>

    <!-- View Content -->
    @if($view === 'today')
        @if($overdue->isNotEmpty())
            <section class="mb-6">
                <h2 class="text-sm font-semibold text-red-600 dark:text-red-400 mb-3">
                    {{ __('ourtask.tasks.overdue') }} ({{ $overdue->count() }})
                </h2>
                <div class="space-y-3">
                    @foreach($overdue as $task)
                        @include('tasks.partials.task-item', ['task' => $task, 'activeProjects' => $activeProjects])
                    @endforeach
                </div>
            </section>
        @endif

        <section>
            <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                {{ __('ourtask.tasks.today_section') }} ({{ $tasks->count() }})
            </h2>
            @if($tasks->isEmpty() && $overdue->isEmpty())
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
        </section>
    @elseif($view === 'upcoming')
        @if($groupedTasks->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 dark:border-white/15 p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                {{ __('ourtask.tasks.empty') }}
            </div>
        @else
            <div class="space-y-6">
                @foreach($groupedTasks as $date => $dateTasks)
                    <section>
                        <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">{{ $date }}</h2>
                        <div class="space-y-3">
                            @foreach($dateTasks as $task)
                                @include('tasks.partials.task-item', ['task' => $task, 'activeProjects' => $activeProjects])
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    @else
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
    @endif
</x-app-layout>
