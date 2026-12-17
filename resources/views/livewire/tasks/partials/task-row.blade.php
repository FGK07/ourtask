@php
    $isCompleted = $task->isCompleted();
    $isSelectedBulk = in_array($task->id, $selectedTaskIds ?? [], true);
    $showSub = $expandedSubtasks[$task->id] ?? false;
    $subProgress = $task->subtaskProgress();
    $labels = is_array($task->labels) ? $task->labels : [];

    $priorityColors = [
        'urgent' => 'bg-[#FFE5E8] dark:bg-[#4A1820] text-[#D12C3E] dark:text-[#FF8A96] ring-1 ring-[#D12C3E]/20',
        'high' => 'bg-[#FFF0F1] dark:bg-[#3D1B22] text-[#E05260]',
        'medium' => 'bg-[#FFF8EB] dark:bg-[#3B2E17] text-[#D99016]',
        'low' => 'bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]',
        'none' => 'hidden',
    ];

    $statusColors = [
        'todo' => 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted',
        'in_progress' => 'bg-info-bg text-info-text',
        'completed' => 'bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]',
    ];

    $deleteConfirmMsg = $task->project_id !== null
        ? __('ourtask.tasks.delete_project_task_confirm', ['project' => $task->project?->name ?? ''])
        : __('ourtask.tasks.delete_confirm');
@endphp

