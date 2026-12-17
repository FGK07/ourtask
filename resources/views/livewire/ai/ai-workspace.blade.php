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
    class="h-[calc(100dvh-130px)] min-h-[500px] flex flex-col lg:grid lg:grid-cols-[280px_minmax(0,1fr)] gap-4"
>
    {{-- Mobile & Tablet Slide-Over Drawer for Chat History --}}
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
                class="w-full inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl btn-primary-gradient text-xs font-semibold">
            <x-icon name="add" class="w-4 h-4" />
            <span>{{ __('ourtask.ai.new_chat') }}</span>
        </button>

        <div class="flex-1 overflow-y-auto space-y-1.5">
            @forelse($sessions as $session)
                @php $isActive = ($session['id'] ?? '') === $activeSessionId; @endphp
                <div class="flex items-center gap-1 rounded-xl px-2.5 py-2 text-xs transition {{ $isActive ? 'bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] font-semibold' : 'hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface' }}">
                    <button type="button" wire:click="switchSession('{{ $session['id'] }}')" class="flex-1 text-left truncate">
                        {{ $session['title'] ?? __('ourtask.ai.new_chat') }}
                    </button>
                    <button type="button" wire:click="deleteSession('{{ $session['id'] }}')" aria-label="{{ __('ourtask.actions.delete') }}"
                            class="p-1 rounded text-light-on-surface-muted hover:text-[#E05260]">
                        <x-icon name="delete" class="w-3.5 h-3.5" />
                    </button>
                </div>
            @empty
                <p class="text-xs text-light-on-surface-muted py-4 text-center">{{ __('ourtask.ai.no_sessions') }}</p>
            @endforelse
        </div>
    </aside>

    {{-- Desktop Left Sidebar: Chat History --}}
    <aside class="hidden lg:flex flex-col rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-4 gap-3 min-h-0">
        <div class="flex items-center justify-between">
            <h2 class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">
                {{ __('ourtask.ai.chat_history') }}
            </h2>
            <button type="button" wire:click="newSession"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg btn-primary-gradient text-xs font-semibold">
                <x-icon name="add" class="w-3.5 h-3.5" />
                <span>{{ __('ourtask.ai.new_short') }}</span>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto space-y-1.5 pr-0.5">
            @forelse($sessions as $session)
                @php $isActive = ($session['id'] ?? '') === $activeSessionId; @endphp
                <div class="flex items-center gap-1 rounded-xl px-2.5 py-2 text-xs transition {{ $isActive ? 'bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] font-semibold' : 'hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface' }}">
                    <button type="button" wire:click="switchSession('{{ $session['id'] }}')" class="flex-1 text-left truncate">
                        {{ $session['title'] ?? __('ourtask.ai.new_chat') }}
                    </button>
                    <button type="button" wire:click="deleteSession('{{ $session['id'] }}')" aria-label="{{ __('ourtask.actions.delete') }}"
                            class="p-1 rounded text-light-on-surface-muted hover:text-[#E05260]">
                        <x-icon name="delete" class="w-3.5 h-3.5" />
                    </button>
                </div>
            @empty
                <p class="text-xs text-light-on-surface-muted py-6 text-center">{{ __('ourtask.ai.no_sessions') }}</p>
            @endforelse
        </div>
    </aside>

    {{-- Main Chat Panel --}}
    <section class="flex-1 min-h-0 flex flex-col rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border overflow-hidden">
        {{-- Chat Header --}}
        <header class="shrink-0 px-3 sm:px-4 py-3 border-b border-light-border dark:border-dark-border flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <button type="button" @click="historyDrawerOpen = true" aria-label="{{ __('ourtask.ai.chat_history') }}"
                        class="lg:hidden p-2 rounded-xl border border-light-border dark:border-dark-border text-light-on-surface-muted hover:bg-light-surface-subtle shrink-0">
                    <x-icon name="menu" class="w-4 h-4" />
                </button>

                <button type="button" wire:click="newSession" aria-label="{{ __('ourtask.ai.new_chat') }}"
                        class="lg:hidden p-2 rounded-xl bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] shrink-0">
                    <x-icon name="add" class="w-4 h-4" />
                </button>

                <div class="min-w-0">
                    <h1 class="font-headline text-sm sm:text-base font-bold text-light-on-surface dark:text-dark-on-surface truncate">
                        {{ $activeSessionTitle ?: __('ourtask.ai.title') }}
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <label class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-light-border dark:border-dark-border text-[11px] font-semibold cursor-pointer">
                    <input type="checkbox" wire:model.live="useContext" class="rounded text-[#7655D9] focus:ring-[#7655D9]">
                    <span>{{ __('ourtask.ai.use_my_data') }}</span>
                </label>

                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold tabular-nums {{ $isPro ? 'bg-[#E6F8F2] text-[#1C986E] dark:bg-[#16382E] dark:text-[#4CD4A4]' : 'bg-[#F4F2FC] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#D4C5FF]' }}">
                    <span>{{ $used }}/{{ $limit }}</span>
                    <span>•</span>
                    <span>{{ $isPro ? __('ourtask.plan.pro') : __('ourtask.plan.free') }}</span>
                </span>
            </div>
        </header>

        {{-- 7 Mode Chips (Horizontal Scroll without visible scrollbar) --}}
        <div class="shrink-0 overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden flex items-center gap-1.5 px-3 sm:px-4 py-2 border-b border-light-border/60 dark:border-dark-border/60 whitespace-nowrap">
            @foreach($modes as $m)
                @php $activeMode = $mode === $m['value']; @endphp
                <button type="button"
                        wire:click="selectMode('{{ $m['value'] }}')"
                        class="px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ $activeMode ? 'btn-primary-gradient' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface' }}">
                    {{ $m['label'] }}
                </button>
            @endforeach
        </div>

        {{-- Scrollable Messages Stream --}}
        <div x-ref="chatStream" class="flex-1 min-h-0 overflow-y-auto p-3 sm:p-4 space-y-4">
            @if(empty($chatHistory) && $unlinkedDrafts->isEmpty())
                <div x-show="!(isSending && pendingPrompt)" class="h-full flex flex-col items-center justify-center text-center py-6 px-2 space-y-5">
                    <div class="w-12 h-12 rounded-2xl bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] flex items-center justify-center">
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

                    <div class="w-full max-w-2xl grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-left">
                        @foreach([__('ourtask.ai.example_1'), __('ourtask.ai.example_2'), __('ourtask.ai.example_3'), __('ourtask.ai.example_4')] as $example)
                            <button type="button"
                                    wire:click="useExample(@js($example))"
                                    class="p-3 rounded-xl border border-light-border dark:border-dark-border bg-light-surface-subtle/50 dark:bg-dark-surface-subtle/50 hover:border-[#7655D9] text-xs font-medium text-light-on-surface dark:text-dark-on-surface transition">
                                {{ $example }}
                            </button>
                        @endforeach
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
                        $entryText = $isUser
                            ? (string) ($entry['content'] ?? '')
                            : (string) ($entryPayload['summary'] ?? $entryPayload['reply'] ?? __('ourtask.ai.draft_generated'));
                    @endphp
                    <div class="flex {{ $isUser ? 'justify-end' : 'justify-start' }}">
                        <div class="min-w-0 max-w-full sm:max-w-[85%] overflow-hidden break-words rounded-2xl px-3.5 py-2.5 text-sm {{ $isUser ? 'bg-[#7655D9] text-white' : 'bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface border border-light-border/60 dark:border-dark-border/60' }}">
                            <div class="overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                                <p class="whitespace-pre-line leading-relaxed">{{ $entryText }}</p>
                                @if(! $isUser && ! empty($entryPayload['bullet_points']) && is_array($entryPayload['bullet_points']))
                                    <ul class="mt-2 list-disc list-inside space-y-1 text-xs sm:text-sm">
                                        @foreach($entryPayload['bullet_points'] as $bp)
                                            <li>{{ $bp }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>

                            @if(! $isUser)
                                {{-- Suggested Actions / Draft Review Card --}}
                                @if($entryDraftId && isset($draftItems[$entryDraftId]))
                                    <div class="mt-3 p-3 rounded-xl bg-white dark:bg-dark-surface border border-light-border dark:border-dark-border space-y-2.5">
                                        <p class="text-xs font-bold text-[#7655D9] dark:text-[#D4C5FF]">
                                            {{ __('ourtask.ai.suggested_actions_title') }} ({{ count($draftItems[$entryDraftId]) }})
                                        </p>
                                        <ul class="space-y-1 text-xs">
                                            @foreach($draftItems[$entryDraftId] as $idx => $item)
                                                <li class="flex items-center justify-between gap-2">
                                                    <span class="truncate">• {{ $item['title'] ?? $item['name'] ?? 'Item' }}</span>
                                                    <button type="button" wire:click="removeDraftItem('{{ $entryDraftId }}', {{ $idx }})"
                                                            class="text-[11px] text-[#E05260] shrink-0">
                                                        ×
                                                    </button>
                                                </li>
                                            @endforeach
                                        </ul>
                                        <div class="flex flex-wrap items-center gap-2 pt-1">
                                            <button type="button" wire:click="confirmDraft('{{ $entryDraftId }}')"
                                                    class="px-3.5 py-1.5 rounded-full btn-primary-gradient text-xs font-semibold">
                                                {{ __('ourtask.ai.confirm_apply') }}
                                            </button>
                                            <button type="button" wire:click="discardDraft('{{ $entryDraftId }}')"
                                                    class="px-3.5 py-1.5 rounded-full border border-light-border dark:border-dark-border text-xs font-semibold">
                                                {{ __('ourtask.ai.dismiss') }}
                                            </button>
                                        </div>
                                    </div>
                                @elseif($entryStatus === 'confirmed')
                                    <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#E6F8F2] dark:bg-[#16382E] text-[#25B987]">
                                        <x-icon name="check_circle" class="w-3.5 h-3.5" />
                                        <span>{{ __('ourtask.ai.applied_badge') }}</span>
                                    </div>
                                @endif

                                {{-- Response Action Buttons: Copy, Regenerate, Feedback --}}
                                <div class="mt-2.5 pt-2 border-t border-light-border/50 dark:border-dark-border/50 flex flex-wrap items-center gap-2 text-[11px] text-light-on-surface-muted">
                                    <button type="button"
                                            @click="navigator.clipboard?.writeText(@js($entryText))"
                                            class="hover:text-light-on-surface dark:hover:text-dark-on-surface transition">
                                        {{ __('ourtask.ai.copy_response') }}
                                    </button>
                                    <span>•</span>
                                    <button type="button" wire:click="regenerateLast"
                                            class="hover:text-light-on-surface dark:hover:text-dark-on-surface transition">
                                        {{ __('ourtask.ai.regenerate') }}
                                    </button>
                                    <span>•</span>
                                    <button type="button" wire:click="setMessageFeedback('{{ $entry['id'] ?? '' }}', 'up')"
                                            class="px-1.5 py-0.5 rounded {{ $feedback === 'up' ? 'bg-[#E6F8F2] text-[#25B987]' : '' }}">
                                        👍
                                    </button>
                                    <button type="button" wire:click="setMessageFeedback('{{ $entry['id'] ?? '' }}', 'down')"
                                            class="px-1.5 py-0.5 rounded {{ $feedback === 'down' ? 'bg-[#FFF0F1] text-[#E05260]' : '' }}">
                                        👎
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif

            {{-- Optimistic User Bubble + AI Thinking Indicator --}}
            <template x-if="isSending && pendingPrompt">
                <div class="space-y-4">
                    <div class="flex justify-end">
                        <div class="min-w-0 max-w-full sm:max-w-[85%] overflow-hidden break-words rounded-2xl px-3.5 py-2.5 text-sm bg-[#7655D9] text-white">
                            <p class="whitespace-pre-line leading-relaxed" x-text="pendingPrompt"></p>
                        </div>
                    </div>
                    <div class="flex justify-start">
                        <div class="min-w-0 max-w-full sm:max-w-[85%] rounded-2xl px-3.5 py-2.5 text-sm bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface-muted dark:text-dark-on-surface-muted border border-light-border/60 dark:border-dark-border/60 flex items-center gap-2">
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

        {{-- Pinned Input Composer --}}
        <form @submit.prevent="submitChat"
              class="shrink-0 p-3 pb-2 sm:pb-3 border-t border-light-border dark:border-dark-border bg-light-surface dark:bg-dark-surface">
            <div class="flex items-end gap-2">
                <textarea
                    x-model="draftInput"
                    @keydown.enter.exact.prevent="submitChat()"
                    rows="1"
                    placeholder="{{ __('ourtask.ai.chat_placeholder') }}"
                    class="min-w-0 flex-1 resize-none rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface-subtle px-3.5 py-2.5 text-sm text-light-on-surface dark:text-dark-on-surface focus:border-[#7655D9] focus:ring-[#7655D9] max-h-32"
                ></textarea>

                <button type="submit"
                        :disabled="isSending"
                        aria-label="{{ __('ourtask.ai.generate_btn') }}"
                        class="w-10 h-10 rounded-full btn-primary-gradient flex items-center justify-center shrink-0 disabled:opacity-70 shadow-sm">
                    <svg x-show="!isSending" class="w-5 h-5 text-white translate-x-[0.5px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z" />
                    </svg>
                    <svg x-cloak x-show="isSending" class="w-4 h-4 text-white animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                    </svg>
                </button>
            </div>
        </form>
    </section>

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
