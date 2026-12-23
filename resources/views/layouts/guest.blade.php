<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#7655D9">

        <title>OurTask | Task Management</title>
        <meta name="title" content="OurTask | Task Management">

        <!-- PWA Manifest & Icons -->
        <link rel="manifest" href="/manifest.json">
        <link rel="icon" type="image/webp" href="{{ asset('icons/Icon OurTask.webp') }}">
        <link rel="apple-touch-icon" href="{{ asset('icons/Icon OurTask.webp') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">

        <script>
            (function () {
                const root = document.documentElement;
                const storageKey = 'ourtask-theme';
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                let stored = null;

                try {
                    stored = localStorage.getItem(storageKey);
                } catch (error) {
                    stored = null;
                }

                const mode = ['light', 'dark', 'system'].includes(stored) ? stored : 'system';
                const isDark = mode === 'dark' || (mode === 'system' && prefersDark);

                root.classList.toggle('dark', isDark);
                root.setAttribute('data-theme', isDark ? 'dark' : 'light');
                root.setAttribute('data-theme-mode', mode);
            })();
        </script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-light-canvas dark:bg-dark-canvas text-light-on-surface dark:text-dark-on-surface">
        <x-toast-notification />

        <div class="relative min-h-screen w-full overflow-hidden flex items-center justify-center px-gutter-lg py-8 sm:px-6 sm:py-12 bg-light-canvas dark:bg-dark-canvas">
            {{-- Subtle atmospheric lavender waves from the Stitch login design --}}
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                <svg class="absolute -top-6 -right-10 w-[300px] h-[180px] opacity-75 dark:opacity-20 sm:w-[420px] sm:h-[240px]" viewBox="0 0 300 180" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M40 0H300V145C225 140 155 110 105 60C75 30 55 12 40 0Z" fill="#EAE3FF"></path>
                </svg>
                <svg class="absolute -bottom-8 -left-10 w-[340px] h-[200px] opacity-85 dark:opacity-20 sm:w-[460px] sm:h-[280px]" viewBox="0 0 340 200" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M-20 65C55 30 140 45 205 100C260 148 300 180 340 200H-20V65Z" fill="#EAE3FF"></path>
                    <path d="M-20 125C40 100 110 115 165 160C195 184 220 195 255 200H-20V125Z" fill="#E4DFF5" fill-opacity="0.75"></path>
                </svg>
            </div>

            <main class="relative z-10 w-full sm:max-w-[460px] bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl auth-card-shadow px-6 py-8 sm:px-10 sm:py-10">
                <button type="button"
                        x-data="authThemeToggle"
                        @click="toggle()"
                        role="switch"
                        :aria-checked="isDark"
                        aria-checked="false"
                        :aria-label="isDark ? '{{ __('ourtask.auth.theme_switch_to_light') }}' : '{{ __('ourtask.auth.theme_switch_to_dark') }}'"
                        aria-label="{{ __('ourtask.auth.theme_switch_to_dark') }}"
                        translate="no"
                        class="absolute right-4 top-4 z-20 inline-flex h-9 w-9 items-center justify-center rounded-lg border border-light-border bg-light-surface text-light-on-surface-muted transition-colors hover:bg-light-surface-subtle hover:text-light-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring dark:border-dark-border dark:bg-dark-surface-subtle dark:text-dark-on-surface-muted dark:hover:bg-dark-surface-elevated dark:hover:text-dark-on-surface sm:right-5 sm:top-5">
                    <svg x-show="! isDark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" translate="no">
                        <path d="M12.1 2.2a.9.9 0 0 0-1-.35A9.5 9.5 0 1 0 22.15 12.9a.9.9 0 0 0-1.05-1.1A7 7 0 0 1 12.1 2.2z"></path>
                    </svg>
                    <svg x-show="isDark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" translate="no">
                        <path d="M12 4a1 1 0 0 1-1-1V2a1 1 0 0 1 2 0v1a1 1 0 0 1-1 1zm0 18a1 1 0 0 1-1-1v-1a1 1 0 0 1 2 0v1a1 1 0 0 1-1 1zM4 13H3a1 1 0 0 1 0-2h1a1 1 0 0 1 0 2zm17 0h-1a1 1 0 0 1 0-2h1a1 1 0 0 1 0 2zM5.64 6.64a1 1 0 0 1-1.42-1.42l.71-.7a1 1 0 0 1 1.41 1.41l-.7.71zm13.43 13.43a1 1 0 0 1-1.42-1.42l.71-.7a1 1 0 1 1 1.41 1.41l-.7.71zm0-14.14-.71-.7a1 1 0 0 1 1.42-1.42l.7.71a1 1 0 0 1-1.41 1.41zM5.64 19.36l-.71-.7a1 1 0 0 1 1.42-1.42l.7.71a1 1 0 0 1-1.41 1.41zM12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"></path>
                    </svg>
                </button>

                @isset($header)
                    {{ $header }}
                @else
                    <header class="flex flex-col items-center text-center mb-6">
                        <a href="/" class="inline-flex items-center gap-2.5 font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface">
                            <span class="w-10 h-10 rounded-xl bg-brand-purple text-white flex items-center justify-center text-base font-bold">OT</span>
                            <span>{{ __('ourtask.app_name') }}</span>
                        </a>
                    </header>
                @endisset

                {{ $slot }}
            </main>
        </div>

        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch(() => {});
                });
            }
        </script>
    </body>
</html>
