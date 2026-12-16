@php
    $isCompleted = $task->isCompleted();
    $isEditing = $editingTaskId === $task->id;
    $showSub = $expandedSubtasks[$task->id] ?? $task->subtasks->isNotEmpty();
    $priorityColors = [
        'high' => 'bg-danger-bg text-danger-text',
        'medium' => 'bg-warning-bg text-warning-text',
        'low' => 'bg-info-bg text-info-text',
        'none' => 'hidden',
    ];
@endphp

<div wire:key="task-row-{{ $task->id }}"
     class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-gutter-lg hover:bg-light-lavender-card/50 dark:hover:bg-dark-lavender-card/40 transition-colors duration-state-change">
    <div class="flex items-start gap-gutter-md">
        <!-- Complete / Reopen Toggle -->
        <button type="button"
                wire:click="toggleComplete({{ $task->id }})"
                wire:loading.attr="disabled"
                wire:target="toggleComplete({{ $task->id }})"
                aria-label="{{ $isCompleted ? __('ourtask.tasks.reopen') : __('ourtask.tasks.complete') }}"
                class="mt-0.5 w-5 h-5 rounded-sm border flex items-center justify-center transition-colors duration-state-change disabled:opacity-50 {{ $isCompleted ? 'bg-accent-emerald border-accent-emerald text-white' : 'border-light-border dark:border-dark-border hover:border-brand-purple' }}">
            @if($isCompleted)
                <x-icon name="check" class="w-3.5 h-3.5" />
            @endif
        </button>

        <!-- Task Content -->
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-col min-w-0">
                    <a href="{{ route('tasks.show', $task) }}"
                       class="font-label text-label-lg hover:text-brand-purple dark:hover:text-dark-primary transition-colors {{ $isCompleted ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                        {{ $task->title }}
                    </a>
                    @if($task->project)
                        <a href="{{ route('projects.show', $task->project) }}"
                           class="inline-flex items-center gap-1.5 font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-brand-purple mt-0.5">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $task->project->color }}"></span>
                            <span>{{ $task->project->name }}</span>
                        </a>
                    @endif
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if($task->priority->value !== 'none')
                        <span class="inline-flex items-center gap-1 px-gutter-md py-gutter-xs rounded-full font-label text-label-md {{ $priorityColors[$task->priority->value] ?? '' }}">
                            @if($task->priority->value === 'high')
                                <x-icon name="local_fire_department" class="w-3.5 h-3.5" />
                            @endif
                            <span>{{ __('ourtask.tasks.priorities.' . $task->priority->value) }}</span>
                        </span>
                    @endif

                    @if($task->due_date)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted font-body text-body-sm tabular-nums">
                            <x-icon name="calendar_today" class="w-3.5 h-3.5" />
                            <span>{{ $task->due_date->format('Y-m-d') }}</span>
                        </span>
                    @endif

                    <button type="button"
                            wire:click="toggleSubtasks({{ $task->id }})"
                            class="px-2 py-1 rounded-md font-label text-label-md text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors">
                        {{ __('ourtask.tasks.subtasks') }} ({{ $task->subtasks->count() }})
                    </button>
                    <button type="button"
                            wire:click="{{ $isEditing ? 'cancelEdit' : 'startEdit(' . $task->id . ')' }}"
                            class="px-2 py-1 rounded-md font-label text-label-md text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors">
                        {{ __('ourtask.tasks.edit_task') }}
                    </button>
                    <button type="button"
                            wire:click="deleteTask({{ $task->id }})"
                            wire:loading.attr="disabled"
                            wire:target="deleteTask({{ $task->id }})"
                            class="px-2 py-1 rounded-md font-label text-label-md text-danger-text hover:bg-danger-bg dark:hover:bg-danger-text/15 disabled:opacity-50 transition-colors">
                        {{ __('ourtask.tasks.delete') }}
                    </button>
                </div>
            </div>

            @if($task->description)
                <p class="mt-1 font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted line-clamp-2">{{ $task->description }}</p>
            @endif

            <!-- Inline Edit Form -->
            @if($isEditing)
                <div class="mt-4 pt-4 border-t border-light-border dark:border-dark-border">
                    <form wire:submit="updateTask" class="space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <input type="text" wire:model="editTitle" required maxlength="255"
                                       class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-md">
                            </div>
                            <div class="sm:col-span-2">
                                <textarea wire:model="editDescription" rows="2" placeholder="{{ __('ourtask.tasks.description_placeholder') }}"
                                          class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-md"></textarea>
                            </div>
                            <div>
                                <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.tasks.due_date') }}</label>
                                <input type="date" wire:model="editDueDate"
                                       class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                            </div>
                            <div>
                                <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.tasks.priority') }}</label>
                                <select wire:model="editPriority" class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                    @foreach(\App\Enums\TaskPriority::cases() as $priority)
                                        <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.tasks.status') }}</label>
                                <select wire:model="editStatus" class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                    @foreach(\App\Enums\TaskStatus::cases() as $status)
                                        <option value="{{ $status->value }}">{{ __('ourtask.tasks.statuses.' . $status->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mb-1">{{ __('ourtask.tasks.project') }}</label>
                                <select wire:model="editProjectId" class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                    <option value="">{{ __('ourtask.tasks.inbox_option') }}</option>
                                    @foreach($activeProjects as $proj)
                                        <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2">
                            <x-secondary-button wire:click="cancelEdit">
                                {{ __('ourtask.tasks.cancel') }}
                            </x-secondary-button>
                            <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="updateTask">
                                {{ __('ourtask.tasks.save_changes') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- 1-Level Subtasks Section -->
            @if($showSub)
                <div class="mt-3 pl-4 border-l-2 border-light-border dark:border-dark-border space-y-2">
                    @foreach($task->subtasks as $subtask)
                        <div wire:key="subtask-{{ $subtask->id }}" class="flex items-center justify-between gap-2 py-1 text-body-sm">
                            <div class="flex items-center gap-2 min-w-0">
                                <button type="button"
                                        wire:click="toggleSubtaskComplete({{ $subtask->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleSubtaskComplete({{ $subtask->id }})"
                                        class="w-4 h-4 rounded-sm border flex items-center justify-center disabled:opacity-50 {{ $subtask->isCompleted() ? 'bg-accent-emerald border-accent-emerald text-white' : 'border-light-border dark:border-dark-border hover:border-brand-purple' }}">
                                    @if($subtask->isCompleted())
                                        <x-icon name="check" class="w-2.5 h-2.5" />
                                    @endif
                                </button>
                                <span class="truncate {{ $subtask->isCompleted() ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                    {{ $subtask->title }}
                                </span>
                            </div>
                            <button type="button"
                                    wire:click="deleteSubtask({{ $subtask->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="deleteSubtask({{ $subtask->id }})"
                                    class="font-label text-label-sm text-danger-text hover:underline disabled:opacity-50">
                                {{ __('ourtask.tasks.delete') }}
                            </button>
                        </div>
                    @endforeach

                    <!-- Quick Add Subtask -->
                    <form wire:submit="addSubtask({{ $task->id }})" class="flex items-center gap-2 pt-1">
                        <input type="text"
                               wire:model="subtaskTitles.{{ $task->id }}"
                               required
                               maxlength="255"
                               placeholder="{{ __('ourtask.tasks.subtask_placeholder') }}"
                               class="flex-1 rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm py-1.5">
                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="addSubtask({{ $task->id }})"
                                class="px-3 py-1.5 rounded-lg font-label text-label-md bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary hover:opacity-80 disabled:opacity-50">
                            {{ __('ourtask.tasks.add_subtask') }}
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
