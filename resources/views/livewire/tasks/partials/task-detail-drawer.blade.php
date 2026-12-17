@if ($selectedTask !== null)
    @php
        $subProgress = $selectedTask->subtaskProgress();
        $deleteDetailConfirm = $selectedTask->project_id !== null
            ? __('ourtask.tasks.delete_project_task_confirm', ['project' => $selectedTask->project?->name ?? ''])
            : __('ourtask.tasks.delete_confirm');
    @endphp
    <div class="fixed inset-0 z-50 flex justify-end bg-black/50" role="dialog" aria-modal="true" aria-labelledby="task-detail-drawer-title">
        <div class="fixed inset-0" wire:click="closeDetail"></div>

        <div class="relative z-10 w-full sm:max-w-lg h-full bg-light-surface dark:bg-dark-surface border-l border-light-border dark:border-dark-border shadow-2xl overflow-y-auto flex flex-col">
            {{-- Sticky Drawer Header --}}
            <div class="sticky top-0 z-20 flex items-center justify-between gap-3 px-5 py-4 border-b border-light-border dark:border-dark-border bg-light-surface/95 dark:bg-dark-surface/95 backdrop-blur">
                <div class="flex items-center gap-2 min-w-0">
                    <button
                        type="button"
                        wire:click="toggleComplete({{ $selectedTask->id }})"
                        class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition {{ $selectedTask->isCompleted() ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border hover:border-[#7655D9]' }}"
                    >
                        @if ($selectedTask->isCompleted())
                            <x-icon name="check" class="w-3.5 h-3.5" />
                        @endif
                    </button>
                    <h2 id="task-detail-drawer-title" class="text-sm font-bold text-light-on-surface dark:text-dark-on-surface truncate">
                        {{ __('ourtask.tasks.detail_title') }}
                    </h2>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="{{ route('tasks.show', $selectedTask) }}"
                       class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition">
                        {{ __('ourtask.tasks.open_page') }}
                    </a>
                    <button
                        type="button"
                        wire:click="closeDetail"
                        aria-label="{{ __('ourtask.actions.close') }}"
                        class="p-1.5 rounded-lg text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition"
                    >
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>
            </div>

            {{-- Drawer Body --}}
            <div wire:key="task-detail-body-{{ $selectedTask->id }}" class="p-5 space-y-5 flex-1">
                {{-- Title --}}
                <div class="space-y-1">
                    <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ __('ourtask.tasks.title_label') }}
                    </label>
                    <input
                        type="text"
                        wire:model.blur="detailTitle"
                        wire:change="saveDetail"
                        class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-base font-bold text-light-on-surface dark:text-dark-on-surface px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                    >
                </div>

                {{-- Description --}}
                <div class="space-y-1">
                    <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ __('ourtask.tasks.description') }}
                    </label>
                    <textarea
                        rows="2"
                        wire:model.blur="detailDescription"
                        wire:change="saveDetail"
                        placeholder="{{ __('ourtask.tasks.description_placeholder') }}"
                        class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                    ></textarea>
                </div>

                {{-- Status & Priority --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1 text-xs">
                        <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.status') }}</span>
                        <x-custom-select
                            model="detailStatus"
                            :options="$statusOptions"
                            onChange="saveDetail"
                            minWidth="w-full"
                            ariaLabel="{{ __('ourtask.tasks.status') }}"
                        />
                    </div>

                    <div class="flex flex-col gap-1 text-xs">
                        <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.priority') }}</span>
                        <x-custom-select
                            model="detailPriority"
                            :options="$priorityOptions"
                            onChange="saveDetail"
                            minWidth="w-full"
                            ariaLabel="{{ __('ourtask.tasks.priority') }}"
                        />
                    </div>
                </div>

                {{-- Scheduled Date & Due Date --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1 text-xs">
                        <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.scheduled_date') }}</span>
                        <x-custom-date-picker
                            model="detailScheduledDate"
                            placeholder="{{ __('ourtask.tasks.set_scheduled_date') }}"
                            onChange="saveDetail"
                        />
                    </div>

                    <div class="flex flex-col gap-1 text-xs">
                        <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.due_date') }}</span>
                        <x-custom-date-picker
                            model="detailDueDate"
                            placeholder="{{ __('ourtask.tasks.set_due_date') }}"
                            onChange="saveDetail"
                        />
                    </div>
                </div>

                {{-- Project & Recurring --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1 text-xs">
                        <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.project') }}</span>
                        <x-custom-select
                            model="detailProjectId"
                            :options="$projectOptions"
                            onChange="saveDetail"
                            minWidth="w-full"
                            ariaLabel="{{ __('ourtask.tasks.project') }}"
                        />
                    </div>

                    <div class="flex flex-col gap-1 text-xs">
                        <span class="font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.tasks.recurring_label') }}</span>
                        <x-custom-select
                            model="detailRecurrence"
                            :options="$recurrenceOptions"
                            onChange="saveDetail"
                            minWidth="w-full"
                            ariaLabel="{{ __('ourtask.tasks.recurring_label') }}"
                        />
                    </div>
                </div>

                {{-- Labels --}}
                <div class="space-y-2">
                    <span class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ __('ourtask.tasks.labels_label') }}
                    </span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach ($detailLabels as $labelIdx => $label)
                            <span wire:key="detail-label-{{ $labelIdx }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                                <span>#{{ $label }}</span>
                                <button type="button" wire:click="removeDetailLabel({{ $labelIdx }})" class="hover:text-[#E05260] transition" aria-label="Remove label">&times;</button>
                            </span>
                        @endforeach
                    </div>
                    <form wire:submit="addDetailLabel" class="flex items-center gap-2">
                        <input
                            type="text"
                            wire:model="newDetailLabel"
                            placeholder="{{ __('ourtask.tasks.add_label_placeholder') }}"
                            class="flex-1 rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-1.5 focus:border-[#7655D9] focus:ring-[#7655D9]"
                        >
                        <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] hover:opacity-90 transition">
                            {{ __('ourtask.tasks.add_label_btn') }}
                        </button>
                    </form>
                </div>

                {{-- Notes --}}
                <div class="space-y-1">
                    <label class="block text-xs font-semibold text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        {{ __('ourtask.tasks.notes_label') }}
                    </label>
                    <textarea
                        rows="3"
                        wire:model.blur="detailNotes"
                        wire:change="saveDetail"
                        placeholder="{{ __('ourtask.tasks.notes_placeholder') }}"
                        class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-sm text-light-on-surface dark:text-dark-on-surface px-3.5 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                    ></textarea>
                </div>

                {{-- Subtasks Checklist with Progress Bar --}}
                <div class="rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle/40 dark:bg-dark-surface-subtle/30 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-light-on-surface dark:text-dark-on-surface">
                            {{ __('ourtask.tasks.subtasks') }} ({{ $subProgress['completed'] }}/{{ $subProgress['total'] }})
                        </h4>
                        <span class="text-xs font-semibold tabular-nums text-[#25B987]">
                            {{ $subProgress['percent'] }}%
                        </span>
                    </div>

                    <div class="w-full h-2 rounded-full bg-light-surface-subtle dark:bg-dark-surface-subtle overflow-hidden">
                        <div class="h-full rounded-full bg-[#25B987] transition-all duration-300" style="width: {{ $subProgress['percent'] }}%"></div>
                    </div>

                    @if ($selectedTask->subtasks->isNotEmpty())
                        <div class="space-y-1.5">
                            @foreach ($selectedTask->subtasks as $subtask)
                                <div wire:key="detail-subtask-{{ $subtask->id }}" class="flex items-center gap-2.5 rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border px-3 py-2">
                                    <button
                                        type="button"
                                        wire:click="toggleSubtaskComplete({{ $subtask->id }})"
                                        class="w-4 h-4 rounded border flex items-center justify-center shrink-0 transition {{ $subtask->isCompleted() ? 'bg-[#25B987] border-[#25B987] text-white' : 'border-light-border dark:border-dark-border hover:border-[#7655D9]' }}"
                                    >
                                        @if ($subtask->isCompleted())
                                            <x-icon name="check" class="w-3 h-3" />
                                        @endif
                                    </button>
                                    <span class="flex-1 text-xs {{ $subtask->isCompleted() ? 'line-through text-light-on-surface-muted dark:text-dark-on-surface-muted' : 'text-light-on-surface dark:text-dark-on-surface' }}">
                                        {{ $subtask->title }}
                                    </span>
                                    <button
                                        type="button"
                                        wire:click="deleteSubtask({{ $subtask->id }})"
                                        class="p-1 rounded text-light-on-surface-muted hover:text-[#E05260] transition"
                                        title="{{ __('ourtask.tasks.delete') }}"
                                    >
                                        <x-icon name="close" class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form wire:submit="addDetailSubtask" class="flex items-center gap-2 pt-1">
                        <input
                            type="text"
                            wire:model="newDetailSubtaskTitle"
                            placeholder="{{ __('ourtask.tasks.subtask_placeholder') }}"
                            class="flex-1 min-w-0 rounded-xl border border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface text-xs text-light-on-surface dark:text-dark-on-surface px-3 py-2 focus:border-[#7655D9] focus:ring-[#7655D9]"
                        >
                        <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-[#7655D9] text-white hover:opacity-95 transition shrink-0">
                            {{ __('ourtask.tasks.add_subtask') }}
                        </button>
                    </form>
                </div>

                {{-- Attachments Placeholder (Coming Soon) --}}
                <div class="rounded-xl border border-dashed border-light-border dark:border-dark-border p-3.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18.97 3.659a2.25 2.25 0 0 0-3.182 0l-10.94 10.94a3.75 3.75 0 1 0 5.304 5.303l7.693-7.693a.75.75 0 0 1 1.06 1.06l-7.693 7.693a5.25 5.25 0 1 1-7.424-7.424l10.939-10.94a3.75 3.75 0 1 1 5.303 5.304L9.097 18.835l-.008.008-.007.007-.002.002-.003.002A2.25 2.25 0 0 1 5.91 15.66l7.81-7.81a.75.75 0 0 1 1.061 1.06l-7.81 7.81a.75.75 0 0 0 1.054 1.068L18.97 6.84a2.25 2.25 0 0 0 0-3.182Z" clip-rule="evenodd" />
                        </svg>
                        <span class="font-medium">{{ __('ourtask.tasks.attachments_label') }}</span>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]">
                        {{ __('ourtask.tasks.coming_soon') }}
                    </span>
                </div>
            </div>

            {{-- Sticky Drawer Footer --}}
            <div class="sticky bottom-0 z-20 flex items-center justify-between gap-2 px-5 py-3.5 border-t border-light-border dark:border-dark-border bg-light-surface/95 dark:bg-dark-surface/95 backdrop-blur">
                <button
                    type="button"
                    wire:click="deleteTask({{ $selectedTask->id }})"
                    wire:confirm="{{ $deleteDetailConfirm }}"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] transition"
                >
                    {{ __('ourtask.tasks.delete') }}
                </button>

                <button
                    type="button"
                    wire:click="saveDetail"
                    class="px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm hover:opacity-95 transition"
                >
                    {{ __('ourtask.tasks.save_changes') }}
                </button>
            </div>
        </div>
    </div>
@endif
