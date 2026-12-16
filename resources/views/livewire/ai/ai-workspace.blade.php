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
                init() {
                    this.scrollToBottom();
                },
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
            x-on:ai-session-switched.window="scrollToBottom()"
            class="xl:col-span-8 bg-[var(--surface)] border border-[var(--border)] rounded-2xl shadow-sm flex flex-col min-h-[620px]"
        >
            {{-- Active Mode & Session Control Toolbar --}}
            <div class="px-5 py-3.5 border-b border-[var(--border)] flex flex-wrap items-center justify-between gap-3 bg-[var(--surface-secondary)]/40 rounded-t-2xl">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EDE7FF] text-[#6242C4] dark:bg-[#2A2247] dark:text-[#D4C5FF] shrink-0">
                        <x-icon name="bolt" class="w-3.5 h-3.5" />
                        {{ $featureLabels[$featureKey] ?? __('ourtask.ai.task_assistant') }}
                    </span>

                    {{-- Inline Active Session Title Editor --}}
                    <div
                        x-data="{
                            editingTitle: false,
                            titleDraft: {{ \Illuminate\Support\Js::from($activeSessionTitle) }},
                            syncTitle(val) {
                                this.titleDraft = val;
                            },
                            saveTitle() {
                                const trimmed = String(this.titleDraft ?? '').trim();
                                if (trimmed !== '') {
                                    $wire.renameSession({{ \Illuminate\Support\Js::from($activeSessionId) }}, trimmed);
                                }
                                this.editingTitle = false;
                            },
                        }"
                        x-effect="if (!editingTitle) titleDraft = $wire.activeSessionTitle"
                        class="flex items-center gap-1.5 min-w-0"
                    >
                        <template x-if="!editingTitle">
                            <div class="flex items-center gap-1 min-w-0">
                                <span
                                    class="text-xs font-medium text-[var(--text-primary)] truncate max-w-[160px] sm:max-w-[220px]"
                                    x-text="$wire.activeSessionTitle"
                                ></span>
                                <button
                                    type="button"
                                    x-on:click="titleDraft = $wire.activeSessionTitle; editingTitle = true; $nextTick(() => $refs.headerTitleInput?.focus())"
                                    class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#7655D9] hover:bg-[var(--surface)] transition shrink-0"
                                    title="{{ __('ourtask.ai.rename_session') }}"
                                >
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" />
                                    </svg>
                                </button>
                            </div>
                        </template>

                        <template x-if="editingTitle">
                            <form x-on:submit.prevent="saveTitle()" class="flex items-center gap-1">
                                <input
                                    x-ref="headerTitleInput"
                                    type="text"
                                    x-model="titleDraft"
                                    x-on:keydown.escape="editingTitle = false"
                                    maxlength="80"
                                    class="w-36 sm:w-44 text-xs rounded-lg border border-[#7655D9] bg-[var(--surface)] text-[var(--text-primary)] px-2 py-1 focus:ring-0"
                                >
                                <button
                                    type="submit"
                                    class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-[#7655D9] text-white hover:opacity-90 transition"
                                >
                                    {{ __('ourtask.ai.save_title') }}
                                </button>
                            </form>
                        </template>
                    </div>

                    {{-- Always-Visible + New Chat & Delete Session Buttons --}}
                    <button
                        type="button"
                        wire:click="newSession"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold border border-[var(--border)] bg-[var(--surface)] text-[var(--text-primary)] hover:text-[#7655D9] hover:border-[#7655D9] transition shrink-0"
                    >
                        <svg class="w-3.5 h-3.5 text-[#7655D9]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12 3.75a.75.75 0 0 1 .75.75v6.75h6.75a.75.75 0 0 1 0 1.5h-6.75v6.75a.75.75 0 0 1-1.5 0v-6.75H4.5a.75.75 0 0 1 0-1.5h6.75V4.5a.75.75 0 0 1 .75-.75Z" clip-rule="evenodd" />
                        </svg>
                        <span>{{ __('ourtask.ai.new_chat') }}</span>
                    </button>

                    <button
                        type="button"
                        wire:click="deleteSession('{{ $activeSessionId }}')"
                        class="inline-flex items-center justify-center p-1.5 rounded-full border border-[var(--border)] bg-[var(--surface)] text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] hover:border-[#E05260] transition shrink-0"
                        title="{{ __('ourtask.ai.delete_session') }}"
                        aria-label="{{ __('ourtask.ai.delete_session') }}"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.5 4.478v.227a48.816 48.816 0 0 1 3.878.512.75.75 0 1 1-.256 1.478l-.209-.035-1.005 13.07a3 3 0 0 1-2.991 2.77H8.084a3 3 0 0 1-2.991-2.77L4.087 6.66l-.209.035a.75.75 0 0 1-.256-1.478A48.567 48.567 0 0 1 7.5 4.705v-.227c0-1.564 1.213-2.9 2.816-2.951a52.662 52.662 0 0 1 3.369 0c1.603.051 2.815 1.387 2.815 2.951Zm-6.136-1.452a51.196 51.196 0 0 1 3.273 0C14.39 3.05 15 3.684 15 4.478v.113a49.488 49.488 0 0 0-6 0v-.113c0-.794.609-1.428 1.364-1.452Zm-.355 5.945a.75.75 0 1 0-1.5.058l.347 9a.75.75 0 1 0 1.499-.058l-.346-9Zm5.48.058a.75.75 0 1 0-1.498-.058l-.347 9a.75.75 0 0 0 1.5.058l.345-9Z" clip-rule="evenodd" />
                        </svg>
                    </button>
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

            {{-- Conversation & Drafts Stream (Unified Chronological Order) --}}
            @php
                $pendingDraftsById = $drafts->keyBy('id');
            @endphp
            <div x-ref="chatStream" class="flex-1 p-5 max-h-[540px] overflow-y-auto scroll-smooth space-y-4 pr-1">
                {{-- Welcome / Assistant Intro Bubble --}}
                @if (empty($chatHistory) && $unlinkedDrafts->isEmpty())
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

                {{-- Session-Persisted Chronological Chat History --}}
                @foreach ($chatHistory as $entry)
                    @if (($entry['role'] ?? '') === 'user')
                        <div wire:key="chat-user-{{ $entry['id'] ?? $loop->index }}" class="flex justify-end transition-all duration-200 ease-out">
                            <div class="max-w-xl bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white rounded-2xl rounded-br-sm px-4 py-3 shadow-sm shadow-[#7655D9]/20">
                                <p class="text-sm leading-relaxed whitespace-pre-line">{{ $entry['content'] ?? '' }}</p>
                            </div>
                        </div>
                    @elseif (($entry['role'] ?? '') === 'assistant')
                        @php
                            $draftId = (string) ($entry['draft_id'] ?? '');
                            $liveDraft = $draftId !== '' ? $pendingDraftsById->get($draftId) : null;
                            $featureKeyItem = (string) ($liveDraft?->feature_key ?? ($entry['feature_key'] ?? 'other'));
                            $draftStatus = $liveDraft !== null
                                ? $liveDraft->status->value
                                : (string) ($entry['draft_status'] ?? 'confirmed');
                            $payload = $liveDraft !== null
                                ? ($liveDraft->proposed_payload ?? [])
                                : (is_array($entry['payload'] ?? null) ? $entry['payload'] : []);
                            $itemKey = match ($featureKeyItem) {
                                'task_assistant' => 'tasks',
                                'task_breakdown' => 'subtasks',
                                'daily_planner' => 'plan_items',
                                'insights' => 'suggested_tasks',
                                'habit_coach' => 'suggested_habits',
                                default => null,
                            };
                            $items = $liveDraft !== null && $itemKey !== null
                                ? ($draftItems[$draftId] ?? array_values((array) ($payload[$itemKey] ?? [])))
                                : ($itemKey !== null ? array_values((array) ($payload[$itemKey] ?? [])) : []);
                            $expiresAtText = $liveDraft?->expires_at?->diffForHumans();
                        @endphp

                        @include('livewire.ai.partials.response-item', [
                            'renderKey' => $entry['id'] ?? $loop->index,
                            'draftId' => $draftId,
                            'featureKeyItem' => $featureKeyItem,
                            'draftStatus' => $draftStatus,
                            'payload' => $payload,
                            'expiresAtText' => $expiresAtText,
                            'itemKey' => $itemKey,
                            'items' => $items,
                            'featureLabels' => $featureLabels,
                        ])
                    @endif
                @endforeach

                {{-- Unlinked Pending Drafts (e.g. created outside session) --}}
                @foreach ($unlinkedDrafts as $draft)
                    @php
                        $payload = $draft->proposed_payload ?? [];
                        $itemKey = $draftItemKeys[$draft->id] ?? null;
                        $items = $draftItems[$draft->id] ?? [];
                    @endphp

                    @include('livewire.ai.partials.response-item', [
                        'renderKey' => 'unlinked-' . $draft->id,
                        'draftId' => (string) $draft->id,
                        'featureKeyItem' => $draft->feature_key,
                        'draftStatus' => $draft->status->value,
                        'payload' => $payload,
                        'expiresAtText' => $draft->expires_at?->diffForHumans(),
                        'itemKey' => $itemKey,
                        'items' => $items,
                        'featureLabels' => $featureLabels,
                    ])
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

            {{-- Chat Sessions History Card --}}
            <div class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-[var(--text-primary)]">
                        {{ __('ourtask.ai.chat_sessions_title') }}
                    </h2>
                    @if (! empty($sessions))
                        <button
                            type="button"
                            wire:click="clearAllSessions"
                            class="text-[11px] font-semibold text-[#E05260] hover:underline transition"
                        >
                            {{ __('ourtask.ai.clear_all') }}
                        </button>
                    @endif
                </div>

                @if (empty($sessions))
                    <p class="text-xs text-[var(--text-secondary)] py-2">
                        {{ __('ourtask.ai.no_sessions') }}
                    </p>
                @else
                    <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                        @foreach ($sessions as $session)
                            @php
                                $sId = (string) ($session['id'] ?? '');
                                $sTitle = (string) ($session['title'] ?? __('ourtask.ai.new_chat'));
                                $sMode = (string) ($session['mode'] ?? 'task_assistant');
                                $sMsgCount = is_array($session['messages'] ?? null) ? count($session['messages']) : 0;
                                $sUpdated = ! empty($session['updated_at'])
                                    ? \Carbon\CarbonImmutable::parse($session['updated_at'])->diffForHumans()
                                    : '';
                                $isSessionActive = $sId === $activeSessionId;
                            @endphp
                            <div
                                wire:key="session-item-{{ $sId }}"
                                x-data="{
                                    editing: false,
                                    editTitle: {{ \Illuminate\Support\Js::from($sTitle) }},
                                    saveRename() {
                                        const trimmed = String(this.editTitle ?? '').trim();
                                        if (trimmed !== '') {
                                            $wire.renameSession({{ \Illuminate\Support\Js::from($sId) }}, trimmed);
                                        }
                                        this.editing = false;
                                    },
                                }"
                                class="rounded-xl border p-2.5 transition {{ $isSessionActive ? 'border-[#7655D9] bg-[#F5F2FF] dark:bg-[#2A2247]' : 'border-[var(--border)] bg-[var(--surface-secondary)]/40 hover:border-[#B69BFF]' }}"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex-1 min-w-0">
                                        <template x-if="!editing">
                                            <button
                                                type="button"
                                                wire:click="switchSession('{{ $sId }}')"
                                                class="w-full text-left"
                                            >
                                                <p class="text-xs font-semibold text-[var(--text-primary)] truncate">
                                                    {{ $sTitle }}
                                                </p>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[11px] text-[var(--text-secondary)]">
                                                    <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--border)] text-[10px] font-medium">
                                                        {{ $featureLabels[$sMode] ?? $sMode }}
                                                    </span>
                                                    <span>{{ __('ourtask.ai.messages_count', ['count' => $sMsgCount]) }}</span>
                                                    @if ($sUpdated !== '')
                                                        <span>· {{ $sUpdated }}</span>
                                                    @endif
                                                </div>
                                            </button>
                                        </template>

                                        <template x-if="editing">
                                            <form x-on:submit.prevent="saveRename()" class="flex items-center gap-1.5">
                                                <input
                                                    x-ref="sessionTitleInput"
                                                    type="text"
                                                    x-model="editTitle"
                                                    x-on:keydown.escape="editing = false"
                                                    maxlength="80"
                                                    class="flex-1 min-w-0 text-xs rounded-lg border border-[#7655D9] bg-[var(--surface)] text-[var(--text-primary)] px-2 py-1 focus:ring-0"
                                                >
                                                <button
                                                    type="submit"
                                                    class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-[#7655D9] text-white hover:opacity-90 transition shrink-0"
                                                >
                                                    {{ __('ourtask.ai.save_title') }}
                                                </button>
                                            </form>
                                        </template>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        <button
                                            type="button"
                                            x-on:click="editTitle = {{ \Illuminate\Support\Js::from($sTitle) }}; editing = !editing; if (editing) $nextTick(() => $refs.sessionTitleInput?.focus())"
                                            class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#7655D9] hover:bg-[var(--surface)] transition"
                                            title="{{ __('ourtask.ai.rename_session') }}"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteSession('{{ $sId }}')"
                                            class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] transition"
                                            title="{{ __('ourtask.ai.delete_session') }}"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M16.5 4.478v.227a48.816 48.816 0 0 1 3.878.512.75.75 0 1 1-.256 1.478l-.209-.035-1.005 13.07a3 3 0 0 1-2.991 2.77H8.084a3 3 0 0 1-2.991-2.77L4.087 6.66l-.209.035a.75.75 0 0 1-.256-1.478A48.567 48.567 0 0 1 7.5 4.705v-.227c0-1.564 1.213-2.9 2.816-2.951a52.662 52.662 0 0 1 3.369 0c1.603.051 2.815 1.387 2.815 2.951Zm-6.136-1.452a51.196 51.196 0 0 1 3.273 0C14.39 3.05 15 3.684 15 4.478v.113a49.488 49.488 0 0 0-6 0v-.113c0-.794.609-1.428 1.364-1.452Zm-.355 5.945a.75.75 0 1 0-1.5.058l.347 9a.75.75 0 1 0 1.499-.058l-.346-9Zm5.48.058a.75.75 0 1 0-1.498-.058l-.347 9a.75.75 0 0 0 1.5.058l.345-9Z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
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

            {{-- Chat Sessions History Card --}}
            <div class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-[var(--text-primary)]">
                        {{ __('ourtask.ai.chat_sessions_title') }}
                    </h2>
                    @if (! empty($sessions))
                        <button
                            type="button"
                            wire:click="clearAllSessions"
                            class="text-[11px] font-semibold text-[#E05260] hover:underline transition"
                        >
                            {{ __('ourtask.ai.clear_all') }}
                        </button>
                    @endif
                </div>

                @if (empty($sessions))
                    <p class="text-xs text-[var(--text-secondary)] py-2">
                        {{ __('ourtask.ai.no_sessions') }}
                    </p>
                @else
                    <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                        @foreach ($sessions as $session)
                            @php
                                $sId = (string) ($session['id'] ?? '');
                                $sTitle = (string) ($session['title'] ?? __('ourtask.ai.new_chat'));
                                $sMode = (string) ($session['mode'] ?? 'task_assistant');
                                $sMsgCount = is_array($session['messages'] ?? null) ? count($session['messages']) : 0;
                                $sUpdated = ! empty($session['updated_at'])
                                    ? \Carbon\CarbonImmutable::parse($session['updated_at'])->diffForHumans()
                                    : '';
                                $isSessionActive = $sId === $activeSessionId;
                            @endphp
                            <div
                                wire:key="session-item-{{ $sId }}"
                                x-data="{
                                    editing: false,
                                    editTitle: {{ \Illuminate\Support\Js::from($sTitle) }},
                                    saveRename() {
                                        const trimmed = String(this.editTitle ?? '').trim();
                                        if (trimmed !== '') {
                                            $wire.renameSession({{ \Illuminate\Support\Js::from($sId) }}, trimmed);
                                        }
                                        this.editing = false;
                                    },
                                }"
                                class="rounded-xl border p-2.5 transition {{ $isSessionActive ? 'border-[#7655D9] bg-[#F5F2FF] dark:bg-[#2A2247]' : 'border-[var(--border)] bg-[var(--surface-secondary)]/40 hover:border-[#B69BFF]' }}"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex-1 min-w-0">
                                        <template x-if="!editing">
                                            <button
                                                type="button"
                                                wire:click="switchSession('{{ $sId }}')"
                                                class="w-full text-left"
                                            >
                                                <p class="text-xs font-semibold text-[var(--text-primary)] truncate">
                                                    {{ $sTitle }}
                                                </p>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-1 text-[11px] text-[var(--text-secondary)]">
                                                    <span class="px-1.5 py-0.5 rounded bg-[var(--surface)] border border-[var(--border)] text-[10px] font-medium">
                                                        {{ $featureLabels[$sMode] ?? $sMode }}
                                                    </span>
                                                    <span>{{ __('ourtask.ai.messages_count', ['count' => $sMsgCount]) }}</span>
                                                    @if ($sUpdated !== '')
                                                        <span>· {{ $sUpdated }}</span>
                                                    @endif
                                                </div>
                                            </button>
                                        </template>

                                        <template x-if="editing">
                                            <form x-on:submit.prevent="saveRename()" class="flex items-center gap-1.5">
                                                <input
                                                    x-ref="sessionTitleInput"
                                                    type="text"
                                                    x-model="editTitle"
                                                    x-on:keydown.escape="editing = false"
                                                    maxlength="80"
                                                    class="flex-1 min-w-0 text-xs rounded-lg border border-[#7655D9] bg-[var(--surface)] text-[var(--text-primary)] px-2 py-1 focus:ring-0"
                                                >
                                                <button
                                                    type="submit"
                                                    class="px-2 py-1 rounded-lg text-[11px] font-semibold bg-[#7655D9] text-white hover:opacity-90 transition shrink-0"
                                                >
                                                    {{ __('ourtask.ai.save_title') }}
                                                </button>
                                            </form>
                                        </template>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        <button
                                            type="button"
                                            x-on:click="editTitle = {{ \Illuminate\Support\Js::from($sTitle) }}; editing = !editing; if (editing) $nextTick(() => $refs.sessionTitleInput?.focus())"
                                            class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#7655D9] hover:bg-[var(--surface)] transition"
                                            title="{{ __('ourtask.ai.rename_session') }}"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M21.731 2.269a2.625 2.625 0 0 0-3.712 0l-1.157 1.157 3.712 3.712 1.157-1.157a2.625 2.625 0 0 0 0-3.712ZM19.513 8.199l-3.712-3.712-12.15 12.15a5.25 5.25 0 0 0-1.32 2.214l-.8 2.685a.75.75 0 0 0 .933.933l2.685-.8a5.25 5.25 0 0 0 2.214-1.32L19.513 8.2Z" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteSession('{{ $sId }}')"
                                            class="p-1 rounded-lg text-[var(--text-secondary)] hover:text-[#E05260] hover:bg-[#FFF0F1] dark:hover:bg-[#3D1B22] transition"
                                            title="{{ __('ourtask.ai.delete_session') }}"
                                        >
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M16.5 4.478v.227a48.816 48.816 0 0 1 3.878.512.75.75 0 1 1-.256 1.478l-.209-.035-1.005 13.07a3 3 0 0 1-2.991 2.77H8.084a3 3 0 0 1-2.991-2.77L4.087 6.66l-.209.035a.75.75 0 0 1-.256-1.478A48.567 48.567 0 0 1 7.5 4.705v-.227c0-1.564 1.213-2.9 2.816-2.951a52.662 52.662 0 0 1 3.369 0c1.603.051 2.815 1.387 2.815 2.951Zm-6.136-1.452a51.196 51.196 0 0 1 3.273 0C14.39 3.05 15 3.684 15 4.478v.113a49.488 49.488 0 0 0-6 0v-.113c0-.794.609-1.428 1.364-1.452Zm-.355 5.945a.75.75 0 1 0-1.5.058l.347 9a.75.75 0 1 0 1.499-.058l-.346-9Zm5.48.058a.75.75 0 1 0-1.498-.058l-.347 9a.75.75 0 0 0 1.5.058l.345-9Z" clip-rule="evenodd" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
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
