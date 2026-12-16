<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h1 class="font-headline text-headline-md tracking-tight text-light-on-surface dark:text-dark-on-surface truncate">{{ $task->title }}</h1>
            <a href="{{ route('tasks.index', ['view' => 'inbox']) }}"
               class="inline-flex items-center gap-1 font-label text-label-lg text-brand-purple dark:text-dark-primary hover:underline shrink-0">
                <x-icon name="arrow_back" class="w-4 h-4" />
                <span>{{ __('ourtask.nav.inbox') }}</span>
            </a>
        </div>
    </x-slot>

    <x-error-state :errors="$errors" />

    @include('tasks.partials.task-item', ['task' => $task, 'activeProjects' => $activeProjects])
</x-app-layout>
