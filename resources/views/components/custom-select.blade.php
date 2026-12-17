@props([
    'model',
    'options' => [],
    'placeholder' => 'Select...',
    'onChange' => null,
    'compact' => false,
    'minWidth' => 'min-w-[130px]',
    'ariaLabel' => null,
])

@php
    $triggerPadding = $compact ? 'px-3 py-1.5 text-xs' : 'px-3.5 py-2 text-sm';
@endphp

<div
    x-data="{
        open: false,
        value: $wire.entangle('{{ $model }}').live,
        options: @js(array_values($options)),
        placeholder: @js($placeholder),
        selectedOption() {
            return this.options.find(opt => String(opt.value) === String(this.value ?? '')) || null;
        },
        select(val) {
            this.value = val;
            this.open = false;
            @if ($onChange)
                $nextTick(() => $wire.call('{{ $onChange }}'));
            @endif
        }
    }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="relative {{ $minWidth }}"
>
    <button
        type="button"
        @click="open = !open"
        @if ($ariaLabel) aria-label="{{ $ariaLabel }}" @endif
        :aria-expanded="open.toString()"
        class="w-full rounded-xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface hover:border-[#B69BFF] dark:hover:border-[#8C68F2] focus:outline-none focus:ring-2 focus:ring-[#B69BFF]/40 {{ $triggerPadding }} text-[#242238] dark:text-dark-on-surface flex items-center justify-between gap-2 transition"
    >
        <span class="flex items-center gap-2 min-w-0 truncate">
            <template x-if="selectedOption()?.dot">
                <span class="w-2 h-2 rounded-full shrink-0" :class="selectedOption().dot"></span>
            </template>
            <span
                class="truncate font-medium"
                :class="selectedOption() ? '' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted'"
                x-text="selectedOption()?.label ?? placeholder"
            ></span>
        </span>

        <svg
            class="w-4 h-4 shrink-0 text-[#7655D9]/70 dark:text-[#B69BFF] transition-transform duration-150"
            :class="open ? 'rotate-180' : ''"
            viewBox="0 0 20 20"
            fill="currentColor"
            aria-hidden="true"
        >
            <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        role="listbox"
        class="absolute left-0 mt-1.5 w-full min-w-[170px] max-h-60 overflow-y-auto rounded-2xl border border-[#E4DFF5] dark:border-dark-border bg-white dark:bg-dark-surface shadow-lg shadow-purple-500/10 p-1.5 z-40 space-y-0.5"
    >
        <template x-for="opt in options" :key="String(opt.value)">
            <button
                type="button"
                role="option"
                @click="select(opt.value)"
                :aria-selected="(String(opt.value) === String(value ?? '')).toString()"
                class="w-full text-left px-2.5 py-2 rounded-xl text-xs flex items-center justify-between gap-2 transition"
                :class="String(opt.value) === String(value ?? '')
                    ? 'bg-[#F5F2FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] font-medium'
                    : 'text-[#242238] dark:text-dark-on-surface hover:bg-[#F9F8FF] dark:hover:bg-dark-surface-subtle'"
            >
                <span class="flex items-center gap-2 min-w-0 truncate">
                    <template x-if="opt.dot">
                        <span class="w-2 h-2 rounded-full shrink-0" :class="opt.dot"></span>
                    </template>
                    <span class="truncate" x-text="opt.label"></span>
                </span>

                <svg
                    x-show="String(opt.value) === String(value ?? '')"
                    class="w-4 h-4 shrink-0 text-[#7655D9] dark:text-[#D4C5FF]"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                </svg>
            </button>
        </template>
    </div>
</div>
