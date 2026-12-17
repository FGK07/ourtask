@php
    $used = (int) ($quota['used'] ?? 0);
    $limit = max(1, (int) ($quota['limit'] ?? 1));
    $usagePercent = min(100, (int) round(($used / $limit) * 100));
@endphp

<div
    x-data="{
        historyDrawerOpen: false,
        draftInput: $wire.entangle('prompt'),
        pendingPrompt: '',
        isSending: false,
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
            if (!text) {
                return;
            }
            this.pendingPrompt = text;
            this.draftInput = '';
            this.isSending = true;
            this.scrollToBottom();
            try {
                await this.$wire.generate(text);
            } finally {
                this.isSending = false;
                this.pendingPrompt = '';
                this.scrollToBottom();
            }
        }
    }"
    @ai-generate-finished.window="isSending = false; pendingPrompt = ''; if ($event.detail?.restorePrompt) { draftInput = $event.detail.restorePrompt; } scrollToBottom();"
    @ai-session-switched.window="historyDrawerOpen = false; scrollToBottom();"
    class="flex flex-col gap-5"
>
    {{-- Page Header (Stitch Reference) --}}
    <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex flex-col gap-1 min-w-0">
            <div class="flex items-center gap-2.5">
                <svg class="w-7 h-7 text-[#7655D9] dark:text-dark-primary shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 4.5a.75.75 0 0 1 .721.544l.813 2.846a3.75 3.75 0 0 0 2.576 2.576l2.846.813a.75.75 0 0 1 0 1.442l-2.846.813a3.75 3.75 0 0 0-2.576 2.576l-.813 2.846a.75.75 0 0 1-1.442 0l-.813-2.846a3.75 3.75 0 0 0-2.576-2.576l-2.846-.813a.75.75 0 0 1 0-1.442l2.846-.813A3.75 3.75 0 0 0 7.466 7.89l.813-2.846A.75.75 0 0 1 9 4.5ZM18 1.5a.75.75 0 0 1 .728.568l.258 1.036c.236.94.97 1.674 1.91 1.91l1.036.258a.75.75 0 0 1 0 1.456l-1.036.258a2.625 2.625 0 0 0-1.91 1.91l-.258 1.036a.75.75 0 0 1-1.456 0l-.258-1.036a2.625 2.625 0 0 0-1.91-1.91l-1.036-.258a.75.75 0 0 1 0-1.456l1.036-.258a2.625 2.625 0 0 0 1.91-1.91l.258-1.036A.75.75 0 0 1 18 1.5Z" clip-rule="evenodd" />
                </svg>
                <h1 class="font-headline text-2xl sm:text-headline-lg text-light-on-surface dark:text-dark-on-surface leading-none">
                    {{ __('ourtask.ai.title') }}
                </h1>
            </div>
            <p class="font-body text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                {{ __('ourtask.ai.subtitle') }}
            </p>
        </div>

        {{-- AI Usage Card --}}
        <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-xl px-4 py-3 flex flex-col gap-2 min-w-[240px] sm:min-w-[260px] shrink-0">
            <div class="flex items-center justify-between gap-3">
                <span class="font-label text-xs font-semibold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.ai.usage_title') }} ({{ $isPro ? __('ourtask.plan.pro') : __('ourtask.plan.free') }})
                </span>
                <span class="font-label text-[11px] font-medium text-light-on-surface-muted dark:text-dark-on-surface-muted tabular-nums">
                    {{ __('ourtask.ai.usage_requests_today', ['used' => $used, 'limit' => $quota['limit'] ?? 0]) }}
                </span>
            </div>
            <div class="w-full h-2 rounded-full bg-[#E4DFF5] dark:bg-dark-surface-subtle overflow-hidden">
                <div class="h-full rounded-full btn-primary-gradient transition-all duration-300" style="width: {{ $usagePercent }}%;"></div>
            </div>
        </article>
    </header>

    {{-- Mobile Slide-Over Drawer for Chat History --}}
    <div x-show="historyDrawerOpen"
         x-cloak
         x-transition.opacity
         @click="historyDrawerOpen = false"
         class="fixed inset-0 z-40 bg-black/40 lg:hidden"></div>

    <aside
        x-show="historyDrawerOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed inset-y-0 left-0 z-50 w-72 bg-light-surface dark:bg-dark-surface border-r border-light-border dark:border-dark-border p-4 flex flex-col gap-3 lg:hidden"
    >
        <div class="flex items-center justify-between">
            <h2 class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                {{ __('ourtask.ai.chat_history') }}
            </h2>
            <button type="button" @click="historyDrawerOpen = false" aria-label="{{ __('ourtask.actions.close') }}"
                    class="p-1.5 rounded-lg text-light-on-surface-muted hover:bg-light-surface-subtle">
                <x-icon name="close" class="w-4 h-4" />
            </button>
        </div>

        <button type="button" wire:click="newSession"
                class="w-full inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-full btn-primary-gradient text-xs font-semibold">
            <x-icon name="add" class="w-4 h-4" />
            <span>{{ __('ourtask.ai.new_chat') }}</span>
        </button>

        <div class="flex-1 overflow-y-auto space-y-1.5">
            @forelse($sessions as $session)
                @php $isActive = ($session['id'] ?? '') === $activeSessionId; @endphp
                <div class="group flex items-center gap-1.5 rounded-xl px-2.5 py-2 text-xs transition {{ $isActive ? 'bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] font-semibold' : 'hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface' }}">
                    <button type="button" wire:click="switchSession('{{ $session['id'] }}')" class="flex-1 text-left truncate">
                        {{ $session['title'] ?? __('ourtask.ai.new_chat') }}
                    </button>
                    <button type="button" wire:click="deleteSession('{{ $session['id'] }}')" aria-label="{{ __('ourtask.actions.delete') }}"
                            class="p-1 rounded text-light-on-surface-muted hover:text-[#E05260]">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                    </button>
                </div>
            @empty
                <p class="text-xs text-light-on-surface-muted py-4 text-center">{{ __('ourtask.ai.no_sessions') }}</p>
            @endforelse
        </div>
    </aside>

    {{-- Main 3-Zone Responsive Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-[240px_minmax(0,1fr)] xl:grid-cols-[240px_minmax(0,1fr)_280px] gap-4 items-start">
        {{-- Zone 1: Desktop/Tablet Left Chat History --}}
        <aside class="hidden lg:flex flex-col rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 gap-3 h-[calc(100dvh-210px)] min-h-[520px]">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.ai.chat_history') }}
                </h2>
                <button type="button" wire:click="newSession"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full btn-primary-gradient text-xs font-semibold shrink-0">
                    <x-icon name="add" class="w-3.5 h-3.5" />
                    <span>{{ __('ourtask.ai.new_short') }}</span>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto space-y-1.5 pr-0.5">
                @forelse($sessions as $session)
                    @php $isActive = ($session['id'] ?? '') === $activeSessionId; @endphp
                    <div class="group flex items-center gap-1.5 rounded-xl px-2.5 py-2 text-xs transition {{ $isActive ? 'bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] font-semibold' : 'hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface' }}">
                        <button type="button" wire:click="switchSession('{{ $session['id'] }}')" class="flex-1 text-left truncate">
                            {{ $session['title'] ?? __('ourtask.ai.new_chat') }}
                        </button>
                        <button type="button" wire:click="deleteSession('{{ $session['id'] }}')" aria-label="{{ __('ourtask.actions.delete') }}"
                                class="opacity-60 group-hover:opacity-100 p-1 rounded text-light-on-surface-muted hover:text-[#E05260] transition">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                        </button>
                    </div>
                @empty
                    <p class="text-xs text-light-on-surface-muted py-6 text-center">{{ __('ourtask.ai.no_sessions') }}</p>
                @endforelse
            </div>
        </aside>

        {{-- Zone 2: Main Chat Workspace --}}
        <section class="min-w-0 flex flex-col rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border h-[calc(100dvh-210px)] min-h-[520px] overflow-hidden">
            {{-- Chat Top Bar --}}
            <div class="shrink-0 px-3.5 sm:px-4 py-2.5 border-b border-light-border dark:border-dark-border flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" @click="historyDrawerOpen = true" aria-label="{{ __('ourtask.ai.chat_history') }}"
                            class="lg:hidden p-1.5 rounded-lg border border-light-border dark:border-dark-border text-light-on-surface-muted hover:bg-light-surface-subtle shrink-0">
                        <x-icon name="menu" class="w-4 h-4" />
                    </button>
                    <span class="text-xs font-bold text-light-on-surface dark:text-dark-on-surface truncate">
                        {{ $activeSessionTitle ?: __('ourtask.ai.new_chat') }}
                    </span>
                </div>

                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-light-border dark:border-dark-border text-[11px] font-semibold cursor-pointer shrink-0">
                    <input type="checkbox" wire:model.live="useContext" class="rounded text-[#7655D9] focus:ring-[#7655D9]">
                    <span>{{ __('ourtask.ai.use_my_data') }}</span>
                </label>
            </div>

            {{-- 7 Mode Chips --}}
            <div class="shrink-0 overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden flex items-center gap-1.5 px-3.5 sm:px-4 py-2 border-b border-light-border/60 dark:border-dark-border/60 whitespace-nowrap">
                @foreach($modes as $m)
                    @php $activeMode = $mode === $m['value']; @endphp
                    <button type="button"
                            wire:click="selectMode('{{ $m['value'] }}')"
                            class="px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeMode ? 'btn-primary-gradient' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface' }}">
                        {{ $m['label'] }}
                    </button>
                @endforeach
            </div>

            {{-- Scrollable Chat Stream --}}
            <div x-ref="chatStream" class="flex-1 min-h-0 overflow-y-auto p-3.5 sm:p-5 space-y-4">
                @if(empty($chatHistory) && $unlinkedDrafts->isEmpty())
                    <div x-show="!(isSending && pendingPrompt)" class="h-full flex flex-col items-center justify-center text-center py-6 px-2 space-y-4">
                        <div class="w-12 h-12 rounded-2xl btn-primary-gradient text-white flex items-center justify-center shadow-sm">
                            <x-icon name="auto_awesome" class="w-6 h-6" />
                        </div>
                        <div class="max-w-md space-y-1">
                            <h2 class="font-headline text-base sm:text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.ai.title') }}
                            </h2>
                            <p class="text-xs sm:text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ __('ourtask.ai.welcome_message') }}
                            </p>
                        </div>
                    </div>
                @else
                    @foreach($chatHistory as $entry)
                        @php
                            $isUser = ($entry['role'] ?? '') === 'user';
                            $entryDraftId = $entry['draft_id'] ?? null;
                            $entryPayload = is_array($entry['payload'] ?? null) ? $entry['payload'] : [];
                            $entryStatus = $entry['draft_status'] ?? 'pending';
                            $feedback = $entry['feedback'] ?? null;
                            $entryTime = ! empty($entry['created_at']) ? \Carbon\CarbonImmutable::parse($entry['created_at'])->format('H:i') : '';
                            $entryText = $isUser
                                ? (string) ($entry['content'] ?? '')
                                : (string) ($entryPayload['summary'] ?? $entryPayload['reply'] ?? __('ourtask.ai.draft_generated'));
                        @endphp

                        @if($isUser)
                            <div class="flex justify-end">
                                <div class="min-w-0 max-w-[85%] sm:max-w-[78%] rounded-2xl rounded-tr-sm btn-primary-gradient text-white px-4 py-2.5 flex flex-col gap-1 overflow-hidden break-words">
                                    <p class="text-sm leading-relaxed whitespace-pre-line">{{ $entryText }}</p>
                                    @if($entryTime !== '')
                                        <span class="text-[10px] text-white/80 self-end tabular-nums">{{ $entryTime }}</span>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="flex items-start gap-2.5">
                                <span class="w-8 h-8 rounded-lg btn-primary-gradient text-white flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                    <x-icon name="auto_awesome" class="w-4 h-4" />
                                </span>

                                <article class="flex-1 min-w-0 bg-light-surface dark:bg-dark-surface border border-slate-200/80 dark:border-dark-border rounded-2xl rounded-tl-sm p-3.5 sm:p-4 space-y-3 overflow-hidden break-words">
                                    <div class="overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                                        <p class="text-sm text-light-on-surface dark:text-dark-on-surface leading-relaxed whitespace-pre-line">{{ $entryText }}</p>
                                        @if(! empty($entryPayload['bullet_points']) && is_array($entryPayload['bullet_points']))
                                            <ul class="mt-2 list-disc list-inside space-y-1 text-xs sm:text-sm text-light-on-surface dark:text-dark-on-surface">
                                                @foreach($entryPayload['bullet_points'] as $bp)
                                                    <li>{{ $bp }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>

                                    @if($entryDraftId && isset($draftItems[$entryDraftId]))
                                        <div class="bg-light-canvas dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border rounded-xl p-3 space-y-2.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-xs font-bold text-[#7655D9] dark:text-[#D4C5FF]">
                                                    {{ __('ourtask.ai.suggested_actions_title') }} ({{ count($draftItems[$entryDraftId]) }})
                                                </span>
                                                <div class="flex items-center gap-1.5">
                                                    <button type="button" wire:click="discardDraft('{{ $entryDraftId }}')"
                                                            class="px-2.5 py-1 rounded-lg bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-[11px] font-semibold text-light-on-surface-muted hover:text-[#E05260]">
                                                        {{ __('ourtask.ai.dismiss') }}
                                                    </button>
                                                    <button type="button" wire:click="confirmDraft('{{ $entryDraftId }}')"
                                                            class="px-2.5 py-1 rounded-lg bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] text-[11px] font-semibold">
                                                        {{ __('ourtask.ai.confirm_apply') }}
                                                    </button>
                                                </div>
                                            </div>
                                            <ul class="divide-y divide-light-border/60 dark:divide-dark-border/60 text-xs">
                                                @foreach($draftItems[$entryDraftId] as $idx => $item)
                                                    <li class="py-1.5 flex items-center justify-between gap-2">
                                                        <span class="truncate text-light-on-surface dark:text-dark-on-surface">• {{ $item['title'] ?? $item['name'] ?? 'Item' }}</span>
                                                        <button type="button" wire:click="removeDraftItem('{{ $entryDraftId }}', {{ $idx }})"
                                                                class="text-[11px] text-[#E05260] shrink-0">
                                                            ×
                                                        </button>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @elseif($entryStatus === 'confirmed')
                                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]">
                                            <x-icon name="check_circle" class="w-3.5 h-3.5" />
                                            <span>{{ __('ourtask.ai.applied_badge') }}</span>
                                        </div>
                                    @endif

                                    <footer class="flex items-center justify-between pt-1 border-t border-light-border/50 dark:border-dark-border/50 text-[11px] text-light-on-surface-muted">
                                        <div class="flex items-center gap-2">
                                            <button type="button" wire:click="setMessageFeedback('{{ $entry['id'] ?? '' }}', 'up')"
                                                    class="p-1 rounded hover:bg-light-surface-subtle {{ $feedback === 'up' ? 'bg-[#E6F8F2] text-[#25B987]' : '' }}">
                                                👍
                                            </button>
                                            <button type="button" wire:click="setMessageFeedback('{{ $entry['id'] ?? '' }}', 'down')"
                                                    class="p-1 rounded hover:bg-light-surface-subtle {{ $feedback === 'down' ? 'bg-[#FFF0F1] text-[#E05260]' : '' }}">
                                                👎
                                            </button>
                                            <button type="button" @click="navigator.clipboard?.writeText(@js($entryText))"
                                                    class="px-1.5 py-0.5 rounded hover:bg-light-surface-subtle hover:text-light-on-surface">
                                                {{ __('ourtask.ai.copy') }}
                                            </button>
                                            <button type="button" wire:click="regenerateLast"
                                                    class="px-1.5 py-0.5 rounded hover:bg-light-surface-subtle hover:text-light-on-surface">
                                                {{ __('ourtask.ai.regenerate') }}
                                            </button>
                                        </div>
                                        @if($entryTime !== '')
                                            <span class="tabular-nums">{{ $entryTime }}</span>
                                        @endif
                                    </footer>
                                </article>
                            </div>
                        @endif
                    @endforeach
                @endif

                {{-- Optimistic User Bubble + AI Thinking Indicator --}}
                <template x-if="isSending && pendingPrompt">
                    <div class="space-y-4">
                        <div class="flex justify-end">
                            <div class="min-w-0 max-w-[85%] sm:max-w-[78%] rounded-2xl rounded-tr-sm btn-primary-gradient text-white px-4 py-2.5 overflow-hidden break-words">
                                <p class="text-sm leading-relaxed whitespace-pre-line" x-text="pendingPrompt"></p>
                            </div>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-8 h-8 rounded-lg btn-primary-gradient text-white flex items-center justify-center shrink-0 mt-0.5" aria-hidden="true">
                                <x-icon name="auto_awesome" class="w-4 h-4" />
                            </span>
                            <div class="rounded-2xl rounded-tl-sm px-4 py-3 text-sm bg-light-surface dark:bg-dark-surface text-light-on-surface-muted border border-slate-200/80 dark:border-dark-border flex items-center gap-2">
                                <span class="flex items-center gap-1" aria-hidden="true">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#7655D9] animate-bounce [animation-delay:-0.3s]"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#7655D9] animate-bounce [animation-delay:-0.15s]"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#7655D9] animate-bounce"></span>
                                </span>
                                <span class="text-xs font-medium">{{ __('ourtask.ai.generating') }}</span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Bottom Suggestions & Pill Chat Composer --}}
            <div class="shrink-0 px-3.5 sm:px-4 pt-2.5 pb-3 border-t border-light-border/60 dark:border-dark-border/60 space-y-2.5 bg-light-surface dark:bg-dark-surface">
                <div class="overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden flex items-center gap-1.5 whitespace-nowrap">
                    @foreach([__('ourtask.ai.chip_1'), __('ourtask.ai.chip_2'), __('ourtask.ai.chip_3')] as $chip)
                        <button type="button"
                                wire:click="useExample(@js($chip))"
                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-light-canvas dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border text-xs font-medium text-light-on-surface dark:text-dark-on-surface hover:bg-[#EDE7FF] dark:hover:bg-[#2A2247] whitespace-nowrap shrink-0 transition">
                            <span>{{ $chip }}</span>
                            <span class="text-light-on-surface-muted">›</span>
                        </button>
                    @endforeach
                </div>

                <form @submit.prevent="submitChat"
                      class="bg-light-canvas dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border rounded-full px-3 py-1.5 flex items-center gap-2">
                    <button type="button" wire:click="newSession" aria-label="{{ __('ourtask.ai.new_chat') }}"
                            class="w-8 h-8 rounded-full flex items-center justify-center text-[#7655D9] dark:text-[#D4C5FF] hover:bg-[#EDE7FF] dark:hover:bg-[#2A2247] shrink-0 transition">
                        <x-icon name="add" class="w-4 h-4" />
                    </button>

                    <textarea
                        x-model="draftInput"
                        @keydown.enter.exact.prevent="submitChat()"
                        rows="1"
                        placeholder="{{ __('ourtask.ai.chat_placeholder') }}"
                        class="min-w-0 flex-1 resize-none bg-transparent border-0 focus:ring-0 py-2.5 leading-5 text-[13px] sm:text-sm text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-muted placeholder:whitespace-nowrap placeholder:truncate max-h-24"
                    ></textarea>

                    <button type="submit"
                            :disabled="isSending"
                            aria-label="{{ __('ourtask.ai.generate_btn') }}"
                            class="w-9 h-9 rounded-full btn-primary-gradient flex items-center justify-center shrink-0 disabled:opacity-70 shadow-sm">
                        <svg x-show="!isSending" class="w-5 h-5 text-white translate-x-[0.5px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z" />
                        </svg>
                        <svg x-cloak x-show="isSending" class="w-4 h-4 text-white animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                        </svg>
                    </button>
                </form>
            </div>
        </section>

        {{-- Zone 3: Stitch Right Helper Sidebar (3 Cards) --}}
        <div class="lg:col-span-2 xl:col-span-1 grid grid-cols-1 md:grid-cols-3 xl:grid-cols-1 gap-4">
            {{-- Card 1: Quick Actions (2x3 Grid) --}}
            <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 space-y-3">
                <div class="flex items-center gap-2">
                    <x-icon name="bolt" class="w-4 h-4 text-[#7655D9] dark:text-[#D4C5FF]" />
                    <h2 class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.ai.quick_actions_title') }}
                    </h2>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach(array_slice($modes, 0, 6) as $qa)
                        <button type="button"
                                wire:click="selectMode('{{ $qa['value'] }}')"
                                class="p-2.5 rounded-xl border text-left text-xs font-semibold transition {{ $mode === $qa['value'] ? 'border-[#7655D9] bg-[#F5F2FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF]' : 'border-light-border dark:border-dark-border bg-light-canvas/60 dark:bg-dark-surface-subtle/60 text-light-on-surface dark:text-dark-on-surface hover:border-[#B69BFF]' }}">
                            {{ $qa['label'] }}
                        </button>
                    @endforeach
                </div>
            </article>

            {{-- Card 2: Example Prompts --}}
            <article class="bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 space-y-3">
                <h2 class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.ai.examples_title') }}
                </h2>
                <div class="space-y-2">
                    @foreach([__('ourtask.ai.example_1'), __('ourtask.ai.example_2'), __('ourtask.ai.example_3'), __('ourtask.ai.example_4')] as $example)
                        <button type="button"
                                wire:click="useExample(@js($example))"
                                class="w-full text-left p-2.5 rounded-xl border border-light-border/70 dark:border-dark-border/70 bg-light-canvas/50 dark:bg-dark-surface-subtle/50 hover:border-[#7655D9] text-xs text-light-on-surface dark:text-dark-on-surface transition">
                            {{ $example }}
                        </button>
                    @endforeach
                </div>
            </article>

            {{-- Card 3: Pro Upgrade Card (Free Users Only) --}}
            @if(! $isPro)
                <article class="bg-gradient-to-b from-[#F5F2FF] to-[#EDE7FF] dark:from-[#2A2247] dark:to-[#1F1836] border border-[#E4DFF5] dark:border-dark-border rounded-2xl p-4 space-y-3">
                    <h2 class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                        {{ __('ourtask.ai.pro_card_title') }}
                    </h2>
                    <ul class="space-y-1.5 text-xs text-light-on-surface dark:text-dark-on-surface">
                        @foreach([__('ourtask.ai.pro_benefit_1'), __('ourtask.ai.pro_benefit_2'), __('ourtask.ai.pro_benefit_3'), __('ourtask.ai.pro_benefit_4')] as $benefit)
                            <li class="flex items-start gap-2">
                                <span class="text-[#25B987] font-bold">✓</span>
                                <span>{{ $benefit }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('profile.edit') }}"
                       class="block w-full text-center py-2 rounded-xl btn-primary-gradient text-xs font-semibold">
                        {{ __('ourtask.upgrade.cta') }}
                    </a>
                </article>
            @endif
        </div>
    </div>

    {{-- Upgrade to Pro Modal --}}
    @if($showUpgradeModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
             role="dialog" aria-modal="true">
            <div class="w-full max-w-md bg-light-surface dark:bg-dark-surface rounded-2xl border border-light-border dark:border-dark-border shadow-xl p-6 space-y-4">
                <h3 class="font-headline text-lg font-bold text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.upgrade.modal_title') }}
                </h3>
                <p class="text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                    {{ __('ourtask.upgrade.body') }}
                </p>
                <div class="flex justify-end gap-2">
                    <x-secondary-button type="button" wire:click="$set('showUpgradeModal', false)">
                        {{ __('ourtask.actions.close') }}
                    </x-secondary-button>
                    <a href="{{ route('profile.edit') }}" class="px-4 py-2 rounded-xl btn-primary-gradient text-sm font-semibold">
                        {{ __('ourtask.upgrade.cta') }}
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
