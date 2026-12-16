@php
    $isConversational = $featureKeyItem === 'other'
        || ($featureKeyItem === 'task_assistant' && empty($items));
@endphp

@if ($isConversational)
    {{-- Natural AI Conversational Chat Bubble (Other / Greeting without tasks) --}}
    @php
        $replyText = (string) ($payload['reply'] ?? $payload['summary'] ?? '');
        $bulletPoints = is_array($payload['bullet_points'] ?? null) ? $payload['bullet_points'] : [];
        $copyText = trim($replyText . (! empty($bulletPoints) ? "\n\n" . collect($bulletPoints)->map(fn ($bp) => '- ' . $bp)->implode("\n") : ''));
    @endphp
    <div
        wire:key="chat-ai-{{ $renderKey }}"
        x-data="{ copied: false }"
        class="flex items-start gap-3 max-w-2xl transition-all duration-200 ease-out"
    >
        <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0 mt-1">
            <x-icon name="auto_awesome" class="w-4 h-4" />
        </div>
        <div class="flex-1 bg-[var(--surface-secondary)] border border-[var(--border)] rounded-2xl rounded-tl-sm px-4 py-3.5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6242C4] dark:text-[#D4C5FF]">
                    {{ $featureLabels[$featureKeyItem] ?? __('ourtask.ai.chat_reply_label') }}
                </span>
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        x-on:click="navigator.clipboard?.writeText({{ \Illuminate\Support\Js::from($copyText) }}); copied = true; setTimeout(() => copied = false, 1800);"
                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-medium text-[var(--text-secondary)] hover:text-[#7655D9] hover:bg-[var(--surface)] transition"
                    >
                        <x-icon name="content_copy" class="w-3.5 h-3.5" />
                        <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('ourtask.ai.copied')) }} : {{ \Illuminate\Support\Js::from(__('ourtask.ai.copy')) }}"></span>
                    </button>
                    @if ($draftStatus === 'pending')
                        <button
                            type="button"
                            wire:click="discardDraft('{{ $draftId }}')"
                            class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] transition"
                            title="{{ __('ourtask.ai.dismiss') }}"
                        >
                            <x-icon name="close" class="w-3.5 h-3.5" />
                        </button>
                    @endif
                </div>
            </div>

            @if ($replyText !== '')
                <p class="text-sm text-[var(--text-primary)] leading-relaxed whitespace-pre-line">{{ $replyText }}</p>
            @endif

            @if (! empty($bulletPoints))
                <ul class="space-y-1.5 pt-1">
                    @foreach ($bulletPoints as $point)
                        <li class="flex items-start gap-2 text-sm text-[var(--text-primary)] leading-relaxed">
                            <span class="mt-2 w-1.5 h-1.5 rounded-full bg-[#7655D9] shrink-0"></span>
                            <span>{{ $point }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@elseif ($featureKeyItem === 'daily_planner')
    {{-- Daily Planner Card (Today's Plan - Read/Copy without forced save to tasks) --}}
    @php
        $planItems = is_array($payload['plan_items'] ?? null) ? $payload['plan_items'] : [];
        $copyPlan = trim(($payload['summary'] ?? '') . "\n\n" . collect($planItems)->map(fn ($p) => trim(($p['time_block'] ?? '') . ' - ' . ($p['title'] ?? '') . (! empty($p['rationale']) ? ' (' . $p['rationale'] . ')' : '')))->implode("\n"));
    @endphp
    <div
        wire:key="chat-ai-{{ $renderKey }}"
        x-data="{ copied: false }"
        class="flex items-start gap-3 transition-all duration-200 ease-out"
    >
        <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0 mt-1">
            <x-icon name="calendar_today" class="w-4 h-4" />
        </div>
        <div class="flex-1 bg-[var(--surface-secondary)]/60 border border-[#D4C5FF] dark:border-[#5033A9] rounded-2xl rounded-tl-sm p-4 sm:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7655D9] text-white">
                        {{ __('ourtask.ai.daily_planner_card_title') }}
                    </span>
                    <span class="text-xs font-medium text-[#6242C4] dark:text-[#D4C5FF]">
                        {{ $featureLabels['daily_planner'] }}
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        x-on:click="navigator.clipboard?.writeText({{ \Illuminate\Support\Js::from($copyPlan) }}); copied = true; setTimeout(() => copied = false, 1800);"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] bg-[var(--surface)] text-[var(--text-secondary)] hover:text-[#7655D9] hover:border-[#7655D9] transition"
                    >
                        <x-icon name="content_copy" class="w-3.5 h-3.5" />
                        <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('ourtask.ai.copied')) }} : {{ \Illuminate\Support\Js::from(__('ourtask.ai.copy')) }}"></span>
                    </button>
                    @if ($draftStatus === 'pending')
                        <button
                            type="button"
                            wire:click="discardDraft('{{ $draftId }}')"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] text-[var(--text-secondary)] hover:text-[#E05260] hover:border-[#E05260] transition"
                        >
                            <x-icon name="close" class="w-3.5 h-3.5" />
                            {{ __('ourtask.ai.dismiss') }}
                        </button>
                    @endif
                </div>
            </div>

            @if (! empty($payload['summary']))
                <p class="text-sm text-[var(--text-primary)] leading-relaxed">
                    {{ $payload['summary'] }}
                </p>
            @endif

            @if (! empty($planItems))
                <div class="space-y-2">
                    @foreach ($planItems as $planItem)
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2 bg-[var(--surface)] border border-[var(--border)] rounded-xl px-3.5 py-2.5">
                            @if (! empty($planItem['time_block']))
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#EDE7FF] text-[#6242C4] dark:bg-[#2A2247] dark:text-[#D4C5FF] tabular-nums shrink-0 w-fit">
                                    {{ $planItem['time_block'] }}
                                </span>
                            @endif
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-[var(--text-primary)]">{{ $planItem['title'] ?? '' }}</p>
                                @if (! empty($planItem['rationale']))
                                    <p class="text-xs text-[var(--text-secondary)] mt-0.5">{{ $planItem['rationale'] }}</p>
                                @endif
                            </div>
                            @if (! empty($planItem['priority']) && $planItem['priority'] !== 'none')
                                <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-[var(--surface-secondary)] text-[var(--text-secondary)] uppercase w-fit shrink-0">
                                    {{ $planItem['priority'] }}
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@elseif ($featureKeyItem === 'insights')
    {{-- Productivity Insights Card (Evaluation & Recommendations without Confirm button) --}}
    @php
        $highlights = is_array($payload['highlights'] ?? null) ? $payload['highlights'] : [];
        $recommendations = is_array($payload['recommendations'] ?? null) ? $payload['recommendations'] : [];
        $copyInsights = trim(($payload['summary'] ?? '') . "\n\n" . collect($highlights)->map(fn ($h) => '- ' . $h)->implode("\n") . "\n\n" . collect($recommendations)->map(fn ($r) => '-> ' . $r)->implode("\n"));
    @endphp
    <div
        wire:key="chat-ai-{{ $renderKey }}"
        x-data="{ copied: false }"
        class="flex items-start gap-3 transition-all duration-200 ease-out"
    >
        <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0 mt-1">
            <x-icon name="bar_chart" class="w-4 h-4" />
        </div>
        <div class="flex-1 bg-[var(--surface-secondary)]/60 border border-[#D4C5FF] dark:border-[#5033A9] rounded-2xl rounded-tl-sm p-4 sm:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7655D9] text-white">
                        {{ __('ourtask.ai.insights_card_title') }}
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        x-on:click="navigator.clipboard?.writeText({{ \Illuminate\Support\Js::from($copyInsights) }}); copied = true; setTimeout(() => copied = false, 1800);"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] bg-[var(--surface)] text-[var(--text-secondary)] hover:text-[#7655D9] hover:border-[#7655D9] transition"
                    >
                        <x-icon name="content_copy" class="w-3.5 h-3.5" />
                        <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('ourtask.ai.copied')) }} : {{ \Illuminate\Support\Js::from(__('ourtask.ai.copy')) }}"></span>
                    </button>
                    @if ($draftStatus === 'pending')
                        <button
                            type="button"
                            wire:click="discardDraft('{{ $draftId }}')"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] text-[var(--text-secondary)] hover:text-[#E05260] hover:border-[#E05260] transition"
                        >
                            <x-icon name="close" class="w-3.5 h-3.5" />
                            {{ __('ourtask.ai.dismiss') }}
                        </button>
                    @endif
                </div>
            </div>

            @if (! empty($payload['summary']))
                <p class="text-sm text-[var(--text-primary)] leading-relaxed">
                    {{ $payload['summary'] }}
                </p>
            @endif

            @if (! empty($highlights))
                <div class="bg-[var(--surface)] border border-[var(--border)] rounded-xl p-3.5 space-y-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
                        {{ __('ourtask.ai.highlights_title') }}
                    </h4>
                    <ul class="space-y-1.5">
                        @foreach ($highlights as $highlight)
                            <li class="flex items-start gap-2 text-xs text-[var(--text-primary)] leading-relaxed">
                                <x-icon name="check_circle" class="w-4 h-4 text-[#25B987] shrink-0 mt-0.5" />
                                <span>{{ $highlight }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! empty($recommendations))
                <div class="bg-[var(--surface)] border border-[var(--border)] rounded-xl p-3.5 space-y-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
                        {{ __('ourtask.ai.recommendations_title') }}
                    </h4>
                    <ul class="space-y-1.5">
                        @foreach ($recommendations as $recommendation)
                            <li class="flex items-start gap-2 text-xs text-[var(--text-primary)] leading-relaxed">
                                <x-icon name="bolt" class="w-4 h-4 text-[#7655D9] shrink-0 mt-0.5" />
                                <span>{{ $recommendation }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
@elseif ($featureKeyItem === 'habit_coach')
    {{-- Habit Coach Card (Reflection, Non-Judgmental Streak Feedback & Routine Tips) --}}
    @php
        $coachingTips = is_array($payload['coaching_tips'] ?? null) ? $payload['coaching_tips'] : [];
        $suggestedHabits = is_array($payload['suggested_habits'] ?? null) ? $payload['suggested_habits'] : [];
        $copyCoach = trim(($payload['summary'] ?? '') . "\n\n" . collect($coachingTips)->map(fn ($t) => '- ' . $t)->implode("\n"));
    @endphp
    <div
        wire:key="chat-ai-{{ $renderKey }}"
        x-data="{ copied: false }"
        class="flex items-start gap-3 transition-all duration-200 ease-out"
    >
        <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0 mt-1">
            <x-icon name="track_changes" class="w-4 h-4" />
        </div>
        <div class="flex-1 bg-[var(--surface-secondary)]/60 border border-[#D4C5FF] dark:border-[#5033A9] rounded-2xl rounded-tl-sm p-4 sm:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#25B987] text-white">
                        {{ __('ourtask.ai.habit_coach_card_title') }}
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        x-on:click="navigator.clipboard?.writeText({{ \Illuminate\Support\Js::from($copyCoach) }}); copied = true; setTimeout(() => copied = false, 1800);"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] bg-[var(--surface)] text-[var(--text-secondary)] hover:text-[#7655D9] hover:border-[#7655D9] transition"
                    >
                        <x-icon name="content_copy" class="w-3.5 h-3.5" />
                        <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('ourtask.ai.copied')) }} : {{ \Illuminate\Support\Js::from(__('ourtask.ai.copy')) }}"></span>
                    </button>
                    @if ($draftStatus === 'pending')
                        <button
                            type="button"
                            wire:click="discardDraft('{{ $draftId }}')"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] text-[var(--text-secondary)] hover:text-[#E05260] hover:border-[#E05260] transition"
                        >
                            <x-icon name="close" class="w-3.5 h-3.5" />
                            {{ __('ourtask.ai.dismiss') }}
                        </button>
                    @endif
                </div>
            </div>

            @if (! empty($payload['summary']))
                <p class="text-sm text-[var(--text-primary)] leading-relaxed">
                    {{ $payload['summary'] }}
                </p>
            @endif

            @if (! empty($coachingTips))
                <div class="bg-[var(--surface)] border border-[var(--border)] rounded-xl p-3.5 space-y-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
                        {{ __('ourtask.ai.tips_title') }}
                    </h4>
                    <ul class="space-y-1.5">
                        @foreach ($coachingTips as $tip)
                            <li class="flex items-start gap-2 text-xs text-[var(--text-primary)] leading-relaxed">
                                <x-icon name="check_circle" class="w-4 h-4 text-[#25B987] shrink-0 mt-0.5" />
                                <span>{{ $tip }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! empty($suggestedHabits))
                <div class="bg-[var(--surface)] border border-[var(--border)] rounded-xl p-3.5 space-y-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
                        {{ __('ourtask.ai.habit_targets_title') }}
                    </h4>
                    <div class="space-y-2">
                        @foreach ($suggestedHabits as $suggestedHabit)
                            <div class="flex items-start justify-between gap-2 text-xs">
                                <div>
                                    <p class="font-semibold text-[var(--text-primary)]">{{ $suggestedHabit['name'] ?? '' }}</p>
                                    @if (! empty($suggestedHabit['description']))
                                        <p class="text-[var(--text-secondary)] mt-0.5">{{ $suggestedHabit['description'] }}</p>
                                    @endif
                                </div>
                                @if (! empty($suggestedHabit['frequency_type']))
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-[#EDFCF5] text-[#117353] dark:bg-[#104A39]/50 dark:text-[#75DDB4] shrink-0">
                                        {{ $suggestedHabit['frequency_type'] }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@else
    {{-- Task Assistant & Task Breakdown Draft Review Cards --}}
    <div wire:key="chat-ai-{{ $renderKey }}" class="flex items-start gap-3 transition-all duration-200 ease-out">
        <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0 mt-1">
            <x-icon name="auto_awesome" class="w-4 h-4" />
        </div>

        <div class="flex-1 bg-[var(--surface-secondary)]/60 border border-[#D4C5FF] dark:border-[#5033A9] rounded-2xl rounded-tl-sm p-4 sm:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7655D9] text-white">
                        {{ $featureLabels[$featureKeyItem] ?? $featureKeyItem }}
                    </span>
                    <span class="text-xs font-medium text-[#6242C4] dark:text-[#D4C5FF]">
                        {{ $featureKeyItem === 'task_breakdown' ? __('ourtask.ai.subtasks_card_title') : __('ourtask.ai.draft_review_title') }}
                    </span>
                </div>
                @if ($draftStatus === 'confirmed')
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#EDFCF5] text-[#117353] dark:bg-[#104A39]/50 dark:text-[#75DDB4]">
                        <x-icon name="check" class="w-3.5 h-3.5" />
                        {{ __('ourtask.ai.status_saved') }}
                    </span>
                @elseif ($draftStatus === 'discarded')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[var(--surface-secondary)] text-[var(--text-secondary)]">
                        {{ __('ourtask.ai.status_discarded') }}
                    </span>
                @elseif ($draftStatus === 'expired')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFF6E5] text-[#D99016] dark:bg-[#3B2E14] dark:text-[#F6C46A]">
                        {{ __('ourtask.ai.status_expired') }}
                    </span>
                @elseif (! empty($expiresAtText))
                    <span class="text-xs text-[var(--text-secondary)]">
                        {{ __('ourtask.ai.expires_at', ['time' => $expiresAtText]) }}
                    </span>
                @endif
            </div>

            @if (! empty($payload['summary']))
                <p class="text-sm text-[var(--text-primary)] leading-relaxed">
                    {{ $payload['summary'] }}
                </p>
            @endif

            @if ($itemKey !== null && ! empty($items))
                <div class="space-y-2">
                    @foreach ($items as $idx => $item)
                        <div wire:key="draft-{{ $draftId }}-item-{{ $idx }}" class="flex items-center gap-2.5 bg-[var(--surface)] border border-[var(--border)] rounded-xl px-3 py-2">
                            @if ($featureKeyItem === 'task_breakdown')
                                <span class="w-5 h-5 rounded-full bg-[#EDE7FF] text-[#6242C4] dark:bg-[#2A2247] dark:text-[#D4C5FF] text-[11px] font-bold flex items-center justify-center shrink-0">
                                    {{ $idx + 1 }}
                                </span>
                            @else
                                <x-icon name="check_circle" class="w-4 h-4 text-[#7655D9] shrink-0" />
                            @endif

                            @if ($draftStatus === 'pending')
                                <input
                                    type="text"
                                    wire:model="draftItems.{{ $draftId }}.{{ $idx }}.{{ isset($item['name']) ? 'name' : 'title' }}"
                                    class="flex-1 bg-transparent border-0 text-sm text-[var(--text-primary)] focus:ring-0 p-0"
                                >
                            @else
                                <span class="flex-1 text-sm text-[var(--text-primary)]">
                                    {{ $item['name'] ?? $item['title'] ?? '' }}
                                </span>
                            @endif

                            @if (! empty($item['priority']))
                                <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-[var(--surface-secondary)] text-[var(--text-secondary)] uppercase">
                                    {{ $item['priority'] }}
                                </span>
                            @endif
                            @if (! empty($item['due_date']))
                                <span class="text-[11px] text-[var(--text-secondary)]">
                                    {{ $item['due_date'] }}
                                </span>
                            @endif

                            @if ($draftStatus === 'pending')
                                <button
                                    type="button"
                                    wire:click="removeDraftItem('{{ $draftId }}', {{ $idx }})"
                                    class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] transition"
                                    title="{{ __('ourtask.actions.delete') }}"
                                >
                                    <x-icon name="close" class="w-4 h-4" />
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($draftStatus === 'pending')
                <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2 border-t border-[var(--border)]">
                    <button
                        type="button"
                        wire:click="discardDraft('{{ $draftId }}')"
                        wire:loading.attr="disabled"
                        wire:target="discardDraft('{{ $draftId }}'),confirmDraft('{{ $draftId }}')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border border-[var(--border)] text-[var(--text-secondary)] hover:text-[#E05260] hover:border-[#E05260] transition disabled:opacity-50"
                    >
                        <x-icon name="close" class="w-4 h-4" />
                        {{ __('ourtask.ai.discard') }}
                    </button>
                    <button
                        type="button"
                        wire:click="confirmDraft('{{ $draftId }}')"
                        wire:loading.attr="disabled"
                        wire:target="confirmDraft('{{ $draftId }}'),discardDraft('{{ $draftId }}')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition disabled:opacity-50"
                    >
                        <x-icon name="check" class="w-4 h-4" />
                        {{ __('ourtask.ai.confirm_save') }}
                    </button>
                </div>
            @endif
        </div>
    </div>
@endif
