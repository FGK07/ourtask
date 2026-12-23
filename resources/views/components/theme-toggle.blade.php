<button {{ $attributes->merge([
    'type' => 'button',
    'class' => 'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-light-border bg-light-surface text-light-on-surface-muted transition-colors hover:bg-light-surface-subtle hover:text-light-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring dark:border-dark-border dark:bg-dark-surface-subtle dark:text-dark-on-surface-muted dark:hover:bg-dark-surface-elevated dark:hover:text-dark-on-surface',
]) }}
        x-data
        @click="$store.theme.toggle()"
        role="switch"
        :aria-checked="$store.theme.isDark"
        aria-checked="false"
        :aria-label="$store.theme.isDark ? '{{ __('ourtask.auth.theme_switch_to_light') }}' : '{{ __('ourtask.auth.theme_switch_to_dark') }}'"
        aria-label="{{ __('ourtask.auth.theme_switch_to_dark') }}"
        translate="no">
    <svg x-show="! $store.theme.isDark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" translate="no">
        <path d="M12.1 2.2a.9.9 0 0 0-1-.35A9.5 9.5 0 1 0 22.15 12.9a.9.9 0 0 0-1.05-1.1A7 7 0 0 1 12.1 2.2z"></path>
    </svg>
    <svg x-show="$store.theme.isDark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" translate="no">
        <path d="M12 4a1 1 0 0 1-1-1V2a1 1 0 0 1 2 0v1a1 1 0 0 1-1 1zm0 18a1 1 0 0 1-1-1v-1a1 1 0 0 1 2 0v1a1 1 0 0 1-1 1zM4 13H3a1 1 0 0 1 0-2h1a1 1 0 0 1 0 2zm17 0h-1a1 1 0 0 1 0-2h1a1 1 0 0 1 0 2zM5.64 6.64a1 1 0 0 1-1.42-1.42l.71-.7a1 1 0 0 1 1.41 1.41l-.7.71zm13.43 13.43a1 1 0 0 1-1.42-1.42l.71-.7a1 1 0 1 1 1.41 1.41l-.7.71zm0-14.14-.71-.7a1 1 0 0 1 1.42-1.42l.7.71a1 1 0 0 1-1.41 1.41zM5.64 19.36l-.71-.7a1 1 0 0 1 1.42-1.42l.7.71a1 1 0 0 1-1.41 1.41zM12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"></path>
    </svg>
</button>
