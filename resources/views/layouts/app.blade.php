<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="{
          sidebarOpen: false,
          newProjectModal: false,
          upgradeModal: false,
          theme: window.ourtaskTheme || 'system'
      }"
      x-init="
          const applyTheme = (mode) => {
              const isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
              document.documentElement.classList.toggle('dark', isDark);
              document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
              document.documentElement.setAttribute('data-theme-mode', mode);
              try { localStorage.setItem('ourtask-theme', mode); } catch (error) {}
          };
          applyTheme(theme);
          window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
              if (theme === 'system') applyTheme('system');
          });
      "
      x-on:pageshow.window="sidebarOpen = false"
      x-on:livewire:navigated.window="sidebarOpen = false"
      x-on:resize.window="if (window.matchMedia('(min-width: 768px)').matches) sidebarOpen = false"
      @keydown.window.ctrl.k.prevent="$refs.globalSearch?.focus()"
      @keydown.window.meta.k.prevent="$refs.globalSearch?.focus()">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#7655D9">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">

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
                const serverMode = @json(Auth::user()?->theme?->value ?? 'system');
                let stored = null;

                try {
                    stored = localStorage.getItem(storageKey);
                } catch (error) {
                    stored = null;
                }

                const mode = ['light', 'dark', 'system'].includes(stored) ? stored : serverMode;
                const isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

                root.classList.toggle('dark', isDark);
                root.setAttribute('data-theme', isDark ? 'dark' : 'light');
                root.setAttribute('data-theme-mode', mode);
                window.ourtaskTheme = mode;

                try {
                    localStorage.setItem(storageKey, mode);
                } catch (error) {
                    // Storage may be unavailable; the server-rendered preference still applies.
                }
            })();
        </script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-body antialiased bg-light-canvas dark:bg-dark-canvas text-light-on-surface dark:text-dark-on-surface">
        <x-toast-notification />
        @php
            $sidebarProjects = $activeProjects ?? (Auth::check()
                ? Auth::user()->projects()->where('status', \App\Enums\ProjectStatus::Active)->orderBy('name')->get()
                : collect());
            $isFreeUser = Auth::check() && (Auth::user()->plan?->value ?? 'free') === 'free';
            $navbarDueTodayCount = Auth::check()
                ? Auth::user()->tasks()
                    ->whereDate('due_date', \Carbon\CarbonImmutable::now(Auth::user()->timezone ?: config('app.timezone', 'Asia/Jakarta'))->toDateString())
                    ->where('status', '!=', \App\Enums\TaskStatus::Completed)
                    ->where(fn ($q) => $q->whereNull('project_id')->orWhereHas('project', fn ($pq) => $pq->where('status', '!=', \App\Enums\ProjectStatus::Archived)))
                    ->count()
                : 0;
        @endphp

        <div class="min-h-screen flex items-start bg-light-canvas dark:bg-dark-canvas">
            <!-- Mobile Sidebar Backdrop -->
            <div x-show="sidebarOpen"
                 x-cloak
                 x-transition.opacity
                 @click="sidebarOpen = false"
                 class="fixed inset-0 z-40 bg-black/40 md:hidden"></div>

            <!-- Left Sidebar -->
            @include('layouts.navigation')

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col min-w-0 pb-20 md:pb-0">
                <!-- Desktop Top Header Bar -->
                <header class="hidden md:flex bg-light-surface dark:bg-dark-surface border-b border-light-border dark:border-dark-border px-page-padding py-gutter-lg items-center justify-between gap-3 lg:gap-4">
                    <!-- Search Input (Full Width) -->
                    <form method="GET" action="{{ route('tasks.index') }}" class="relative flex-1 min-w-0">
                        <input type="hidden" name="view" value="all">
                        <span class="text-light-on-surface-muted dark:text-dark-on-surface-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                            <x-icon name="search" class="w-4 h-4" />
                        </span>
                        <input x-ref="globalSearch"
                               type="search"
                               name="q"
                               value="{{ request('q') }}"
                               aria-label="{{ __('ourtask.nav.search_placeholder') }}"
                               placeholder="{{ __('ourtask.nav.search_placeholder') }}"
                               class="w-full pl-10 pr-16 py-gutter-sm rounded-lg bg-light-surface-subtle dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-on-surface-muted dark:placeholder:text-dark-on-surface-muted focus:outline-none focus:ring-2 focus:ring-brand-purple">
                        <kbd class="hidden sm:inline-flex absolute right-3 top-1/2 -translate-y-1/2 px-gutter-sm py-gutter-xs rounded-sm bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border font-label text-label-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                            Ctrl K
                        </kbd>
                    </form>

                    <!-- Right Controls -->
                    <div class="flex items-center gap-gutter-md shrink-0">
                        @auth
                            <!-- Stitch Notification Bell -->
                            <div x-data="{ notifOpen: false, unread: {{ $navbarDueTodayCount > 0 ? 'true' : 'false' }} }" class="relative shrink-0">
                                <button data-component-id="button-icon"
                                        data-component-type="button"
                                        data-component-variant="icon"
                                        type="button"
                                        @click="notifOpen = !notifOpen; unread = false"
                                        @click.outside="notifOpen = false"
                                        aria-label="{{ __('ourtask.nav.notifications_title') }}"
                                        class="relative inline-flex items-center justify-center w-10 h-10 rounded-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface dark:hover:text-dark-on-surface hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors duration-state-change ease-state-change">
                                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">notifications</span>
                                    <span x-cloak x-show="unread" data-component-id="badge-dot" data-component-type="badge" data-component-variant="dot" role="status" aria-label="Unread notifications" class="absolute top-2 right-2.5 w-2 h-2 rounded-full bg-brand-purple"></span>
                                </button>

                                <div x-cloak
                                     x-show="notifOpen"
                                     x-transition
                                     class="absolute right-0 mt-2 origin-top-right z-50 w-72 sm:w-80 max-w-[calc(100vw-2rem)] rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-xl p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.nav.notifications_title') }}</span>
                                        <a href="{{ route('tasks.index', ['view' => 'today']) }}" class="text-xs font-semibold text-brand-purple hover:underline">{{ __('ourtask.nav.notifications_view_all') }}</a>
                                    </div>
                                    @if($navbarDueTodayCount > 0)
                                        <a href="{{ route('tasks.index', ['view' => 'today']) }}" class="block p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle hover:bg-light-lavender-card/50 dark:hover:bg-dark-lavender-card/40 transition">
                                            <p class="text-xs font-semibold text-light-on-surface dark:text-dark-on-surface">{{ trans_choice('ourtask.nav.notifications_due_count', $navbarDueTodayCount, ['count' => $navbarDueTodayCount]) }}</p>
                                            <p class="text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">{{ __('ourtask.nav.notifications_due_today') }}</p>
                                        </a>
                                    @else
                                        <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted py-3 text-center">{{ __('ourtask.nav.notifications_empty') }}</p>
                                    @endif
                                </div>
                            </div>

                            <a href="{{ route('profile.edit') }}"
                               class="inline-flex items-center gap-gutter-sm pl-gutter-xs pr-gutter-md py-gutter-xs rounded-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors duration-state-change ease-state-change">
                                <span class="w-8 h-8 rounded-full bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center font-label text-label-md uppercase">
                                    {{ mb_substr(Auth::user()->name, 0, 1) }}
                                </span>
                                <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ Auth::user()->name }}</span>
                            </a>
                        @endauth

                        <button type="button"
                                @click="window.Livewire ? window.Livewire.dispatch('open-quick-create-task') : $dispatch('open-quick-create-task')"
                                class="shrink-0 inline-flex items-center justify-center gap-gutter-xs h-10 px-gutter-lg rounded-lg btn-primary-gradient focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring focus-visible:ring-offset-2 transition-all duration-state-change ease-state-change">
                            <x-icon name="add" class="w-4 h-4" />
                            <span class="font-label text-label-lg">{{ __('ourtask.nav.new_task') }}</span>
                        </button>
                    </div>
                </header>

                <!-- Mobile Top Bar -->
                <header class="h-16 md:hidden flex items-center justify-between px-4 bg-light-surface dark:bg-dark-surface border-b border-light-border dark:border-dark-border">
                    <button type="button" @click="sidebarOpen = true" aria-label="Open menu" class="text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        <x-icon name="menu" class="w-6 h-6" />
                    </button>
                    <a href="{{ route('dashboard') }}" class="flex items-center justify-center">
                        <img src="{{ asset('icons/OurTask Logo Horizontal.webp') }}"
                             alt="{{ __('ourtask.app_name') }}"
                             class="h-9 sm:h-10 w-auto max-w-[180px] object-contain rounded">
                    </a>
                    <div class="flex items-center gap-2 shrink-0">
                        @auth
                            <div x-data="{ notifOpen: false, unread: {{ $navbarDueTodayCount > 0 ? 'true' : 'false' }} }" class="relative">
                                <button type="button"
                                        @click="notifOpen = !notifOpen; unread = false"
                                        @click.outside="notifOpen = false"
                                        aria-label="{{ __('ourtask.nav.notifications_title') }}"
                                        class="relative inline-flex items-center justify-center w-9 h-9 rounded-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                    <span class="material-symbols-outlined text-title-md" aria-hidden="true">notifications</span>
                                    <span x-cloak x-show="unread" class="absolute top-1.5 right-2 w-2 h-2 rounded-full bg-brand-purple"></span>
                                </button>
                                <div x-cloak
                                     x-show="notifOpen"
                                     x-transition
                                     class="absolute right-0 mt-2 origin-top-right z-50 w-72 sm:w-80 max-w-[calc(100vw-2rem)] rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border shadow-xl p-4 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-headline text-sm font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.nav.notifications_title') }}</span>
                                        <a href="{{ route('tasks.index', ['view' => 'today']) }}" class="text-xs font-semibold text-brand-purple hover:underline">{{ __('ourtask.nav.notifications_view_all') }}</a>
                                    </div>
                                    @if($navbarDueTodayCount > 0)
                                        <a href="{{ route('tasks.index', ['view' => 'today']) }}" class="block p-3 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                                            <p class="text-xs font-semibold text-light-on-surface dark:text-dark-on-surface">{{ trans_choice('ourtask.nav.notifications_due_count', $navbarDueTodayCount, ['count' => $navbarDueTodayCount]) }}</p>
                                            <p class="text-[11px] text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">{{ __('ourtask.nav.notifications_due_today') }}</p>
                                        </a>
                                    @else
                                        <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted py-3 text-center">{{ __('ourtask.nav.notifications_empty') }}</p>
                                    @endif
                                </div>
                            </div>
                        @endauth
                        <a href="{{ route('ai.index') }}" aria-label="{{ __('ourtask.nav.ai_assistant') }}" class="text-brand-purple dark:text-dark-primary">
                            <x-icon name="auto_awesome" class="w-5 h-5" />
                        </a>
                    </div>
                </header>

                <!-- Page Heading -->
                @isset($header)
                    <header class="bg-light-surface/80 dark:bg-dark-surface/80 backdrop-blur border-b border-light-border dark:border-dark-border">
                        <div class="max-w-[1200px] mx-auto py-gutter-xl px-4 sm:px-6 lg:px-page-padding">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <!-- Page Content -->
                <main class="flex-1 max-w-[1200px] w-full mx-auto py-gutter-2xl px-4 sm:px-6 lg:px-page-padding">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- Mobile Fixed Bottom Navigation Bar with Center '+' FAB -->
        @auth
            <nav aria-label="Mobile navigation" class="md:hidden fixed bottom-0 inset-x-0 bg-light-surface dark:bg-dark-surface border-t border-light-border dark:border-dark-border px-gutter-lg py-gutter-sm z-30">
                <div class="grid grid-cols-5 items-center max-w-md mx-auto">
                    <a href="{{ route('dashboard') }}"
                       @if(request()->routeIs('dashboard')) aria-current="page" @endif
                       class="flex flex-col items-center gap-gutter-xs {{ request()->routeIs('dashboard') ? 'text-brand-purple dark:text-dark-primary' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        <x-icon name="home" class="w-5 h-5" />
                        <span class="font-label text-label-sm">{{ __('ourtask.nav.home') }}</span>
                    </a>

                    <a href="{{ route('tasks.index', ['view' => 'today']) }}"
                       @if(request()->routeIs('tasks.*')) aria-current="page" @endif
                       class="flex flex-col items-center gap-gutter-xs {{ request()->routeIs('tasks.*') ? 'text-brand-purple dark:text-dark-primary' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        <x-icon name="check_box" class="w-5 h-5" />
                        <span class="font-label text-label-sm">{{ __('ourtask.nav.tasks') }}</span>
                    </a>

                    <div class="flex justify-center">
                        <button type="button"
                                @click="window.Livewire ? window.Livewire.dispatch('open-quick-create-task') : $dispatch('open-quick-create-task')"
                                aria-label="{{ __('ourtask.nav.new_task') }}"
                                class="w-12 h-12 -mt-6 rounded-full btn-primary-gradient flex items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring transition-all duration-state-change ease-state-change">
                            <x-icon name="add" class="w-6 h-6" />
                        </button>
                    </div>

                    <a href="{{ route('habits.index') }}"
                       @if(request()->routeIs('habits.*')) aria-current="page" @endif
                       class="flex flex-col items-center gap-gutter-xs {{ request()->routeIs('habits.*') ? 'text-brand-purple dark:text-dark-primary' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                        <x-icon name="schedule" class="w-5 h-5" />
                        <span class="font-label text-label-sm">{{ __('ourtask.nav.habits') }}</span>
                    </a>

                    <button type="button"
                            @click="sidebarOpen = true"
                            class="flex flex-col items-center gap-gutter-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                        <x-icon name="apps" class="w-5 h-5" />
                        <span class="font-label text-label-sm">{{ __('ourtask.nav.more') }}</span>
                    </button>
                </div>
            </nav>
        @endauth

        <!-- New Project Modal -->
        <div x-show="newProjectModal"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
             style="display: none;">
            <div @click.away="newProjectModal = false"
                 class="w-full max-w-md rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-6 shadow-xl">
                <h3 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface mb-4">{{ __('ourtask.projects.create_title') }}</h3>
                <form method="POST" action="{{ route('projects.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.projects.name') }}</label>
                        <input type="text" name="name" required maxlength="150"
                               placeholder="{{ __('ourtask.projects.name_placeholder') }}"
                               class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple text-body-md">
                    </div>
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.projects.description') }}</label>
                        <textarea name="description" rows="2"
                                  class="w-full rounded-lg border-light-border dark:border-dark-border bg-light-surface-subtle dark:bg-dark-surface-subtle text-light-on-surface dark:text-dark-on-surface focus:border-brand-purple focus:ring-brand-purple text-body-md"></textarea>
                    </div>
                    <div>
                        <label class="block font-label text-label-md text-light-on-surface dark:text-dark-on-surface mb-1">{{ __('ourtask.projects.color') }}</label>
                        <input type="color" name="color" value="#7655D9"
                               class="h-10 w-16 rounded border border-light-border dark:border-dark-border cursor-pointer bg-transparent">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="newProjectModal = false"
                                class="px-4 py-2 rounded-lg font-label text-label-md text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                            {{ __('ourtask.tasks.cancel') }}
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg font-label text-label-md bg-light-primary hover:bg-brand-purple-hover text-light-on-primary fab-shadow">
                            {{ __('ourtask.projects.create') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- New Task Modal (Livewire) -->
        @auth
            <livewire:tasks.quick-create-task-modal />
        @endauth

        <!-- Upgrade to Pro Info Modal -->
        @if($isFreeUser)
            <div x-show="upgradeModal"
                 x-transition.opacity
                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                 style="display: none;">
                <div @click.away="upgradeModal = false"
                     class="w-full max-w-md rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-9 h-9 rounded-lg bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary flex items-center justify-center">
                                <x-icon name="workspace_premium" class="w-5 h-5" />
                            </span>
                            <div>
                                <h3 class="font-headline text-headline-sm text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.upgrade.modal_title') }}</h3>
                                <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.upgrade.modal_subtitle') }}</p>
                            </div>
                        </div>
                        <button type="button" @click="upgradeModal = false" class="text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface">
                            <x-icon name="close" class="w-5 h-5" />
                        </button>
                    </div>

                    <ul class="space-y-2.5 text-body-md text-light-on-surface dark:text-dark-on-surface">
                        <li class="flex items-start gap-2.5">
                            <x-icon name="check_circle" class="w-5 h-5 text-accent-emerald mt-0.5" />
                            <span>{{ __('ourtask.upgrade.benefit_habits') }}</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <x-icon name="check_circle" class="w-5 h-5 text-accent-emerald mt-0.5" />
                            <span>{{ __('ourtask.upgrade.benefit_ai') }}</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <x-icon name="check_circle" class="w-5 h-5 text-accent-emerald mt-0.5" />
                            <span>{{ __('ourtask.upgrade.benefit_insights') }}</span>
                        </li>
                    </ul>

                    <div class="rounded-lg bg-light-lavender-card dark:bg-dark-lavender-card px-3.5 py-2.5 text-body-sm text-brand-purple dark:text-dark-primary font-medium">
                        {{ __('ourtask.upgrade.current_plan') }} — {{ __('ourtask.upgrade.coming_soon') }}
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <a href="{{ route('profile.edit', ['tab' => 'billing']) }}"
                           class="px-4 py-2 rounded-lg font-label text-label-md btn-primary-gradient text-white">
                            {{ __('ourtask.settings.billing.upgrade_cta') }}
                        </a>
                        <button type="button" @click="upgradeModal = false"
                                class="px-4 py-2 rounded-lg font-label text-label-md border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-light-on-surface">
                            {{ __('ourtask.upgrade.close') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @livewireScripts
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch(() => {});
                });
            }
        </script>
    </body>
</html>
