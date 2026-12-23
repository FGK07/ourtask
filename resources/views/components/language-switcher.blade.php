@php
    $currentLocale = app()->getLocale() === 'en' ? 'en' : 'id';
    $languages = [
        ['code' => 'id', 'label' => 'landing.nav.indonesian'],
        ['code' => 'en', 'label' => 'landing.nav.english'],
    ];
@endphp

<div x-data="{ languageOpen: false }"
     @click.outside="languageOpen = false"
     @keydown.escape.window="languageOpen = false"
     class="relative">
    <button type="button"
            @click="languageOpen = ! languageOpen"
            :aria-expanded="languageOpen"
            aria-haspopup="menu"
            aria-label="{{ __('landing.nav.language') }}"
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-light-on-surface transition-colors hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring dark:text-dark-on-surface dark:hover:bg-white/10">
        <x-flag-icon :country="$currentLocale" />
        <span class="text-xs font-semibold tracking-wide">{{ strtoupper($currentLocale) }}</span>
        <svg :class="languageOpen ? 'rotate-180' : ''" class="h-3 w-3 text-light-on-surface-muted transition-transform duration-150 dark:text-dark-on-surface-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 0 1 1.414 0L10 10.586l3.293-3.293a1 1 0 1 1 1.414 1.414l-4 4a1 1 0 0 1-1.414 0l-4-4a1 1 0 0 1 0-1.414z" clip-rule="evenodd"></path>
        </svg>
    </button>

    <div x-show="languageOpen"
         x-cloak
         x-transition.origin.top.right
         role="menu"
         class="absolute right-0 z-50 mt-2 w-48 overflow-hidden rounded-xl border border-light-border bg-light-surface p-1 shadow-lg dark:border-dark-border dark:bg-dark-surface">
        @foreach ($languages as $language)
            <form method="POST" action="{{ route('locale.switch') }}" role="none">
                @csrf
                <input type="hidden" name="locale" value="{{ $language['code'] }}">
                <button type="submit"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left transition-colors hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                    <x-flag-icon :country="$language['code']" />
                    <span class="text-xs font-semibold uppercase tracking-wide">{{ $language['code'] }}</span>
                    <span class="truncate text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __($language['label']) }}</span>
                    @if ($currentLocale === $language['code'])
                        <x-icon name="check" class="ms-auto h-4 w-4 text-brand-purple-dark dark:text-purple-300" />
                    @endif
                </button>
            </form>
        @endforeach
    </div>
</div>
