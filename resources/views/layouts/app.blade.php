<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      x-data="{
          sidebarOpen: false,
          newProjectModal: false,
          theme: '{{ Auth::user()?->theme?->value ?? 'system' }}'
      }"
      x-init="
          const applyTheme = (mode) => {
              const isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
              document.documentElement.classList.toggle('dark', isDark);
          };
          applyTheme(theme);
          window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
              if (theme === 'system') applyTheme('system');
          });
      ">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#7655D9">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">

        <title>{{ config('app.name', __('ourtask.app_name')) }}</title>

        <!-- PWA Manifest & Icons -->
        <link rel="manifest" href="/manifest.json">
        <link rel="icon" type="image/svg+xml" href="/icons/icon-192.svg">
        <link rel="apple-touch-icon" href="/icons/icon-192.svg">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <script>
            (function () {
                const mode = '{{ Auth::user()?->theme?->value ?? 'system' }}';
                const isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) document.documentElement.classList.add('dark');
            })();
        </script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-surface-light dark:bg-surface-dark text-ink-light dark:text-ink-dark">
        @php
            $sidebarProjects = $activeProjects ?? (Auth::check()
                ? Auth::user()->projects()->where('status', \App\Enums\ProjectStatus::Active)->orderBy('name')->get()
                : collect());
        @endphp

        <div class="min-h-screen flex">
            <!-- Mobile Sidebar Backdrop -->
            <div x-show="sidebarOpen"
                 x-transition.opacity
                 @click="sidebarOpen = false"
                 class="fixed inset-0 z-30 bg-black/40 lg:hidden"
                 style="display: none;"></div>

            <!-- Sidebar -->
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                   class="fixed inset-y-0 left-0 z-40 w-64 bg-white dark:bg-[#1A1826] border-r border-gray-200 dark:border-white/10 flex flex-col transition-transform duration-200 lg:static">
                <!-- Brand -->
                <div class="h-16 px-5 flex items-center justify-between border-b border-gray-200 dark:border-white/10">
                    <a href="{{ route('tasks.index', ['view' => 'today']) }}" class="flex items-center gap-2.5 font-bold text-lg text-primary">
                        <span class="w-8 h-8 rounded-lg bg-primary text-white flex items-center justify-center text-sm font-bold">OT</span>
                        <span class="text-ink-light dark:text-ink-dark">{{ __('ourtask.app_name') }}</span>
                    </a>
                    <button @click="sidebarOpen = false" class="lg:hidden text-gray-500 hover:text-gray-700 dark:text-gray-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
                    <a href="{{ route('tasks.index', ['view' => 'inbox']) }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('tasks.index') && request('view') === 'inbox' ? 'bg-primary/10 text-primary dark:bg-primary/20' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5' }}">
                        <span>{{ __('ourtask.nav.inbox') }}</span>
                    </a>

                    <a href="{{ route('tasks.index', ['view' => 'today']) }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('tasks.index') && request('view', 'today') === 'today' ? 'bg-primary/10 text-primary dark:bg-primary/20' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5' }}">
                        <span>{{ __('ourtask.nav.today') }}</span>
                    </a>

                    <a href="{{ route('tasks.index', ['view' => 'upcoming']) }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('tasks.index') && request('view') === 'upcoming' ? 'bg-primary/10 text-primary dark:bg-primary/20' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5' }}">
                        <span>{{ __('ourtask.nav.upcoming') }}</span>
                    </a>

                    <a href="{{ route('tasks.index', ['view' => 'all']) }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('tasks.index') && request('view') === 'all' ? 'bg-primary/10 text-primary dark:bg-primary/20' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5' }}">
                        <span>{{ __('ourtask.nav.all_tasks') }}</span>
                    </a>

                    <a href="{{ route('habits.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('habits.*') ? 'bg-primary/10 text-primary dark:bg-primary/20' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5' }}">
                        <span>{{ __('ourtask.nav.habits') }}</span>
                    </a>

                    <a href="{{ route('ai.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('ai.*') ? 'bg-primary/10 text-primary dark:bg-primary/20' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5' }}">
                        <span>{{ __('ourtask.nav.ai_assistant') }}</span>
                    </a>

                    <!-- Projects Section -->
                    <div class="pt-5 pb-1 px-3 flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            {{ __('ourtask.nav.projects') }}
                        </span>
                        <button type="button"
                                @click="newProjectModal = true"
                                title="{{ __('ourtask.nav.new_project') }}"
                                class="text-gray-500 hover:text-primary dark:text-gray-400 dark:hover:text-primary text-lg leading-none font-bold">
                            +
                        </button>
                    </div>

                    <div class="space-y-1">
                        @foreach($sidebarProjects as $sidebarProject)
                            <a href="{{ route('projects.show', $sidebarProject) }}"
                               class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition {{ request()->routeIs('projects.show') && request()->route('project')?->id === $sidebarProject->id ? 'bg-primary/10 text-primary dark:bg-primary/20' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5' }}">
                                <span class="flex items-center gap-2.5 truncate">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $sidebarProject->color }}"></span>
                                    <span class="truncate">{{ $sidebarProject->name }}</span>
                                </span>
                                @if(isset($sidebarProject->open_tasks_count) && $sidebarProject->open_tasks_count > 0)
                                    <span class="text-xs text-gray-400 dark:text-gray-500">{{ $sidebarProject->open_tasks_count }}</span>
                                @endif
                            </a>
                        @endforeach

                        <a href="{{ route('projects.archived') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition {{ request()->routeIs('projects.archived') ? 'bg-primary/10 text-primary dark:bg-primary/20' : 'text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5' }}">
                            <span>{{ __('ourtask.nav.archived_projects') }}</span>
                        </a>
                    </div>
                </nav>

                <!-- User Footer -->
                @auth
                    <div class="p-3 border-t border-gray-200 dark:border-white/10 space-y-1">
                        <a href="{{ route('profile.edit') }}"
                           class="flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5">
                            <span class="truncate">{{ Auth::user()->name }}</span>
                            <span class="text-xs text-gray-400">{{ __('ourtask.nav.profile') }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full text-left px-3 py-2 rounded-lg text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/10">
                                {{ __('ourtask.nav.logout') }}
                            </button>
                        </form>
                    </div>
                @endauth
            </aside>

            <!-- Main Content -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Mobile Top Bar -->
                <header class="h-14 lg:hidden flex items-center justify-between px-4 bg-white dark:bg-[#1A1826] border-b border-gray-200 dark:border-white/10">
                    <button @click="sidebarOpen = true" class="text-gray-600 dark:text-gray-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <span class="font-semibold text-primary">{{ __('ourtask.app_name') }}</span>
                    <div class="w-6"></div>
                </header>

                <!-- Page Heading -->
                @isset($header)
                    <header class="bg-white/80 dark:bg-[#1A1826]/80 backdrop-blur border-b border-gray-200 dark:border-white/10">
                        <div class="max-w-5xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <!-- Flash Status -->
                @if (session('status'))
                    <div class="max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                        <div class="rounded-lg bg-accent/10 border border-accent/30 text-accent-600 dark:text-accent px-4 py-2.5 text-sm font-medium">
                            {{ session('status') }}
                        </div>
                    </div>
                @endif

                <!-- Page Content -->
                <main class="flex-1 max-w-5xl w-full mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- New Project Modal -->
        <div x-show="newProjectModal"
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
             style="display: none;">
            <div @click.away="newProjectModal = false"
                 class="w-full max-w-md rounded-xl bg-white dark:bg-[#1E1C2E] border border-gray-200 dark:border-white/10 p-6 shadow-xl">
                <h3 class="text-lg font-semibold mb-4">{{ __('ourtask.projects.create_title') }}</h3>
                <form method="POST" action="{{ route('projects.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium mb-1">{{ __('ourtask.projects.name') }}</label>
                        <input type="text" name="name" required maxlength="150"
                               placeholder="{{ __('ourtask.projects.name_placeholder') }}"
                               class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">{{ __('ourtask.projects.description') }}</label>
                        <textarea name="description" rows="2"
                                  class="w-full rounded-lg border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">{{ __('ourtask.projects.color') }}</label>
                        <input type="color" name="color" value="#7655D9"
                               class="h-10 w-16 rounded border border-gray-300 dark:border-white/15 cursor-pointer bg-transparent">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="newProjectModal = false"
                                class="px-4 py-2 rounded-lg text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-white/5">
                            {{ __('ourtask.tasks.cancel') }}
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg text-sm font-medium bg-primary hover:bg-primary-600 text-white">
                            {{ __('ourtask.projects.create') }}
                        </button>
                    </div>
                </form>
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
