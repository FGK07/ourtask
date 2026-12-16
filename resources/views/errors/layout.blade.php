<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#7655D9">
        <title>@yield('code') — OurTask | Task Management</title>
        <meta name="title" content="OurTask | Task Management">
        <link rel="manifest" href="/manifest.json">
        <link rel="icon" type="image/webp" href="{{ asset('icons/Icon OurTask.webp') }}">
        <script>
            (function () {
                const mode = '{{ auth()->user()?->theme?->value ?? 'system' }}';
                const isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) document.documentElement.classList.add('dark');
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-surface-light dark:bg-surface-dark text-ink-light dark:text-ink-dark min-h-screen flex items-center justify-center p-6">
        <div class="w-full max-w-md rounded-2xl bg-white dark:bg-[#1E1C2E] border border-gray-200 dark:border-white/10 p-8 shadow-lg text-center space-y-5">
            <div class="inline-flex items-center justify-center px-4 py-1.5 rounded-full bg-primary/10 text-primary font-bold text-sm tracking-wide">
                @yield('code')
            </div>

            <h1 class="text-2xl font-bold">@yield('title')</h1>

            <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                @yield('message')
            </p>

            <div class="pt-2">
                <a href="{{ auth()->check() ? route('tasks.index', ['view' => 'today']) : url('/') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-primary hover:bg-primary-600 text-white text-sm font-medium transition">
                    {{ __('ourtask.errors.back_home') }}
                </a>
            </div>
        </div>
    </body>
</html>
