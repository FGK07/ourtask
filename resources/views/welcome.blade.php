<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#7655D9">
        <title>OurTask | Task Management</title>
        <meta name="title" content="OurTask | Task Management">
        <link rel="manifest" href="/manifest.json">
        <link rel="icon" type="image/webp" href="{{ asset('icons/Icon OurTask.webp') }}">
        <link rel="apple-touch-icon" href="{{ asset('icons/Icon OurTask.webp') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
        <script>
            (function () {
                const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (isDark) document.documentElement.classList.add('dark');
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-surface-light dark:bg-surface-dark text-ink-light dark:text-ink-dark min-h-screen flex flex-col items-center justify-center p-6">
        <div class="w-full max-w-md rounded-2xl bg-white dark:bg-[#1E1C2E] border border-gray-200 dark:border-white/10 p-8 shadow-lg text-center space-y-6">
            <div class="flex flex-col items-center gap-3">
                <span class="w-12 h-12 rounded-xl bg-primary text-white flex items-center justify-center text-lg font-bold">OT</span>
                <h1 class="text-2xl font-bold">{{ __('ourtask.app_name') }}</h1>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('ourtask.tagline') }}</p>
            </div>

            <div class="flex flex-col gap-3">
                @auth
                    <a href="{{ route('tasks.index', ['view' => 'today']) }}"
                       class="w-full px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-600 text-white font-medium text-sm transition">
                        {{ __('ourtask.nav.today') }}
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="w-full px-4 py-2.5 rounded-lg bg-primary hover:bg-primary-600 text-white font-medium text-sm transition">
                        {{ __('Log in') }}
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                           class="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-white/15 hover:bg-gray-50 dark:hover:bg-white/5 font-medium text-sm transition">
                            {{ __('Register') }}
                        </a>
                    @endif
                    <a href="{{ route('auth.google.redirect') }}"
                       class="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-white/15 hover:bg-gray-50 dark:hover:bg-white/5 font-medium text-sm transition">
                        {{ __('ourtask.auth.continue_with_google') }}
                    </a>
                @endauth
            </div>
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
