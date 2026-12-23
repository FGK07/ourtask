<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#7655D9">
        <title>{{ __('landing.meta.title') }}</title>
        <meta name="description" content="{{ __('landing.meta.description') }}">
        <meta name="title" content="{{ __('landing.meta.title') }}">

        <link rel="manifest" href="/manifest.json">
        <link rel="icon" type="image/webp" href="{{ asset('icons/Icon OurTask.webp') }}">
        <link rel="apple-touch-icon" href="{{ asset('icons/Icon OurTask.webp') }}">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

        {{-- Apply the saved theme before paint to avoid a flash of the wrong theme. --}}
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

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light-canvas text-light-on-surface antialiased dark:bg-dark-canvas dark:text-dark-on-surface">
        <div class="min-h-screen w-full overflow-x-hidden bg-gradient-to-b from-brand-lavender via-light-surface to-light-canvas dark:from-dark-canvas dark:via-dark-canvas dark:to-dark-canvas">

            {{-- A. Sticky Navbar --}}
            <header x-data="{ mobileMenu: false }" class="sticky top-0 z-40 w-full border-b border-light-border bg-light-surface/95 backdrop-blur dark:border-dark-border dark:bg-dark-surface/95">
                <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:h-20 sm:px-8 sm:gap-6">
                    <a href="#beranda" class="inline-flex items-center gap-2.5 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring">
                        <svg class="h-8 w-8 shrink-0" viewBox="0 0 38 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M12.8 25.6C11.7 26.7 9.9 26.7 8.8 25.6L2.4 19.2C1.3 18.1 1.3 16.3 2.4 15.2C3.5 14.1 5.3 14.1 6.4 15.2L10.8 19.6L25.2 5.2C26.3 4.1 28.1 4.1 29.2 5.2C30.3 6.3 30.3 8.1 29.2 9.2L12.8 25.6Z" fill="#7655D9"></path>
                            <path d="M17.2 26.2C16.2 27.2 14.6 27.2 13.6 26.2C12.6 25.2 12.6 23.6 13.6 22.6L26.2 10C27.2 9 28.8 9 29.8 10C30.8 11 30.8 12.6 29.8 13.6L17.2 26.2Z" fill="#25B987" fill-opacity="0.85"></path>
                        </svg>
                        <span class="font-headline text-headline-md">{{ __('ourtask.app_name') }}</span>
                    </a>

                    <nav aria-label="{{ __('landing.nav.home') }}" class="hidden items-center gap-8 lg:flex">
                        <a href="#beranda" class="relative py-2 text-label-lg text-brand-purple-dark dark:text-purple-300">
                            {{ __('landing.nav.home') }}
                            <span class="absolute bottom-0 left-0 right-0 h-0.5 rounded-full bg-brand-purple"></span>
                        </a>
                        <a href="#fitur" class="py-2 text-label-lg text-light-on-surface-muted transition-colors hover:text-light-on-surface dark:text-dark-on-surface-muted dark:hover:text-dark-on-surface">{{ __('landing.nav.features') }}</a>
                        <a href="#harga" class="py-2 text-label-lg text-light-on-surface-muted transition-colors hover:text-light-on-surface dark:text-dark-on-surface-muted dark:hover:text-dark-on-surface">{{ __('landing.nav.pricing') }}</a>
                        <a href="#faq" class="py-2 text-label-lg text-light-on-surface-muted transition-colors hover:text-light-on-surface dark:text-dark-on-surface-muted dark:hover:text-dark-on-surface">{{ __('landing.nav.faq') }}</a>
                    </nav>

                    <div class="hidden items-center gap-3 lg:flex">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn-primary-gradient inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-label-lg text-white">
                                {{ __('landing.nav.dashboard') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-xl border border-light-border bg-light-surface px-5 py-2.5 text-label-lg text-light-on-surface transition-colors hover:bg-brand-lavender dark:border-dark-border dark:bg-dark-surface dark:text-dark-on-surface dark:hover:bg-dark-surface-subtle">
                                {{ __('landing.nav.login') }}
                            </a>
                            <a href="{{ route('register') }}" class="btn-primary-gradient inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-label-lg text-white">
                                {{ __('landing.nav.register') }}
                            </a>
                        @endauth
                    </div>

                    <div class="flex items-center gap-2 lg:hidden">
                        @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center rounded-xl bg-brand-purple px-3.5 py-2 text-label-md text-white">
                                {{ __('landing.nav.dashboard') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-xl border border-light-border bg-light-surface px-3.5 py-2 text-label-md text-light-on-surface dark:border-dark-border dark:bg-dark-surface dark:text-dark-on-surface">
                                {{ __('landing.nav.login') }}
                            </a>
                        @endauth
                        <button type="button" @click="mobileMenu = ! mobileMenu" :aria-expanded="mobileMenu" :aria-label="mobileMenu ? '{{ __('landing.nav.close_menu') }}' : '{{ __('landing.nav.open_menu') }}'" class="flex h-10 w-10 items-center justify-center rounded-xl border border-light-border bg-light-canvas text-light-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring dark:border-dark-border dark:bg-dark-surface-subtle dark:text-dark-on-surface">
                            <svg x-show="! mobileMenu" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 6h16v2H4V6zm0 5h16v2H4v-2zm0 5h16v2H4v-2z"></path></svg>
                            <svg x-show="mobileMenu" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.3 5.71a1 1 0 0 0-1.41 0L12 10.59 7.11 5.7A1 1 0 0 0 5.7 7.11L10.59 12 5.7 16.89a1 1 0 1 0 1.41 1.41L12 13.41l4.89 4.89a1 1 0 0 0 1.41-1.41L13.41 12l4.89-4.89a1 1 0 0 0 0-1.4z"></path></svg>
                        </button>
                    </div>
                </div>

                <nav x-show="mobileMenu" x-cloak x-transition.opacity class="border-t border-light-border bg-light-surface px-4 pb-4 pt-2 dark:border-dark-border dark:bg-dark-surface lg:hidden" aria-label="{{ __('landing.nav.open_menu') }}">
                    <div class="flex flex-col gap-2">
                        <a href="#beranda" @click="mobileMenu = false" class="rounded-xl bg-light-lavender-card px-3 py-2 text-label-lg text-brand-purple-dark dark:bg-dark-lavender-card dark:text-purple-300">{{ __('landing.nav.home') }}</a>
                        <a href="#fitur" @click="mobileMenu = false" class="rounded-xl px-3 py-2 text-label-lg text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.nav.features') }}</a>
                        <a href="#harga" @click="mobileMenu = false" class="rounded-xl px-3 py-2 text-label-lg text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.nav.pricing') }}</a>
                        <a href="#faq" @click="mobileMenu = false" class="rounded-xl px-3 py-2 text-label-lg text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.nav.faq') }}</a>
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn-primary-gradient mt-1 rounded-xl px-4 py-2.5 text-center text-label-lg text-white">{{ __('landing.nav.dashboard') }}</a>
                        @else
                            <a href="{{ route('register') }}" class="btn-primary-gradient mt-1 rounded-xl px-4 py-2.5 text-center text-label-lg text-white">{{ __('landing.nav.register') }}</a>
                        @endauth
                    </div>
                </nav>
            </header>

            <main>
                {{-- B. Hero Section --}}
                <section id="beranda" class="relative mx-auto max-w-7xl px-4 pb-10 pt-8 sm:px-8 sm:pb-16 sm:pt-14">
                    <div aria-hidden="true" class="pointer-events-none absolute right-0 top-4 hidden h-[520px] w-[640px] rounded-full opacity-70 lg:block" style="background: radial-gradient(circle, #EAE3FF 0%, rgba(248, 247, 252, 0) 70%);"></div>

                    <div class="relative z-10 grid grid-cols-1 items-center gap-8 sm:gap-10 lg:grid-cols-12">
                        <div class="flex min-w-0 flex-col items-start gap-4 sm:gap-6 lg:col-span-5">
                            <div class="inline-flex items-center gap-1.5 rounded-full border border-light-border bg-light-lavender-card px-3 py-1.5 dark:border-dark-border dark:bg-dark-lavender-card sm:gap-2 sm:px-3.5">
                                <svg class="h-4 w-4 shrink-0 text-brand-purple-dark dark:text-purple-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M12 2l2.1 5.9L20 10l-5.9 2.1L12 18l-2.1-5.9L4 10l5.9-2.1L12 2zm7 13l1 2.8L22.8 19 20 20l-1 2.8L18 20l-2.8-1 2.8-1.2L19 15z"></path>
                                </svg>
                                <span class="text-label-sm text-brand-purple-dark dark:text-purple-300 sm:text-label-md">{{ __('landing.hero.badge') }}</span>
                            </div>

                            <h1 class="font-headline text-[28px] font-extrabold leading-tight tracking-tight text-balance text-light-on-surface dark:text-dark-on-surface sm:text-4xl xl:text-[44px]">
                                {{ __('landing.hero.title_lead') }}
                                <span class="mt-1 inline-block rounded-xl bg-brand-purple px-3 py-0.5 text-white shadow-sm sm:px-3.5">{{ __('landing.hero.title_highlight') }}</span>
                            </h1>

                            <p class="max-w-md text-body-md text-pretty text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ __('landing.hero.subtitle') }}
                            </p>

                            <div class="grid w-full grid-cols-2 items-center gap-3 pt-1 sm:flex sm:w-auto sm:gap-3.5">
                                <a href="{{ route('register') }}" class="btn-primary-gradient inline-flex items-center justify-center gap-1.5 rounded-xl px-4 py-3 text-white sm:gap-2 sm:px-6 sm:py-3.5">
                                    <span class="text-title-md">{{ __('landing.hero.cta_primary') }}</span>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.293 5.293a1 1 0 0 1 1.414 0l6 6a1 1 0 0 1 0 1.414l-6 6a1 1 0 0 1-1.414-1.414L17.586 13H4a1 1 0 1 1 0-2h13.586l-4.293-4.293a1 1 0 0 1 0-1.414z"></path></svg>
                                </a>
                                <a href="#fitur" class="inline-flex items-center justify-center rounded-xl border border-light-border bg-light-surface px-4 py-3 text-title-md text-light-on-surface transition-colors hover:bg-brand-lavender dark:border-dark-border dark:bg-dark-surface dark:text-dark-on-surface dark:hover:bg-dark-surface-subtle sm:px-6 sm:py-3.5">
                                    {{ __('landing.hero.cta_secondary') }}
                                </a>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-1 sm:gap-5">
                                @foreach (['check_1', 'check_2', 'check_3'] as $check)
                                    <div class="inline-flex items-center gap-1.5">
                                        <x-icon name="check_circle" class="h-4 w-4 text-accent-emerald" />
                                        <span class="text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.hero.'.$check) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Hero dashboard mockup --}}
                        <div class="relative min-w-0 lg:col-span-7">
                            <svg aria-hidden="true" class="absolute -right-3 -top-6 z-20 hidden h-12 w-12 text-brand-purple lg:block" viewBox="0 0 48 48" fill="none">
                                <path d="M12 18L16 6" stroke="#7655D9" stroke-width="3" stroke-linecap="round"></path>
                                <path d="M24 22L34 12" stroke="#7655D9" stroke-width="3" stroke-linecap="round"></path>
                                <path d="M29 32L42 29" stroke="#7655D9" stroke-width="3" stroke-linecap="round"></path>
                            </svg>

                            <div class="landing-hero-tilt overflow-hidden rounded-2xl border-2 border-light-border bg-light-surface landing-soft-shadow dark:border-dark-border dark:bg-dark-surface sm:rounded-3xl">
                                <div class="flex min-h-[300px] sm:min-h-[380px]">
                                    <aside class="landing-mockup-sidebar hidden w-1/4 shrink-0 flex-col gap-3 border-r border-light-border p-4 dark:border-dark-border sm:flex">
                                        <div class="flex items-center gap-2 border-b border-light-border pb-2 dark:border-dark-border">
                                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 38 32" fill="none" aria-hidden="true">
                                                <path d="M12.8 25.6C11.7 26.7 9.9 26.7 8.8 25.6L2.4 19.2C1.3 18.1 1.3 16.3 2.4 15.2C3.5 14.1 5.3 14.1 6.4 15.2L10.8 19.6L25.2 5.2C26.3 4.1 28.1 4.1 29.2 5.2C30.3 6.3 30.3 8.1 29.2 9.2L12.8 25.6Z" fill="#7655D9"></path>
                                                <path d="M17.2 26.2C16.2 27.2 14.6 27.2 13.6 26.2C12.6 25.2 12.6 23.6 13.6 22.6L26.2 10C27.2 9 28.8 9 29.8 10C30.8 11 30.8 12.6 29.8 13.6L17.2 26.2Z" fill="#25B987"></path>
                                            </svg>
                                            <span class="text-label-md">{{ __('ourtask.app_name') }}</span>
                                        </div>

                                        @php
                                            $mockupNav = [
                                                ['icon' => 'home', 'label' => 'landing.mockup.nav_dashboard', 'active' => true],
                                                ['icon' => 'inbox', 'label' => 'landing.mockup.nav_inbox', 'active' => false],
                                                ['icon' => 'check', 'label' => 'landing.mockup.nav_tasks', 'active' => false],
                                                ['icon' => 'layers', 'label' => 'landing.mockup.nav_projects', 'active' => false],
                                                ['icon' => 'schedule', 'label' => 'landing.mockup.nav_habits', 'active' => false],
                                                ['icon' => 'calendar_today', 'label' => 'landing.mockup.nav_calendar', 'active' => false],
                                                ['icon' => 'bar_chart', 'label' => 'landing.mockup.nav_reports', 'active' => false],
                                            ];
                                        @endphp

                                        <div class="flex flex-col gap-1">
                                            @foreach ($mockupNav as $item)
                                                <div @class([
                                                    'flex items-center gap-2 rounded-lg px-2.5 py-1.5',
                                                    'bg-light-lavender-card text-brand-purple-dark dark:bg-dark-lavender-card dark:text-purple-300' => $item['active'],
                                                    'text-light-on-surface-muted dark:text-dark-on-surface-muted' => ! $item['active'],
                                                ])>
                                                    <x-icon :name="$item['icon']" class="h-3.5 w-3.5" />
                                                    <span class="text-label-sm">{{ __($item['label']) }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </aside>

                                    <div class="min-w-0 flex-1 p-4 sm:p-5">
                                        <div class="flex items-center justify-between gap-3 border-b border-light-border pb-2.5 dark:border-dark-border">
                                            <div class="min-w-0">
                                                <p class="truncate font-headline text-headline-sm">{{ __('landing.mockup.welcome') }}</p>
                                                <p class="truncate text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.mockup.subtitle') }}</p>
                                            </div>
                                            <span class="shrink-0 rounded-lg bg-light-lavender-card px-2.5 py-1 text-label-sm text-brand-purple-dark dark:bg-dark-lavender-card dark:text-purple-300">{{ __('landing.mockup.date') }}</span>
                                        </div>

                                        <div class="mt-3 grid grid-cols-3 gap-1.5 sm:gap-2.5">
                                            <div class="min-w-0 rounded-xl border border-light-border bg-light-canvas p-2.5 dark:border-dark-border dark:bg-dark-surface-subtle">
                                                <div class="mb-1.5 flex h-6 w-6 items-center justify-center rounded-md bg-mint-tint text-green-600 dark:bg-dark-mint-card dark:text-green-300">
                                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                                </div>
                                                <p class="text-[10px] text-light-on-surface-muted dark:text-dark-on-surface-muted sm:text-label-sm">{{ __('landing.mockup.tasks') }}</p>
                                                <p class="truncate text-[10px] font-semibold tabular-nums sm:text-label-md"><span class="sm:hidden">12</span><span class="hidden sm:inline">{{ __('landing.mockup.tasks_done') }}</span></p>
                                            </div>
                                            <div class="min-w-0 rounded-xl border border-light-border bg-light-canvas p-2.5 dark:border-dark-border dark:bg-dark-surface-subtle">
                                                <div class="mb-1.5 flex h-6 w-6 items-center justify-center rounded-md bg-light-lavender-card text-brand-purple-dark dark:bg-dark-lavender-card dark:text-purple-300">
                                                    <x-icon name="layers" class="h-3.5 w-3.5" />
                                                </div>
                                                <p class="text-[10px] text-light-on-surface-muted dark:text-dark-on-surface-muted sm:text-label-sm">{{ __('landing.mockup.projects') }}</p>
                                                <p class="truncate text-[10px] font-semibold tabular-nums sm:text-label-md"><span class="sm:hidden">3</span><span class="hidden sm:inline">{{ __('landing.mockup.projects_active') }}</span></p>
                                            </div>
                                            <div class="min-w-0 rounded-xl border border-light-border bg-light-canvas p-2.5 dark:border-dark-border dark:bg-dark-surface-subtle">
                                                <div class="mb-1.5 flex h-6 w-6 items-center justify-center rounded-md bg-info-bg text-info-text">
                                                    <x-icon name="schedule" class="h-3.5 w-3.5" />
                                                </div>
                                                <p class="text-[10px] text-light-on-surface-muted dark:text-dark-on-surface-muted sm:text-label-sm">{{ __('landing.mockup.habits') }}</p>
                                                <p class="truncate text-[10px] font-semibold tabular-nums text-green-600 dark:text-green-300 sm:text-label-md"><span class="sm:hidden">85%</span><span class="hidden sm:inline">{{ __('landing.mockup.habits_consistent') }}</span></p>
                                            </div>
                                        </div>

                                        <div class="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-12">
                                            <div class="rounded-xl border border-light-border bg-light-canvas p-3.5 dark:border-dark-border dark:bg-dark-surface-subtle lg:col-span-7">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-label-md">{{ __('landing.mockup.progress_title') }}</span>
                                                    <span class="text-label-md tabular-nums text-brand-purple-dark dark:text-purple-300">78%</span>
                                                </div>
                                                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-light-track dark:bg-dark-track">
                                                    <div class="h-full w-[78%] rounded-full bg-brand-purple"></div>
                                                </div>
                                                <div class="mt-3 flex flex-col gap-2">
                                                    <div class="flex items-center gap-2">
                                                        <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded bg-accent-emerald text-white"><x-icon name="check" class="h-3 w-3" /></span>
                                                        <span class="truncate text-label-sm">{{ __('landing.mockup.progress_item_1') }}</span>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="h-4 w-4 shrink-0 rounded border border-light-border bg-light-surface dark:border-dark-border dark:bg-dark-surface"></span>
                                                        <span class="truncate text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.mockup.progress_item_2') }}</span>
                                                    </div>
                                                    <div class="hidden items-center gap-2 sm:flex">
                                                        <span class="h-4 w-4 shrink-0 rounded border border-light-border bg-light-surface dark:border-dark-border dark:bg-dark-surface"></span>
                                                        <span class="truncate text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.mockup.progress_item_3') }}</span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="flex flex-col gap-3 lg:col-span-5">
                                                <div class="hidden rounded-xl border border-light-border bg-light-canvas p-3.5 dark:border-dark-border dark:bg-dark-surface-subtle lg:block">
                                                    <div class="mb-2.5 flex items-center justify-between">
                                                        <span class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">&lt;</span>
                                                        <span class="text-label-md">{{ __('landing.mockup.date') }}</span>
                                                        <span class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">&gt;</span>
                                                    </div>
                                                    <div class="mb-1 grid grid-cols-7 gap-1 text-center text-[10px] font-medium text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                                        @foreach (__('landing.mockup.weekdays') as $weekday)
                                                            <span>{{ $weekday }}</span>
                                                        @endforeach
                                                    </div>
                                                    <div class="grid grid-cols-7 gap-1 text-center text-[10px] tabular-nums">
                                                        @foreach ([30, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27] as $day)
                                                            <span @class(['py-0.5', 'rounded bg-brand-purple font-bold text-white' => $day === 22, 'text-light-on-surface-muted dark:text-dark-on-surface-muted' => $day === 30])>{{ $day }}</span>
                                                        @endforeach
                                                    </div>
                                                </div>

                                                <div class="flex flex-1 flex-col justify-between gap-2 rounded-xl border border-light-border bg-light-lavender-card p-3.5 dark:border-dark-border dark:bg-dark-lavender-card">
                                                    <div class="flex items-center gap-1.5">
                                                        <x-icon name="spark" class="h-4 w-4 text-brand-purple-dark dark:text-purple-300" />
                                                        <span class="text-label-md">{{ __('landing.mockup.ai_title') }}</span>
                                                    </div>
                                                    <p class="text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.mockup.ai_description_long') }}</p>
                                                    <div class="flex justify-end">
                                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-brand-purple text-white">
                                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.293 5.293a1 1 0 0 1 1.414 0l6 6a1 1 0 0 1 0 1.414l-6 6a1 1 0 0 1-1.414-1.414L17.586 13H4a1 1 0 1 1 0-2h13.586l-4.293-4.293a1 1 0 0 1 0-1.414z"></path></svg>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- C. Feature Strip --}}
                <section id="fitur" class="mx-auto max-w-7xl px-4 py-4 sm:px-8 sm:py-6">
                    @php
                        $landingFeatures = [
                            ['icon' => 'check_box', 'title' => 'landing.features.tasks.title', 'description' => 'landing.features.tasks.description'],
                            ['icon' => 'layers', 'title' => 'landing.features.projects.title', 'description' => 'landing.features.projects.description'],
                            ['icon' => 'track_changes', 'title' => 'landing.features.habits.title', 'description' => 'landing.features.habits.description'],
                            ['icon' => 'calendar_today', 'title' => 'landing.features.calendar.title', 'description' => 'landing.features.calendar.description'],
                            ['icon' => 'bar_chart', 'title' => 'landing.features.reports.title', 'description' => 'landing.features.reports.description'],
                            ['icon' => 'spark', 'title' => 'landing.features.ai.title', 'description' => 'landing.features.ai.description'],
                        ];
                    @endphp

                    <div class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-light-border bg-light-border landing-card-shadow dark:border-dark-border dark:bg-dark-border lg:grid-cols-6">
                        @foreach ($landingFeatures as $feature)
                            <div class="flex flex-col items-center gap-1.5 bg-light-surface p-4 text-center dark:bg-dark-surface sm:gap-2 sm:p-6">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-lavender text-brand-purple-dark dark:bg-dark-lavender-card dark:text-purple-300 sm:h-10 sm:w-10">
                                    <x-icon :name="$feature['icon']" class="h-5 w-5" />
                                </div>
                                <h3 class="font-headline text-headline-sm">{{ __($feature['title']) }}</h3>
                                <p class="text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __($feature['description']) }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- D. Value Proposition --}}
                <section class="mx-auto max-w-7xl px-4 py-12 sm:px-8 sm:py-20">
                    <div class="grid grid-cols-1 items-center gap-8 sm:gap-12 lg:grid-cols-2">
                        <div class="relative flex flex-col gap-4 lg:min-h-[380px] lg:items-center lg:justify-center">
                            <div aria-hidden="true" class="absolute hidden h-[340px] w-[340px] rounded-full bg-light-lavender-card/75 dark:bg-dark-lavender-card/40 lg:block"></div>

                            <div class="relative z-10 flex w-full flex-col gap-4 lg:h-[340px] lg:max-w-[500px]">
                                <div class="rounded-2xl border border-light-border bg-light-surface p-4 landing-card-shadow dark:border-dark-border dark:bg-dark-surface sm:p-5 lg:absolute lg:left-0 lg:top-2 lg:w-[250px] lg:-rotate-2">
                                    <div class="mb-3.5 flex items-center gap-2">
                                        <x-icon name="spark" class="h-4 w-4 text-brand-purple-dark dark:text-purple-300" />
                                        <span class="font-headline text-headline-sm">{{ __('landing.value.card_tasks_title') }}</span>
                                    </div>
                                    <div class="flex flex-col gap-3">
                                        @foreach (['card_task_1', 'card_task_2'] as $task)
                                            <div class="flex items-center gap-2.5">
                                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-accent-emerald text-white"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                                                <span class="text-body-sm">{{ __('landing.value.'.$task) }}</span>
                                            </div>
                                        @endforeach
                                        <div class="flex items-center gap-2.5">
                                            <span class="h-5 w-5 shrink-0 rounded-md border border-light-border bg-light-surface dark:border-dark-border dark:bg-dark-surface"></span>
                                            <span class="text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.value.card_task_3') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-2xl border border-light-border bg-light-surface p-4 landing-card-shadow dark:border-dark-border dark:bg-dark-surface sm:p-5 lg:absolute lg:right-0 lg:top-6 lg:w-[230px] lg:rotate-2">
                                    <p class="font-headline text-headline-sm">{{ __('landing.value.card_productivity_title') }}</p>
                                    <p class="mt-1 font-headline text-headline-md tabular-nums text-green-600 dark:text-green-300">{{ __('landing.value.card_productivity_value') }}</p>
                                    <p class="text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                        <span class="lg:hidden">{{ __('landing.value.card_productivity_short_description') }}</span>
                                        <span class="hidden lg:inline">{{ __('landing.value.card_productivity_description') }}</span>
                                    </p>
                                    <div class="mt-4 flex h-14 items-end gap-2">
                                        <div class="h-5 flex-1 rounded-t-md bg-light-lavender-card dark:bg-dark-lavender-card"></div>
                                        <div class="h-8 flex-1 rounded-t-md bg-light-lavender-card dark:bg-dark-lavender-card"></div>
                                        <div class="h-6 flex-1 rounded-t-md bg-light-lavender-card dark:bg-dark-lavender-card"></div>
                                        <div class="h-10 flex-1 rounded-t-md bg-brand-purple/75"></div>
                                        <div class="h-12 flex-1 rounded-t-md bg-brand-purple"></div>
                                        <div class="h-14 flex-1 rounded-t-md bg-brand-purple"></div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3.5 rounded-2xl border border-light-border bg-light-surface p-4 landing-soft-shadow dark:border-dark-border dark:bg-dark-surface lg:absolute lg:bottom-2 lg:left-28 lg:w-[220px]">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-warning-bg text-flame-orange sm:h-12 sm:w-12">
                                        <x-icon name="local_fire_department" class="h-6 w-6" />
                                    </div>
                                    <div>
                                        <p class="text-label-md">{{ __('landing.value.card_streak_title') }}</p>
                                        <p class="font-headline text-headline-md tabular-nums text-green-600 dark:text-green-300">{{ __('landing.value.card_streak_value') }}</p>
                                        <p class="text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.value.card_streak_description') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex min-w-0 flex-col items-start gap-4 sm:gap-5">
                            <span class="rounded-full bg-light-lavender-card px-3.5 py-1.5 text-label-md text-brand-purple-dark dark:bg-dark-lavender-card dark:text-purple-300">{{ __('landing.value.badge') }}</span>
                            <h2 class="font-headline text-headline-lg text-balance">{{ __('landing.value.title') }}</h2>
                            <p class="max-w-prose text-body-md text-pretty text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.value.subtitle') }}</p>

                            <ul class="flex flex-col gap-3.5 pt-1">
                                @foreach (['benefit_1', 'benefit_2', 'benefit_3', 'benefit_4'] as $benefit)
                                    <li class="flex items-center gap-3">
                                        <x-icon name="check_circle" class="h-5 w-5 text-accent-emerald" />
                                        <span class="text-body-md">{{ __('landing.value.'.$benefit) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </section>

                {{-- E. Pricing Preview --}}
                <section id="harga" class="mx-auto max-w-7xl px-4 py-4 sm:px-8 sm:py-6">
                    <div class="grid grid-cols-1 items-center gap-5 rounded-3xl border border-light-border bg-light-surface-subtle p-5 dark:border-dark-border dark:bg-dark-surface-subtle sm:p-10 lg:grid-cols-12 lg:gap-8">
                        <div class="flex flex-col gap-3 lg:col-span-4">
                            <h2 class="font-headline text-headline-lg text-balance">{{ __('landing.pricing.title') }}</h2>
                            <p class="text-body-md text-pretty text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.pricing.subtitle') }}</p>
                        </div>

                        <div class="flex h-full flex-col justify-between gap-5 rounded-2xl border border-light-border bg-light-surface p-5 dark:border-dark-border dark:bg-dark-surface sm:p-7 lg:col-span-4">
                            <div>
                                <p class="font-headline text-headline-sm">{{ __('landing.pricing.free_title') }}</p>
                                <div class="mt-3 flex items-baseline gap-1.5">
                                    <span class="font-headline text-headline-lg tabular-nums">{{ __('landing.pricing.free_price') }}</span>
                                    <span class="text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.pricing.free_period') }}</span>
                                </div>
                            </div>
                            <ul class="flex flex-col gap-2.5">
                                @foreach (['free_feature_1', 'free_feature_2'] as $feature)
                                    <li class="flex items-center gap-2.5">
                                        <x-icon name="check_circle" class="h-4 w-4 text-accent-emerald" />
                                        <span class="text-body-sm">{{ __('landing.pricing.'.$feature) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="flex h-full flex-col justify-between gap-5 rounded-2xl border-2 border-brand-purple bg-light-surface p-5 landing-card-shadow dark:bg-dark-surface sm:p-7 lg:col-span-4">
                            <div>
                                <div class="inline-flex items-center gap-2">
                                    <x-icon name="workspace_premium" class="h-5 w-5 text-brand-purple-dark dark:text-purple-300" />
                                    <span class="font-headline text-headline-sm">{{ __('landing.pricing.pro_title') }}</span>
                                </div>
                                <p class="mt-2 text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.pricing.pro_from') }}</p>
                                <div class="mt-0.5 flex items-baseline gap-1.5">
                                    <span class="font-headline text-headline-lg tabular-nums">{{ __('landing.pricing.pro_price') }}</span>
                                    <span class="text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.pricing.pro_period') }}</span>
                                </div>
                            </div>
                            <ul class="flex flex-col gap-2.5">
                                @foreach (['pro_feature_1', 'pro_feature_2'] as $feature)
                                    <li class="flex items-center gap-2.5">
                                        <x-icon name="check_circle" class="h-4 w-4 text-accent-emerald" />
                                        <span class="text-body-sm">{{ __('landing.pricing.'.$feature) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </section>

                {{-- F. FAQ Accordion --}}
                <section id="faq" class="mx-auto max-w-3xl px-4 py-12 sm:px-8 sm:py-20">
                    <div class="mb-7 flex flex-col items-center gap-2.5 text-center sm:mb-10 sm:gap-3">
                        <span class="rounded-full bg-light-lavender-card px-3.5 py-1.5 text-label-md text-brand-purple-dark dark:bg-dark-lavender-card dark:text-purple-300">{{ __('landing.faq.badge') }}</span>
                        <h2 class="font-headline text-headline-lg-mobile sm:text-headline-lg">{{ __('landing.faq.title') }}</h2>
                        <p class="max-w-lg text-body-sm text-pretty text-light-on-surface-muted dark:text-dark-on-surface-muted sm:text-body-md">{{ __('landing.faq.subtitle') }}</p>
                    </div>

                    @php
                        $landingFaqs = [
                            ['question' => 'landing.faq.q1', 'answer' => 'landing.faq.a1'],
                            ['question' => 'landing.faq.q2', 'answer' => 'landing.faq.a2'],
                            ['question' => 'landing.faq.q3', 'answer' => 'landing.faq.a3'],
                            ['question' => 'landing.faq.q4', 'answer' => 'landing.faq.a4'],
                            ['question' => 'landing.faq.q5', 'answer' => 'landing.faq.a5'],
                        ];
                    @endphp

                    <div x-data="{ active: 0 }" class="flex flex-col gap-3">
                        @foreach ($landingFaqs as $index => $faq)
                            <div class="overflow-hidden rounded-2xl border border-light-border bg-light-surface dark:border-dark-border dark:bg-dark-surface">
                                <button type="button" @click="active = active === {{ $index }} ? null : {{ $index }}" :aria-expanded="active === {{ $index }}" aria-controls="faq-panel-{{ $index }}" class="flex w-full items-center justify-between gap-3 px-4 py-4 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring sm:gap-4 sm:px-6 sm:py-5">
                                    <span class="font-headline text-headline-sm">{{ __($faq['question']) }}</span>
                                    <svg :class="active === {{ $index }} ? 'rotate-180 text-brand-purple-dark dark:text-purple-300' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted'" class="h-5 w-5 shrink-0 transition-transform duration-200" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 0 1 1.414 0L10 10.586l3.293-3.293a1 1 0 1 1 1.414 1.414l-4 4a1 1 0 0 1-1.414 0l-4-4a1 1 0 0 1 0-1.414z" clip-rule="evenodd"></path>
                                    </svg>
                                </button>
                                <div id="faq-panel-{{ $index }}" :aria-hidden="active !== {{ $index }}" class="grid transition-all duration-300 ease-out" :class="active === {{ $index }} ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'">
                                    <div class="overflow-hidden">
                                        <p class="px-4 pb-4 text-body-sm text-pretty text-light-on-surface-muted dark:text-dark-on-surface-muted sm:px-6 sm:pb-5 sm:text-body-md">{{ __($faq['answer']) }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- G. Bottom CTA Banner --}}
                <section id="cta-bawah" class="mx-auto max-w-7xl px-4 pb-12 sm:px-8 sm:pb-20">
                    <div class="landing-banner-gradient relative flex flex-col items-center gap-4 overflow-hidden rounded-3xl px-6 py-10 text-center landing-soft-shadow sm:gap-5 sm:px-10 sm:py-14">
                        <div aria-hidden="true" class="pointer-events-none absolute -bottom-10 -left-10 h-36 w-36 rounded-full bg-white/10 sm:-bottom-16 sm:-left-16 sm:h-64 sm:w-64"></div>
                        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-white/10 sm:-right-12 sm:-top-12 sm:h-56 sm:w-56"></div>

                        <h2 class="relative z-10 font-headline text-headline-lg-mobile text-white sm:text-headline-lg">{{ __('landing.cta.title') }}</h2>
                        <p class="relative z-10 max-w-xl text-body-sm text-pretty text-white/90 sm:text-body-md">{{ __('landing.cta.subtitle') }}</p>
                        <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="relative z-10 mt-1 inline-flex items-center gap-2 rounded-full bg-light-surface px-6 py-3 text-brand-purple-dark shadow-md transition-colors hover:bg-brand-lavender sm:px-7 sm:py-3.5">
                            <span class="text-title-md">{{ auth()->check() ? __('landing.nav.dashboard') : __('landing.cta.button') }}</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.293 5.293a1 1 0 0 1 1.414 0l6 6a1 1 0 0 1 0 1.414l-6 6a1 1 0 0 1-1.414-1.414L17.586 13H4a1 1 0 1 1 0-2h13.586l-4.293-4.293a1 1 0 0 1 0-1.414z"></path></svg>
                        </a>
                    </div>
                </section>
            </main>

            {{-- H. Footer --}}
            <footer class="border-t border-light-border bg-light-surface dark:border-dark-border dark:bg-dark-surface">
                <div class="mx-auto max-w-7xl px-4 py-10 sm:px-8 sm:py-14">
                    <div class="grid grid-cols-2 gap-8 sm:gap-10 lg:grid-cols-12">
                        <div class="col-span-2 flex flex-col gap-4 lg:col-span-5">
                            <div class="inline-flex items-center gap-2.5">
                                <svg class="h-7 w-7 shrink-0" viewBox="0 0 38 32" fill="none" aria-hidden="true">
                                    <path d="M12.8 25.6C11.7 26.7 9.9 26.7 8.8 25.6L2.4 19.2C1.3 18.1 1.3 16.3 2.4 15.2C3.5 14.1 5.3 14.1 6.4 15.2L10.8 19.6L25.2 5.2C26.3 4.1 28.1 4.1 29.2 5.2C30.3 6.3 30.3 8.1 29.2 9.2L12.8 25.6Z" fill="#7655D9"></path>
                                    <path d="M17.2 26.2C16.2 27.2 14.6 27.2 13.6 26.2C12.6 25.2 12.6 23.6 13.6 22.6L26.2 10C27.2 9 28.8 9 29.8 10C30.8 11 30.8 12.6 29.8 13.6L17.2 26.2Z" fill="#25B987"></path>
                                </svg>
                                <span class="font-headline text-headline-md">{{ __('ourtask.app_name') }}</span>
                            </div>
                            <p class="max-w-xs text-body-sm text-pretty text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.footer.description') }}</p>
                            <div class="flex items-center gap-3 pt-1">
                                <a href="#instagram" aria-label="Instagram OurTask" class="flex h-9 w-9 items-center justify-center rounded-lg border border-light-border bg-light-canvas text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:border-dark-border dark:bg-dark-surface-subtle dark:text-dark-on-surface-muted dark:hover:text-purple-300">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm5 5a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 2a3 3 0 1 1 0 6 3 3 0 0 1 0-6zm5.5-2.5a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"></path></svg>
                                </a>
                                <a href="#twitter" aria-label="X OurTask" class="flex h-9 w-9 items-center justify-center rounded-lg border border-light-border bg-light-canvas text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:border-dark-border dark:bg-dark-surface-subtle dark:text-dark-on-surface-muted dark:hover:text-purple-300">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2H21.5l-7.11 8.126L22.75 22h-6.54l-5.123-6.697L5.225 22H1.967l7.605-8.693L1.5 2h6.706l4.63 6.122L18.244 2zm-1.142 18h1.804L7.23 3.896H5.294L17.102 20z"></path></svg>
                                </a>
                                <a href="#linkedin" aria-label="LinkedIn OurTask" class="flex h-9 w-9 items-center justify-center rounded-lg border border-light-border bg-light-canvas text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:border-dark-border dark:bg-dark-surface-subtle dark:text-dark-on-surface-muted dark:hover:text-purple-300">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14zm-9.5 14v-6.5H7V17h2.5zM8.25 9.4a1.45 1.45 0 1 0 0-2.9 1.45 1.45 0 0 0 0 2.9zM17 17v-3.6c0-1.93-1.03-2.83-2.4-2.83-1.11 0-1.61.61-1.89 1.04V10.5H10.3c.03.65 0 6.5 0 6.5h2.41v-3.63c0-.19.01-.39.07-.53.16-.39.52-.79 1.12-.79.79 0 1.1.6 1.1 1.48V17H17z"></path></svg>
                                </a>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 lg:col-span-2">
                            <p class="text-label-lg">{{ __('landing.footer.product') }}</p>
                            <a href="#fitur" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.features') }}</a>
                            <a href="#harga" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.pricing') }}</a>
                            <a href="#fitur" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.ai_assistant') }}</a>
                            <a href="#fitur" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.changelog') }}</a>
                        </div>

                        <div class="flex flex-col gap-3 lg:col-span-3">
                            <p class="text-label-lg">{{ __('landing.footer.help') }}</p>
                            <a href="#faq" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.faq') }}</a>
                            <a href="#faq" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.guide') }}</a>
                            <a href="#cta-bawah" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.contact') }}</a>
                        </div>

                        <div class="flex flex-col gap-3 lg:col-span-2">
                            <p class="text-label-lg">{{ __('landing.footer.legal') }}</p>
                            <a href="#privasi" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.privacy') }}</a>
                            <a href="#syarat" class="text-body-sm text-light-on-surface-muted transition-colors hover:text-brand-purple-dark dark:text-dark-on-surface-muted dark:hover:text-purple-300">{{ __('landing.footer.terms') }}</a>
                        </div>
                    </div>

                    <div class="mt-10 border-t border-light-border pt-6 text-center dark:border-dark-border sm:mt-12">
                        <p class="text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('landing.footer.copyright') }}</p>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
