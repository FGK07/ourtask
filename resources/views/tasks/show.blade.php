<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h1 class="text-xl font-bold tracking-tight truncate">{{ $task->title }}</h1>
            <a href="{{ route('tasks.index', ['view' => 'inbox']) }}"
               class="text-sm font-medium text-primary hover:underline">
                {{ __('ourtask.nav.inbox') }}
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

    @include('tasks.partials.task-item', ['task' => $task, 'activeProjects' => $activeProjects])
</x-app-layout>
