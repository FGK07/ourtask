<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    @php
        $used = (int) ($quota['used'] ?? 0);
        $limit = max(1, (int) ($quota['limit'] ?? 1));
        $usagePercent = min(100, (int) round(($used / $limit) * 100));
        $featureLabels = [
            'task_assistant' => __('ourtask.ai.task_assistant'),
            'task_breakdown' => __('ourtask.ai.task_breakdown'),
            'daily_planner' => __('ourtask.ai.daily_planner'),
            'insights' => __('ourtask.ai.insights'),
            'habit_coach' => __('ourtask.ai.habit_coach'),
            'other' => __('ourtask.ai.quick_other'),
        ];
    @endphp

    {{-- Header & Dynamic AI Usage Card --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#7655D9] to-[#8C68F2] text-white flex items-center justify-center shadow-sm shadow-[#7655D9]/25 shrink-0">
                <x-icon name="auto_awesome" class="w-6 h-6" />
            </div>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[var(--text-primary)]">
                    {{ __('ourtask.ai.title') }}
                </h1>
                <p class="text-sm text-[var(--text-secondary)] mt-0.5">
                    {{ __('ourtask.ai.subtitle') }}
                </p>
            </div>
        </div>

        <div class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl px-4 py-3 min-w-[260px] shadow-sm">
            <div class="flex items-center justify-between gap-3 mb-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--text-secondary)]">
                    {{ __('ourtask.ai.usage_title') }}
                </span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $isPro ? 'bg-[#EDFCF5] text-[#117353] dark:bg-[#104A39]/50 dark:text-[#75DDB4]' : 'bg-[#F5F2FF] text-[#6242C4] dark:bg-[#2A2247] dark:text-[#D4C5FF]' }}">
                    {{ $isPro ? __('ourtask.plan.pro') : __('ourtask.plan.free') }}
                </span>
            </div>
            <div class="flex items-baseline justify-between gap-2 mb-1.5">
                <span class="text-sm font-bold text-[var(--text-primary)] tabular-nums">
                    {{ __('ourtask.ai.usage_requests_today', ['used' => $used, 'limit' => $quota['limit'] ?? 0]) }}
                </span>
            </div>
            <div class="w-full h-2 rounded-full bg-[var(--surface-secondary)] overflow-hidden">
                <div class="h-full rounded-full bg-gradient-to-r from-[#7655D9] to-[#8C68F2] transition-all duration-300" style="width: {{ $usagePercent }}%"></div>
            </div>
        </div>
    </div>

    {{-- Main 12-Col Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        {{-- Left Panel: Conversational Workspace & Draft Review Cards --}}
        <div
            x-data="{
                draftInput: $wire.entangle('prompt'),
                pendingPrompt: '',
                isSending: false,
                lastFailedPrompt: '',
                scrollToBottom() {
                    this.$nextTick(() => {
                        const stream = this.$refs.chatStream;
                        if (stream) {
                            stream.scrollTop = stream.scrollHeight;
                        }
                    });
                },
                async submitChat() {
                    if (this.isSending) {
                        return;
                    }

                    const text = String(this.draftInput ?? '').trim();
                    this.pendingPrompt = text;
                    this.lastFailedPrompt = '';
                    this.draftInput = '';
                    this.isSending = true;
                    this.scrollToBottom();

                    try {
                        await this.$wire.generate(text);
                    } catch (error) {
                        this.handleFailure(text);
                    }
                },
                handleFinished(detail) {
                    if (detail?.status === 'success') {
                        this.pendingPrompt = '';
                        this.isSending = false;
                        this.scrollToBottom();
                        return;
                    }

                    this.handleFailure(detail?.restorePrompt ?? this.pendingPrompt);
                },
                handleFailure(promptToRestore) {
                    const restored = String(promptToRestore ?? this.pendingPrompt ?? '');
                    this.lastFailedPrompt = restored;
                    this.draftInput = restored;
                    this.pendingPrompt = '';
                    this.isSending = false;
                },
            }"
            x-on:ai-generate-finished.window="handleFinished($event.detail)"
            class="xl:col-span-8 bg-[var(--surface)] border border-[var(--border)] rounded-2xl shadow-sm flex flex-col min-h-[620px]"
        >
            {{-- Active Mode Toolbar --}}
            <div class="px-5 py-3.5 border-b border-[var(--border)] flex flex-wrap items-center justify-between gap-3 bg-[var(--surface-secondary)]/40 rounded-t-2xl">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EDE7FF] text-[#6242C4] dark:bg-[#2A2247] dark:text-[#D4C5FF]">
                        <x-icon name="bolt" class="w-3.5 h-3.5" />
                        {{ $featureLabels[$featureKey] ?? __('ourtask.ai.task_assistant') }}
                    </span>
                </div>

                {{-- Contextual Controls --}}
                <div class="flex flex-wrap items-center gap-2">
                    @if ($featureKey === 'task_breakdown')
                        <select
                            wire:model.live="taskId"
                            aria-label="{{ __('ourtask.ai.select_task') }}"
                            class="text-xs rounded-xl border border-[var(--border)] bg-[var(--surface)] text-[var(--text-primary)] px-3 py-1.5 focus:border-[#7655D9] focus:ring-[#7655D9]"
                        >
                            <option value="">{{ __('ourtask.ai.select_task') }}</option>
                            @foreach ($rootTasks as $rootTask)
                                <option value="{{ $rootTask->id }}">{{ $rootTask->title }}</option>
                            @endforeach
                        </select>
                    @elseif ($featureKey === 'daily_planner')
                        <label class="inline-flex items-center gap-1.5 text-xs text-[var(--text-secondary)]">
                            <span>{{ __('ourtask.ai.work_hours') }}</span>
                            <input
                                type="number"
                                min="1"
                                max="16"
                                wire:model="workHours"
                                class="w-16 text-xs rounded-xl border border-[var(--border)] bg-[var(--surface)] text-[var(--text-primary)] px-2.5 py-1 focus:border-[#7655D9] focus:ring-[#7655D9]"
                            >
                        </label>
                    @elseif ($featureKey === 'insights')
                        <div class="flex items-center gap-1.5 text-xs">
                            <input type="date" wire:model="dateFrom" class="text-xs rounded-xl border border-[var(--border)] bg-[var(--surface)] text-[var(--text-primary)] px-2.5 py-1">
                            <span class="text-[var(--text-secondary)]">-</span>
                            <input type="date" wire:model="dateTo" class="text-xs rounded-xl border border-[var(--border)] bg-[var(--surface)] text-[var(--text-primary)] px-2.5 py-1">
                        </div>
                    @elseif ($featureKey === 'habit_coach' && $activeHabitsCount === 0)
                        <span class="text-xs font-medium text-[#D99016] bg-[#FFF6E5] dark:bg-[#3B2E14] px-2.5 py-1 rounded-full">
                            {{ __('ourtask.ai.habit_coach_requires_habit') }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Conversation & Drafts Stream --}}
            <div x-ref="chatStream" class="flex-1 p-5 space-y-5 overflow-y-auto scroll-smooth">
                {{-- Welcome / Assistant Intro Bubble --}}
                @if ($drafts->isEmpty() && $lastPrompt === '')
                    <div x-show="!isSending" class="flex items-start gap-3 max-w-2xl transition-all duration-200 ease-out">
                        <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0">
                            <x-icon name="auto_awesome" class="w-4 h-4" />
                        </div>
                        <div class="bg-[var(--surface-secondary)] border border-[var(--border)] rounded-2xl rounded-tl-sm px-4 py-3.5 space-y-2">
                            <p class="text-sm font-medium text-[var(--text-primary)]">
                                {{ __('ourtask.ai.welcome_message') }}
                            </p>
                            <p class="text-xs text-[var(--text-secondary)] leading-relaxed">
                                {{ __('ourtask.ai.review_hint') }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- User Last Prompt Bubble --}}
                @if ($lastPrompt !== '')
                    <div class="flex justify-end transition-all duration-200 ease-out">
                        <div class="max-w-xl bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white rounded-2xl rounded-br-sm px-4 py-3 shadow-sm shadow-[#7655D9]/20">
                            <p class="text-sm leading-relaxed">{{ $lastPrompt }}</p>
                        </div>
                    </div>
                @endif

                {{-- Mode-Specific AI Responses & Draft Review Cards --}}
                @foreach ($drafts as $draft)
                    @php
                        $payload = $draft->proposed_payload ?? [];
                        $itemKey = $draftItemKeys[$draft->id] ?? null;
                        $items = $draftItems[$draft->id] ?? [];
                        $isConversational = $draft->feature_key === 'other'
                            || ($draft->feature_key === 'task_assistant' && empty($items));
                    @endphp

                    @if ($isConversational)
                        {{-- Natural AI Conversational Chat Bubble (Other / Greeting without tasks) --}}
                        @php
                            $replyText = (string) ($payload['reply'] ?? $payload['summary'] ?? '');
                            $bulletPoints = is_array($payload['bullet_points'] ?? null) ? $payload['bullet_points'] : [];
                            $copyText = trim($replyText . (! empty($bulletPoints) ? "\n\n" . collect($bulletPoints)->map(fn ($bp) => '- ' . $bp)->implode("\n") : ''));
                        @endphp
                        <div
                            wire:key="draft-{{ $draft->id }}"
                            x-data="{ copied: false }"
                            class="flex items-start gap-3 max-w-2xl transition-all duration-200 ease-out"
                        >
                            <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0 mt-1">
                                <x-icon name="auto_awesome" class="w-4 h-4" />
                            </div>
                            <div class="flex-1 bg-[var(--surface-secondary)] border border-[var(--border)] rounded-2xl rounded-tl-sm px-4 py-3.5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6242C4] dark:text-[#D4C5FF]">
                                        {{ $draft->feature_key === 'other' ? ($featureLabels['other'] ?? __('ourtask.ai.chat_reply_label')) : ($featureLabels[$draft->feature_key] ?? __('ourtask.ai.chat_reply_label')) }}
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
                                        <button
                                            type="button"
                                            wire:click="discardDraft('{{ $draft->id }}')"
                                            class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] transition"
                                            title="{{ __('ourtask.ai.dismiss') }}"
                                        >
                                            <x-icon name="close" class="w-3.5 h-3.5" />
                                        </button>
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
                    @elseif ($draft->feature_key === 'daily_planner')
                        {{-- Daily Planner Card (Today's Plan - Read/Copy without forced save to tasks) --}}
                        @php
                            $planItems = is_array($payload['plan_items'] ?? null) ? $payload['plan_items'] : [];
                            $copyPlan = trim(($payload['summary'] ?? '') . "\n\n" . collect($planItems)->map(fn ($p) => trim(($p['time_block'] ?? '') . ' - ' . ($p['title'] ?? '') . (! empty($p['rationale']) ? ' (' . $p['rationale'] . ')' : '')))->implode("\n"));
                        @endphp
                        <div
                            wire:key="draft-{{ $draft->id }}"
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
                                        <button
                                            type="button"
                                            wire:click="discardDraft('{{ $draft->id }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] text-[var(--text-secondary)] hover:text-[#E05260] hover:border-[#E05260] transition"
                                        >
                                            <x-icon name="close" class="w-3.5 h-3.5" />
                                            {{ __('ourtask.ai.dismiss') }}
                                        </button>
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
                    @elseif ($draft->feature_key === 'insights')
                        {{-- Productivity Insights Card (Evaluation & Recommendations without Confirm button) --}}
                        @php
                            $highlights = is_array($payload['highlights'] ?? null) ? $payload['highlights'] : [];
                            $recommendations = is_array($payload['recommendations'] ?? null) ? $payload['recommendations'] : [];
                            $copyInsights = trim(($payload['summary'] ?? '') . "\n\n" . collect($highlights)->map(fn ($h) => '- ' . $h)->implode("\n") . "\n\n" . collect($recommendations)->map(fn ($r) => '-> ' . $r)->implode("\n"));
                        @endphp
                        <div
                            wire:key="draft-{{ $draft->id }}"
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
                                        <button
                                            type="button"
                                            wire:click="discardDraft('{{ $draft->id }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] text-[var(--text-secondary)] hover:text-[#E05260] hover:border-[#E05260] transition"
                                        >
                                            <x-icon name="close" class="w-3.5 h-3.5" />
                                            {{ __('ourtask.ai.dismiss') }}
                                        </button>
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
                    @elseif ($draft->feature_key === 'habit_coach')
                        {{-- Habit Coach Card (Reflection, Non-Judgmental Streak Feedback & Routine Tips) --}}
                        @php
                            $coachingTips = is_array($payload['coaching_tips'] ?? null) ? $payload['coaching_tips'] : [];
                            $suggestedHabits = is_array($payload['suggested_habits'] ?? null) ? $payload['suggested_habits'] : [];
                            $copyCoach = trim(($payload['summary'] ?? '') . "\n\n" . collect($coachingTips)->map(fn ($t) => '- ' . $t)->implode("\n"));
                        @endphp
                        <div
                            wire:key="draft-{{ $draft->id }}"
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
                                        <button
                                            type="button"
                                            wire:click="discardDraft('{{ $draft->id }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border border-[var(--border)] text-[var(--text-secondary)] hover:text-[#E05260] hover:border-[#E05260] transition"
                                        >
                                            <x-icon name="close" class="w-3.5 h-3.5" />
                                            {{ __('ourtask.ai.dismiss') }}
                                        </button>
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
                        {{-- Task Assistant & Task Breakdown Draft Review Cards (with Discard & Confirm & Save) --}}
                        <div wire:key="draft-{{ $draft->id }}" class="flex items-start gap-3 transition-all duration-200 ease-out">
                            <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0 mt-1">
                                <x-icon name="auto_awesome" class="w-4 h-4" />
                            </div>

                            <div class="flex-1 bg-[var(--surface-secondary)]/60 border border-[#D4C5FF] dark:border-[#5033A9] rounded-2xl rounded-tl-sm p-4 sm:p-5 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7655D9] text-white">
                                            {{ $featureLabels[$draft->feature_key] ?? $draft->feature_key }}
                                        </span>
                                        <span class="text-xs font-medium text-[#6242C4] dark:text-[#D4C5FF]">
                                            {{ $draft->feature_key === 'task_breakdown' ? __('ourtask.ai.subtasks_card_title') : __('ourtask.ai.draft_review_title') }}
                                        </span>
                                    </div>
                                    @if ($draft->expires_at)
                                        <span class="text-xs text-[var(--text-secondary)]">
                                            {{ __('ourtask.ai.expires_at', ['time' => $draft->expires_at->diffForHumans()]) }}
                                        </span>
                                    @endif
                                </div>

                                @if (! empty($payload['summary']))
                                    <p class="text-sm text-[var(--text-primary)] leading-relaxed">
                                        {{ $payload['summary'] }}
                                    </p>
                                @endif

                                {{-- Editable Proposed Tasks or Ordered Subtasks --}}
                                @if ($itemKey !== null && ! empty($items))
                                    <div class="space-y-2">
                                        @foreach ($items as $idx => $item)
                                            <div wire:key="draft-{{ $draft->id }}-item-{{ $idx }}" class="flex items-center gap-2.5 bg-[var(--surface)] border border-[var(--border)] rounded-xl px-3 py-2">
                                                @if ($draft->feature_key === 'task_breakdown')
                                                    <span class="w-5 h-5 rounded-full bg-[#EDE7FF] text-[#6242C4] dark:bg-[#2A2247] dark:text-[#D4C5FF] text-[11px] font-bold flex items-center justify-center shrink-0">
                                                        {{ $idx + 1 }}
                                                    </span>
                                                @else
                                                    <x-icon name="check_circle" class="w-4 h-4 text-[#7655D9] shrink-0" />
                                                @endif
                                                <input
                                                    type="text"
                                                    wire:model="draftItems.{{ $draft->id }}.{{ $idx }}.{{ isset($item['name']) ? 'name' : 'title' }}"
                                                    class="flex-1 bg-transparent border-0 text-sm text-[var(--text-primary)] focus:ring-0 p-0"
                                                >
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
                                                <button
                                                    type="button"
                                                    wire:click="removeDraftItem('{{ $draft->id }}', {{ $idx }})"
                                                    class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] transition"
                                                    title="{{ __('ourtask.actions.delete') }}"
                                                >
                                                    <x-icon name="close" class="w-4 h-4" />
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Draft Review Actions --}}
                                <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2 border-t border-[var(--border)]">
                                    <button
                                        type="button"
                                        wire:click="discardDraft('{{ $draft->id }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="discardDraft('{{ $draft->id }}'),confirmDraft('{{ $draft->id }}')"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border border-[var(--border)] text-[var(--text-secondary)] hover:text-[#E05260] hover:border-[#E05260] transition disabled:opacity-50"
                                    >
                                        <x-icon name="close" class="w-4 h-4" />
                                        {{ __('ourtask.ai.discard') }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="confirmDraft('{{ $draft->id }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="confirmDraft('{{ $draft->id }}'),discardDraft('{{ $draft->id }}')"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition disabled:opacity-50"
                                    >
                                        <x-icon name="check" class="w-4 h-4" />
                                        {{ __('ourtask.ai.confirm_save') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach

                {{-- Optimistic User Message Bubble (Instant on Submit) --}}
                <div
                    x-cloak
                    x-show="isSending && pendingPrompt !== ''"
                    x-transition:enter="transition-all duration-200 ease-out"
                    x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    class="flex justify-end"
                >
                    <div class="max-w-xl bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white rounded-2xl rounded-br-sm px-4 py-3 shadow-sm shadow-[#7655D9]/20">
                        <p class="text-sm leading-relaxed" x-text="pendingPrompt"></p>
                    </div>
                </div>

                {{-- AI Typing Indicator Bubble --}}
                <div
                    x-cloak
                    x-show="isSending"
                    x-transition:enter="transition-all duration-200 ease-out"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="flex items-start gap-3 max-w-2xl"
                    aria-live="polite"
                >
                    <div class="w-8 h-8 rounded-xl bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF] flex items-center justify-center shrink-0 animate-pulse">
                        <x-icon name="auto_awesome" class="w-4 h-4" />
                    </div>
                    <div class="bg-[var(--surface-secondary)] border border-[var(--border)] rounded-2xl rounded-tl-sm px-4 py-3.5 inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#7655D9] dark:bg-[#B69BFF] animate-bounce [animation-delay:0ms]"></span>
                        <span class="w-2 h-2 rounded-full bg-[#7655D9] dark:bg-[#B69BFF] animate-bounce [animation-delay:150ms]"></span>
                        <span class="w-2 h-2 rounded-full bg-[#7655D9] dark:bg-[#B69BFF] animate-bounce [animation-delay:300ms]"></span>
                        <span class="sr-only">{{ __('ourtask.ai.generating') }}</span>
                    </div>
                </div>
            </div>

            {{-- Bottom Suggestion Chips & Pill Input Bar --}}
            <div class="p-4 border-t border-[var(--border)] bg-[var(--surface-secondary)]/30 rounded-b-2xl space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ([__('ourtask.ai.chip_1'), __('ourtask.ai.chip_2'), __('ourtask.ai.chip_3')] as $chip)
                        <button
                            type="button"
                            wire:click="useExample({{ \Illuminate\Support\Js::from($chip) }})"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-[var(--surface)] border border-[var(--border)] text-[var(--text-secondary)] hover:border-[#7655D9] hover:text-[#7655D9] transition"
                        >
                            <x-icon name="auto_awesome" class="w-3 h-3 text-[#7655D9]" />
                            {{ $chip }}
                        </button>
                    @endforeach
                </div>

                <form @submit.prevent="submitChat()" class="flex items-center gap-2 bg-[var(--surface)] border border-[var(--border)] focus-within:border-[#7655D9] rounded-full p-1.5 pl-4 shadow-sm transition">
                    <input
                        type="text"
                        x-model="draftInput"
                        :disabled="isSending"
                        :class="{ 'opacity-60 cursor-not-allowed': isSending }"
                        placeholder="{{ __('ourtask.ai.chat_placeholder') }}"
                        class="flex-1 bg-transparent border-0 text-sm text-[var(--text-primary)] placeholder:text-[var(--text-secondary)] focus:ring-0 p-0 transition-opacity duration-150"
                    >
                    <button
                        type="submit"
                        :disabled="isSending"
                        :class="{ 'opacity-60 cursor-not-allowed': isSending }"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition disabled:opacity-60 shrink-0"
                    >
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ __('ourtask.ai.generate') }}</span>
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z" />
                            </svg>
                        </span>
                    </button>
                </form>

                @error('prompt')
                    <p class="text-xs text-[#E05260] px-2">{{ $message }}</p>
                @enderror
                @error('taskId')
                    <p class="text-xs text-[#E05260] px-2">{{ $message }}</p>
                @enderror
                @error('dateTo')
                    <p class="text-xs text-[#E05260] px-2">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Right Panel: Quick Actions, Example Prompts, Pro Card --}}
        <div class="xl:col-span-4 space-y-5">
            {{-- Quick Actions (6 Tiles) --}}
            <div class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 shadow-sm space-y-3.5">
                <h2 class="text-sm font-bold text-[var(--text-primary)]">
                    {{ __('ourtask.ai.quick_actions_title') }}
                </h2>
                <div class="grid grid-cols-2 gap-2.5">
                    @php
                        $quickActions = [
                            ['key' => 'daily_planner', 'label' => __('ourtask.ai.daily_planner'), 'icon' => 'calendar_today'],
                            ['key' => 'task_breakdown', 'label' => __('ourtask.ai.task_breakdown'), 'icon' => 'format_list_bulleted'],
                            ['key' => 'task_assistant', 'label' => __('ourtask.ai.task_assistant'), 'icon' => 'check_circle'],
                            ['key' => 'insights', 'label' => __('ourtask.ai.insights'), 'icon' => 'bar_chart'],
                            ['key' => 'habit_coach', 'label' => __('ourtask.ai.habit_coach'), 'icon' => 'track_changes'],
                            ['key' => 'other', 'label' => __('ourtask.ai.quick_other'), 'icon' => 'apps'],
                        ];
                    @endphp
                    @foreach ($quickActions as $qa)
                        @php
                            $isSelected = $featureKey === $qa['key'];
                        @endphp
                        <button
                            type="button"
                            wire:click="selectQuickAction('{{ $qa['key'] }}')"
                            class="min-w-0 w-full flex flex-col justify-between items-start gap-2 p-3 rounded-xl border text-left overflow-hidden transition {{ $isSelected ? 'border-[#7655D9] bg-[#F5F2FF] text-[#6242C4] dark:bg-[#2A2247] dark:text-[#D4C5FF]' : 'border-[var(--border)] bg-[var(--surface-secondary)]/40 text-[var(--text-primary)] hover:border-[#B69BFF]' }}"
                        >
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $isSelected ? 'bg-[#7655D9] text-white' : 'bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#B69BFF]' }}">
                                <x-icon :name="$qa['icon']" class="w-4 h-4" />
                            </div>
                            <span class="w-full break-words text-xs sm:text-sm font-semibold leading-snug">{{ $qa['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Example Prompts --}}
            <div class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 shadow-sm space-y-3">
                <h2 class="text-sm font-bold text-[var(--text-primary)]">
                    {{ __('ourtask.ai.examples_title') }}
                </h2>
                <div class="space-y-2">
                    @foreach ([__('ourtask.ai.example_1'), __('ourtask.ai.example_2'), __('ourtask.ai.example_3'), __('ourtask.ai.example_4')] as $example)
                        <button
                            type="button"
                            wire:click="useExample({{ \Illuminate\Support\Js::from($example) }})"
                            class="w-full text-left px-3.5 py-2.5 rounded-xl border border-[var(--border)] bg-[var(--surface-secondary)]/40 text-xs text-[var(--text-primary)] hover:border-[#7655D9] hover:bg-[#F5F2FF]/60 dark:hover:bg-[#2A2247]/60 transition leading-relaxed"
                        >
                            "{{ $example }}"
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Upgrade to Pro Card --}}
            <div class="rounded-2xl p-5 bg-gradient-to-br from-[#7655D9] via-[#6242C4] to-[#5033A9] text-white shadow-md shadow-[#7655D9]/20 space-y-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                        <x-icon name="auto_awesome" class="w-5 h-5 text-white" />
                    </div>
                    <h2 class="text-sm font-bold leading-snug">
                        {{ __('ourtask.ai.pro_card_title') }}
                    </h2>
                </div>

                <ul class="space-y-2 text-xs text-white/90">
                    @foreach ([__('ourtask.ai.pro_benefit_1'), __('ourtask.ai.pro_benefit_2'), __('ourtask.ai.pro_benefit_3'), __('ourtask.ai.pro_benefit_4')] as $benefit)
                        <li class="flex items-start gap-2">
                            <x-icon name="check_circle" class="w-4 h-4 text-[#75DDB4] shrink-0 mt-0.5" />
                            <span>{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>

                <button
                    type="button"
                    wire:click="$set('showUpgradeModal', true)"
                    class="w-full py-2.5 px-4 rounded-xl bg-white text-[#6242C4] text-xs font-bold hover:bg-[#F5F2FF] transition shadow-sm"
                >
                    {{ __('ourtask.upgrade.cta') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Upgrade to Pro Modal --}}
    @if ($showUpgradeModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#7655D9] to-[#8C68F2] text-white flex items-center justify-center">
                            <x-icon name="auto_awesome" class="w-5 h-5" />
                        </div>
                        <h3 class="text-base font-bold text-[var(--text-primary)]">
                            {{ __('ourtask.upgrade.title') }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showUpgradeModal', false)"
                        class="p-1.5 rounded-lg text-[var(--text-secondary)] hover:bg-[var(--surface-secondary)]"
                    >
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>

                <p class="text-sm text-[var(--text-secondary)] leading-relaxed">
                    {{ __('ourtask.upgrade.body') }}
                </p>

                <ul class="space-y-2 text-xs text-[var(--text-primary)]">
                    @foreach ([__('ourtask.ai.pro_benefit_1'), __('ourtask.ai.pro_benefit_2'), __('ourtask.ai.pro_benefit_3'), __('ourtask.ai.pro_benefit_4')] as $benefit)
                        <li class="flex items-center gap-2">
                            <x-icon name="check_circle" class="w-4 h-4 text-[#25B987] shrink-0" />
                            <span>{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="flex justify-end pt-2">
                    <button
                        type="button"
                        wire:click="$set('showUpgradeModal', false)"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white"
                    >
                        {{ __('ourtask.actions.close') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