<div wire:key="task-row-{{ $task->id }}"
     class="group rounded-xl bg-light-surface dark:bg-dark-surface border {{ $isSelectedBulk ? 'border-[#7655D9] ring-1 ring-[#7655D9]/30' : 'border-light-border dark:border-dark-border' }} p-3.5 sm:p-4 hover:border-[#D4C5FF] dark:hover:border-[#5033A9] transition-colors duration-150">
    <div class="flex items-start gap-2.5 sm:gap-3">
        {{-- Bulk Selection Checkbox (square, visible on hover / select mode / when any item selected) --}}
        <div
            class="mt-1 shrink-0 transition-opacity duration-150"
            :class="(selectMode || {{ count($selectedTaskIds ?? []) > 0 ? 'true' : 'false' }}) ? 'opacity-100' : 'opacity-0 pointer-events-none sm:group-hover:opacity-100 sm:group-hover:pointer-events-auto'"
            x-show="selectMode || {{ count($selectedTaskIds ?? []) > 0 ? 'true' : 'false' }} || window.innerWidth >= 640"
        >
            <input
                type="checkbox"
                wire:click="toggleSelectTask({{ $task->id }})"
                @checked($isSelectedBulk)
                aria-label="{{ __('ourtask.tasks.select_task') }}"
                class="w-4 h-4 rounded-md border-light-border dark:border-dark-border text-[#7655D9] focus:ring-[#7655D9] cursor-pointer"
            >
        </div>

        {{-- Complete / Reopen Toggle (circular) --}}
        <button type="button"
                wire:click="toggleComplete({{ $task->id }})"
                wire:loading.attr="disabled"
                wire:target="toggleComplete({{ $task->id }})"
                aria-label="{{ $isCompleted ? __('ourtask.tasks.reopen') : __('ourtask.tasks.complete') }}"
                class="mt-0.5 w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors disabled:opacity-50 {{ $isCompleted ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-[#CFC9E8] dark:border-dark-border hover:border-[#7655D9]' }}">
            @if($isCompleted)
                <x-icon name="check" class="w-3.5 h-3.5" />
            @endif
        </button>

        {{-- Task Content --}}
        <div class="flex-1 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <button
                        type="button"
                        wire:click="openDetail({{ $task->id }})"
                        class="text-left font-label text-sm sm:text-[15px] font-semibold break-words hover:text-[#7655D9] dark:hover:text-[#D4C5FF] transition-colors {{ $isCompleted ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}"
                    >
                        {{ $task->title }}
                    </button>

                    @if($task->description)
                        <p class="mt-0.5 text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted line-clamp-2 break-words">
                            {{ $task->description }}
                        </p>
                    @endif
                </div>

                {{-- Quick Action Buttons --}}
                <div class="flex items-center gap-1 shrink-0 self-end sm:self-start">
                    <button type="button"
                            wire:click="toggleSubtasks({{ $task->id }})"
                            class="px-2 py-1 rounded-lg text-[11px] font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors">
                        {{ __('ourtask.tasks.subtasks') }} ({{ $subProgress['completed'] }}/{{ $subProgress['total'] }})
                    </button>
                    <button type="button"
                            wire:click="openDetail({{ $task->id }})"
                            class="px-2 py-1 rounded-lg text-[11px] font-semibold text-[#7655D9] dark:text-[#D4C5FF] hover:bg-[#F4F2FC] dark:hover:bg-[#2A2247] transition-colors">
                        {{ __('ourtask.tasks.details') }}
                    </button>
                    <button type="button"
                            wire:click="deleteTask({{ $task->id }})"
                            wire:confirm="{{ $deleteConfirmMsg }}"
                            wire:loading.attr="disabled"
                            wire:target="deleteTask({{ $task->id }})"
                            class="px-2 py-1 rounded-lg text-[11px] font-semibold text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] disabled:opacity-50 transition-colors">
                        {{ __('ourtask.tasks.delete') }}
                    </button>
                </div>
            </div>

            {{-- Metadata Badges --}}
            <div class="flex flex-wrap items-center gap-1.5 mt-2">
                @if(!$isCompleted)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $statusColors[$task->status->value] ?? $statusColors['todo'] }}">
                        {{ __('ourtask.tasks.statuses.' . $task->status->value) }}
                    </span>
                @endif

                @if($task->priority->value !== 'none')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $priorityColors[$task->priority->value] ?? '' }}">
                        {{ __('ourtask.tasks.priorities.' . $task->priority->value) }}
                    </span>
                @endif

                @if($task->scheduled_date && $task->scheduled_date?->toDateString() !== $task->due_date?->toDateString())
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] tabular-nums">
                        <x-icon name="schedule" class="w-3 h-3" />
                        <span>{{ $task->scheduled_date->format('d M') }}</span>
                    </span>
                @endif

                @if($task->due_date)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                        <x-icon name="calendar_today" class="w-3 h-3" />
                        <span>{{ $task->due_date->format('d M Y') }}</span>
                    </span>
                @endif

                @if($task->project)
                    <a href="{{ route('projects.show', $task->project) }}"
                       title="{{ $task->project->name }}"
                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:border-[#7655D9]">
                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $task->project->color }}"></span>
                        <span class="max-w-[260px] sm:max-w-[320px] truncate">{{ $task->project->name }}</span>
                    </a>
                @endif

                @if($subProgress['total'] > 0)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold tabular-nums bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]">
                        <span>{{ $subProgress['completed'] }}/{{ $subProgress['total'] }}</span>
                    </span>
                @endif

                @if($task->isRecurring())
                    <span title="{{ __('ourtask.tasks.recurrence.' . $task->recurrence_rule->value) }}"
                          class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                        <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M4.755 10.059a7.5 7.5 0 0 1 12.548-3.364l1.903 1.903h-3.183a.75.75 0 1 0 0 1.5h4.992a.75.75 0 0 0 .75-.75V4.356a.75.75 0 0 0-1.5 0v3.18l-1.9-1.9A9 9 0 0 0 3.306 9.67a.75.75 0 1 0 1.45.388Zm15.408 3.352a.75.75 0 0 0-.919.53 7.5 7.5 0 0 1-12.548 3.364l-1.902-1.903h3.183a.75.75 0 0 0 0-1.5H2.984a.75.75 0 0 0-.75.75v4.992a.75.75 0 0 0 1.5 0v-3.18l1.9 1.9a9 9 0 0 0 15.059-4.035.75.75 0 0 0-.53-.918Z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ __('ourtask.tasks.recurrence.' . $task->recurrence_rule->value) }}</span>
                    </span>
                @endif

                @foreach(array_slice($labels, 0, 3) as $label)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                        #{{ $label }}
                    </span>
                @endforeach
            </div>

            {{-- 1-Level Subtasks Section --}}
            @if($showSub)
                <div class="mt-3 pl-3 sm:pl-4 border-l-2 border-light-border dark:border-dark-border space-y-2">
                    @foreach($task->subtasks as $subtask)
                        <div wire:key="subtask-{{ $subtask->id }}" class="flex items-center justify-between gap-2 py-1 text-xs">
                            <div class="flex items-center gap-2 min-w-0">
                                <button type="button"
                                        wire:click="toggleSubtaskComplete({{ $subtask->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleSubtaskComplete({{ $subtask->id }})"
                                        class="w-4 h-4 rounded border flex items-center justify-center shrink-0 disabled:opacity-50 {{ $subtask->isCompleted() ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border hover:border-[#7655D9]' }}">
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
                                    class="text-[11px] font-semibold text-[#E05260] hover:underline disabled:opacity-50 shrink-0">
                                {{ __('ourtask.tasks.delete') }}
                            </button>
                        </div>
                    @endforeach

                    {{-- Quick Add Subtask --}}
                    <form wire:submit="addSubtask({{ $task->id }})" class="flex items-center gap-2 pt-1">
                        <input type="text"
                               wire:model="subtaskTitles.{{ $task->id }}"
                               required
                               maxlength="255"
                               placeholder="{{ __('ourtask.tasks.subtask_placeholder') }}"
                               class="flex-1 min-w-0 rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-xs py-1.5 px-2.5">
                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="addSubtask({{ $task->id }})"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-80 disabled:opacity-50 shrink-0">
                            {{ __('ourtask.tasks.add_subtask') }}
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
