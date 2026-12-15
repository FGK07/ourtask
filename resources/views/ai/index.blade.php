<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-ink-light dark:text-ink-dark">{{ __('ourtask.ai.title') }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ __('ourtask.ai.subtitle') }}</p>
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-primary/10 text-primary dark:bg-primary/20">
                <span>{{ __('ourtask.ai.quota_badge', ['used' => $quota['used'], 'limit' => $quota['limit'], 'remaining' => $quota['remaining']]) }}</span>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6" x-data="{ feature: '{{ old('feature_key', 'task_assistant') }}' }">
        <!-- Privacy Notice -->
        <div class="rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 px-4 py-3 text-xs text-amber-800 dark:text-amber-200">
            {{ __('ourtask.ai.privacy_notice') }}
        </div>

        <!-- Error Banner (429 / Timeout / Entitlement) -->
        @if ($errors->has('ai'))
            <div class="rounded-xl border border-red-200 dark:border-red-500/30 bg-red-50 dark:bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                {{ $errors->first('ai') }}
            </div>
        @endif

        <!-- AI Prompt Form -->
        <div class="rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-5 shadow-sm">
            <form method="POST" action="{{ route('ai.generate') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="feature_key" class="block text-sm font-medium mb-1">{{ __('ourtask.ai.feature_label') }}</label>
                        <select id="feature_key" name="feature_key" x-model="feature"
                                class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm">
                            @foreach (\App\Enums\AiFeature::cases() as $aiFeature)
                                <option value="{{ $aiFeature->value }}"
                                    @if($aiFeature === \App\Enums\AiFeature::HabitCoach && $activeHabitsCount === 0) disabled @endif>
                                    {{ __('ourtask.ai.features.' . $aiFeature->value) }}
                                </option>
                            @endforeach
                        </select>
                        @error('feature_key')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Task Breakdown selector -->
                    <div x-show="feature === 'task_breakdown'" style="display: none;">
                        <label for="task_id" class="block text-sm font-medium mb-1">{{ __('ourtask.ai.task_select_label') }}</label>
                        <select id="task_id" name="task_id"
                                class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm">
                            <option value="">--</option>
                            @foreach ($rootTasks as $rootTask)
                                <option value="{{ $rootTask->id }}" @selected((string) old('task_id') === (string) $rootTask->id)>
                                    {{ $rootTask->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('task_id')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Daily Planner work hours -->
                    <div x-show="feature === 'daily_planner'" style="display: none;">
                        <label for="work_hours" class="block text-sm font-medium mb-1">{{ __('ourtask.ai.work_hours_label') }}</label>
                        <input id="work_hours" type="number" name="work_hours" min="1" max="16" value="{{ old('work_hours', 8) }}"
                               class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm">
                    </div>

                    <!-- Insights date range -->
                    <div x-show="feature === 'insights'" class="grid grid-cols-2 gap-2" style="display: none;">
                        <div>
                            <label for="date_from" class="block text-xs font-medium mb-1">{{ __('ourtask.ai.date_from_label') }}</label>
                            <input id="date_from" type="date" name="date_from" value="{{ old('date_from', now()->subDays(6)->toDateString()) }}"
                                   class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm">
                        </div>
                        <div>
                            <label for="date_to" class="block text-xs font-medium mb-1">{{ __('ourtask.ai.date_to_label') }}</label>
                            <input id="date_to" type="date" name="date_to" value="{{ old('date_to', now()->toDateString()) }}"
                                   class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="prompt" class="block text-sm font-medium mb-1">{{ __('ourtask.ai.prompt_label') }}</label>
                    <textarea id="prompt" name="prompt" rows="3" maxlength="2000"
                              placeholder="{{ __('ourtask.ai.prompt_placeholder') }}"
                              class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm">{{ old('prompt') }}</textarea>
                    @error('prompt')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-lg text-sm font-semibold bg-primary hover:bg-primary-600 text-white transition shadow-sm">
                        {{ __('ourtask.ai.generate_btn') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Pending Drafts Review Cards -->
        <div class="space-y-4">
            <h2 class="text-base font-semibold text-ink-light dark:text-ink-dark">{{ __('ourtask.ai.pending_drafts') }}</h2>

            @forelse ($drafts as $draft)
                @php
                    $payload = $draft->proposed_payload ?? [];
                    $itemKey = match ($draft->feature_key) {
                        'task_assistant' => 'tasks',
                        'task_breakdown' => 'subtasks',
                        'daily_planner' => 'plan_items',
                        'insights' => 'suggested_tasks',
                        'habit_coach' => 'suggested_habits',
                        default => 'tasks',
                    };
                    $items = $payload[$itemKey] ?? [];
                @endphp

                <div x-data='{
                        items: @json($items),
                        removeItem(index) {
                            this.items.splice(index, 1);
                        }
                     }'
                     class="rounded-xl bg-white dark:bg-[#1A1826] border border-primary/30 dark:border-primary/40 p-5 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 dark:border-white/10 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary dark:bg-primary/20">
                                {{ __('ourtask.ai.features.' . $draft->feature_key) }}
                            </span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ __('ourtask.ai.expires_at', ['time' => $draft->expires_at->diffForHumans()]) }}
                            </span>
                        </div>

                        <form method="POST" action="{{ route('ai.drafts.discard', $draft) }}">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10">
                                {{ __('ourtask.ai.discard_btn') }}
                            </button>
                        </form>
                    </div>

                    @if (! empty($payload['summary']))
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ $payload['summary'] }}</p>
                    @endif

                    <!-- Insights / Habit Coach Textual Tips -->
                    @if (! empty($payload['highlights']))
                        <ul class="list-disc list-inside text-xs text-gray-600 dark:text-gray-400 space-y-1">
                            @foreach ($payload['highlights'] as $highlight)
                                <li>{{ $highlight }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if (! empty($payload['coaching_tips']))
                        <ul class="list-disc list-inside text-xs text-gray-600 dark:text-gray-400 space-y-1">
                            @foreach ($payload['coaching_tips'] as $tip)
                                <li>{{ $tip }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <!-- Editable Draft Items Form (Confirm & Save) -->
                    <form method="POST" action="{{ route('ai.drafts.confirm', $draft) }}" class="space-y-3">
                        @csrf

                        <template x-for="(item, index) in items" :key="index">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 p-3 rounded-lg bg-surface-light dark:bg-[#12111A] border border-gray-200 dark:border-white/10">
                                @if ($itemKey === 'suggested_habits')
                                    <input type="text" :name="`{{ $itemKey }}[${index}][name]`" x-model="item.name" required
                                           class="flex-1 rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#1A1826] dark:text-ink-dark text-sm">
                                    <select :name="`{{ $itemKey }}[${index}][frequency_type]`" x-model="item.frequency_type"
                                            class="rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#1A1826] dark:text-ink-dark text-xs">
                                        <option value="daily">{{ __('ourtask.habits.daily') }}</option>
                                        <option value="weekdays">{{ __('ourtask.habits.weekdays') }}</option>
                                    </select>
                                @else
                                    <input type="text" :name="`{{ $itemKey }}[${index}][title]`" x-model="item.title" required
                                           class="flex-1 rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#1A1826] dark:text-ink-dark text-sm">
                                    <template x-if="item.task_id !== undefined">
                                        <input type="hidden" :name="`{{ $itemKey }}[${index}][task_id]`" :value="item.task_id">
                                    </template>
                                    <template x-if="item.project_id !== undefined">
                                        <input type="hidden" :name="`{{ $itemKey }}[${index}][project_id]`" :value="item.project_id">
                                    </template>
                                    <select :name="`{{ $itemKey }}[${index}][priority]`" x-model="item.priority"
                                            class="rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#1A1826] dark:text-ink-dark text-xs">
                                        @foreach (\App\Enums\TaskPriority::cases() as $priority)
                                            <option value="{{ $priority->value }}">{{ __('ourtask.tasks.priorities.' . $priority->value) }}</option>
                                        @endforeach
                                    </select>
                                    @if (in_array($itemKey, ['tasks', 'subtasks'], true))
                                        <input type="date" :name="`{{ $itemKey }}[${index}][due_date]`" x-model="item.due_date"
                                               class="rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#1A1826] dark:text-ink-dark text-xs">
                                    @endif
                                @endif

                                <button type="button" @click="removeItem(index)"
                                        class="px-2.5 py-1.5 rounded-lg text-xs text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400">
                                    {{ __('ourtask.ai.remove_item') }}
                                </button>
                            </div>
                        </template>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="submit"
                                    class="px-4 py-2 rounded-lg text-sm font-semibold bg-accent hover:bg-accent-600 text-white transition shadow-sm">
                                {{ __('ourtask.ai.confirm_btn') }}
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="rounded-xl bg-white dark:bg-[#1A1826] border border-gray-200 dark:border-white/10 p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    {{ __('ourtask.ai.no_drafts') }}
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
