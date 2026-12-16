<div>
    @if($open)
        <div x-data
             @keydown.escape.window="$wire.closeModal()"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="$wire.closeModal()"
                 class="w-full max-w-md rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-6 shadow-xl">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.nav.new_task') }}
                    </h3>
                    <button type="button"
                            wire:click="closeModal"
                            aria-label="Close"
                            class="text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface">
                        <x-icon name="close" class="w-5 h-5" />
                    </button>
                </div>

                <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.tasks.title') }}</label>
                        <input type="text"
                               wire:model="title"
                               required
                               maxlength="255"
                               autofocus
                               placeholder="{{ __('ourtask.tasks.quick_capture_placeholder') }}"
                               class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple text-body-md">
                        @error('title')
                            <p class="mt-1 font-body text-body-sm text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.tasks.due_date') }}</label>
                            <input type="date"
                                   wire:model="dueDate"
                                   class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                            @error('dueDate')
                                <p class="mt-1 font-body text-body-sm text-danger-text">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.tasks.priority') }}</label>
                            <select wire:model="priority"
                                    class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                                @foreach(\App\Enums\TaskPriority::cases() as $priorityCase)
                                    <option value="{{ $priorityCase->value }}">{{ __('ourtask.tasks.priorities.' . $priorityCase->value) }}</option>
                                @endforeach
                            </select>
                            @error('priority')
                                <p class="mt-1 font-body text-body-sm text-danger-text">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.tasks.project') }}</label>
                        <select wire:model="projectId"
                                class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface text-body-sm">
                            <option value="">{{ __('ourtask.tasks.inbox_option') }}</option>
                            @foreach($activeProjects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                            @endforeach
                        </select>
                        @error('projectId')
                            <p class="mt-1 font-body text-body-sm text-danger-text">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <x-secondary-button wire:click="closeModal">
                            {{ __('ourtask.tasks.cancel') }}
                        </x-secondary-button>
                        <x-primary-button type="submit" wire:loading.attr="disabled" wire:target="save">
                            {{ __('ourtask.tasks.add_task') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
