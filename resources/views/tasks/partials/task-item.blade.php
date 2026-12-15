@props(['task', 'activeProjects' => collect()])

@php
    $isCompleted = $task->isCompleted();
    $priorityColors = [
        'high' => 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300',
        'medium' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
        'low' => 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300',
        'none' => 'hidden',
    ];
@endphp

<div x-data="{ editing: false, showSubtasks: {{ $task->subtasks->isNotEmpty() ? 'true' : 'false' }} }"
     class="rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-4 shadow-sm transition">
    <div class="flex items-start gap-3">
        <!-- Complete / Reopen Toggle -->
        <form method="POST" action="{{ $isCompleted ? route('tasks.reopen', $task) : route('tasks.complete', $task) }}" class="pt-0.5">
            @csrf
            @method('PATCH')
            <button type="submit"
                    aria-label="{{ $isCompleted ? __('ourtask.tasks.reopen') : __('ourtask.tasks.complete') }}"
                    class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition {{ $isCompleted ? 'bg-accent border-accent text-white' : 'border-gray-300 dark:border-gray-600 hover:border-primary' }}">
                @if($isCompleted)
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                @endif
            </button>
        </form>

        <!-- Task Content -->
        <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('tasks.show', $task) }}"
                   class="font-medium text-sm sm:text-base hover:text-primary transition {{ $isCompleted ? 'line-through text-gray-400 dark:text-gray-500' : '' }}">
                    {{ $task->title }}
                </a>

                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button"
                            @click="showSubtasks = !showSubtasks"
                            class="px-2 py-1 rounded text-xs font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5">
                        {{ __('ourtask.tasks.subtasks') }} ({{ $task->subtasks->count() }})
                    </button>
                    <button type="button"
                            @click="editing = !editing"
                            class="px-2 py-1 rounded text-xs font-medium text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5">
                        {{ __('ourtask.tasks.edit_task') }}
                    </button>
                    <form method="POST" action="{{ route('tasks.destroy', $task) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-2 py-1 rounded text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10">
                            {{ __('ourtask.tasks.delete') }}
                        </button>
                    </form>
                </div>
            </div>

            @if($task->description)
                <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400 line-clamp-2">{{ $task->description }}</p>
            @endif

            <!-- Meta Badges -->
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                @if($task->due_date)
                    <span class="px-2 py-0.5 rounded bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300">
                        {{ $task->due_date->format('Y-m-d') }}
                    </span>
                @endif

                @if($task->priority->value !== 'none')
                    <span class="px-2 py-0.5 rounded font-medium {{ $priorityColors[$task->priority->value] ?? '' }}">
                        {{ __('ourtask.tasks.priorities.' . $task->priority->value) }}
                    </span>
                @endif

                @if($task->project)
                    <a href="{{ route('projects.show', $task->project) }}"
                       class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-gray-100 dark:bg-white/10 text-gray-700 dark:text-gray-300 hover:opacity-80">
                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $task->project->color }}"></span>
                        <span>{{ $task->project->name }}</span>
                    </a>
                @endif
            </div>

            <!-- Inline Edit Form -->
            <div x-show="editing" x-transition class="mt-4 pt-4 border-t border-gray-200 dark:border-white/10" style="display: none;">
                <form method="POST" action="{{ route('tasks.update', $task) }}" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <input type="text" name="title" value="{{ $task->title }}" required maxlength="255"
                                   class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                        </div>
                        <div class="sm:col-span-2">
                            <textarea name="description" rows="2" placeholder="{{ __('ourtask.tasks.description_placeholder') }}"
                                      class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">{{ $task->description }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.tasks.due_date') }}</label>
                            <input type="date" name="due_date" value="{{ $task->due_date?->format('Y-m-d') }}"
                                   class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.tasks.priority') }}</label>
                            <select name="priority" class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                                @foreach(\App\Enums\TaskPriority::cases() as $priority)
                                    <option value="{{ $priority->value }}" @selected($task->priority === $priority)>
                                        {{ __('ourtask.tasks.priorities.' . $priority->value) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.tasks.status') }}</label>
                            <select name="status" class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                                @foreach(\App\Enums\TaskStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected($task->status === $status)>
                                        {{ __('ourtask.tasks.statuses.' . $status->value) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">{{ __('ourtask.tasks.project') }}</label>
                            <select name="project_id" class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-sm">
                                <option value="">{{ __('ourtask.tasks.inbox_option') }}</option>
                                @foreach($activeProjects as $proj)
                                    <option value="{{ $proj->id }}" @selected($task->project_id === $proj->id)>{{ $proj->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="editing = false"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5">
                            {{ __('ourtask.tasks.cancel') }}
                        </button>
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium bg-primary hover:bg-primary-600 text-white">
                            {{ __('ourtask.tasks.save_changes') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- 1-Level Subtasks Section -->
            <div x-show="showSubtasks" x-transition class="mt-3 pl-4 border-l-2 border-gray-200 dark:border-white/10 space-y-2" style="display: none;">
                @foreach($task->subtasks as $subtask)
                    <div class="flex items-center justify-between gap-2 py-1 text-sm">
                        <div class="flex items-center gap-2 min-w-0">
                            <form method="POST" action="{{ $subtask->isCompleted() ? route('tasks.reopen', $subtask) : route('tasks.complete', $subtask) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="w-4 h-4 rounded-full border flex items-center justify-center {{ $subtask->isCompleted() ? 'bg-accent border-accent text-white' : 'border-gray-300 dark:border-gray-600' }}">
                                    @if($subtask->isCompleted())
                                        <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    @endif
                                </button>
                            </form>
                            <span class="truncate {{ $subtask->isCompleted() ? 'line-through text-gray-400 dark:text-gray-500' : '' }}">
                                {{ $subtask->title }}
                            </span>
                        </div>
                        <form method="POST" action="{{ route('tasks.destroy', $subtask) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-red-500 hover:underline">{{ __('ourtask.tasks.delete') }}</button>
                        </form>
                    </div>
                @endforeach

                <!-- Quick Add Subtask -->
                <form method="POST" action="{{ route('tasks.store') }}" class="flex items-center gap-2 pt-1">
                    @csrf
                    <input type="hidden" name="parent_task_id" value="{{ $task->id }}">
                    @if($task->project_id)
                        <input type="hidden" name="project_id" value="{{ $task->project_id }}">
                    @endif
                    <input type="text" name="title" required maxlength="255"
                           placeholder="{{ __('ourtask.tasks.subtask_placeholder') }}"
                           class="flex-1 rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark text-xs py-1.5">
                    <button type="submit"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20">
                        {{ __('ourtask.tasks.add_subtask') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
