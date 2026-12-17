@php
    $sidebarProjects = $activeProjects ?? (Auth::check()
        ? Auth::user()->projects()->where('status', \App\Enums\ProjectStatus::Active)->orderBy('name')->get()
        : collect());
    $sidebarInboxCount = $inboxCount ?? (Auth::check()
        ? \App\Models\InboxItem::query()->where('status', \App\Enums\InboxItemStatus::Unprocessed)->count()
        : 0);
    $isFreeUser = Auth::check() && (Auth::user()->plan?->value ?? 'free') === 'free';
    $navActive = 'bg-[#EDE7FF] dark:bg-dark-lavender-card text-[#7655D9] dark:text-dark-primary font-semibold';
    $navIdle = 'text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle hover:text-light-on-surface dark:hover:text-dark-on-surface';
@endphp

<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 w-60 h-screen shrink-0 -translate-x-full md:translate-x-0 bg-light-surface dark:bg-dark-surface border-r border-light-border dark:border-dark-border flex flex-col justify-between overflow-hidden p-gutter-xl transition-transform duration-surface-enter ease-surface-enter md:sticky md:top-0 md:h-screen">
    <div class="flex flex-col gap-gutter-xl min-h-0 flex-1">
        <!-- Brand Logo -->
        <div class="flex items-center justify-between px-gutter-xs">
            <a href="{{ route('dashboard') }}" class="flex items-center flex-1 min-w-0">
                <img src="{{ asset('icons/OurTask Logo Horizontal.webp') }}"
                     alt="{{ __('ourtask.app_name') }}"
                     class="h-10 w-auto max-w-full object-contain rounded-md">
            </a>
            <button type="button" @click="sidebarOpen = false"
                    aria-label="Close navigation"
                    class="md:hidden p-1.5 rounded-lg text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle">
                <x-icon name="close" class="w-5 h-5" />
            </button>
        </div>

        <!-- Main Navigation -->
        <nav aria-label="Main navigation" class="flex-1 overflow-y-auto flex flex-col gap-gutter-xs pr-1">
            <!-- Dashboard -->
            <a href="{{ route('dashboard') }}"
               @if(request()->routeIs('dashboard')) aria-current="page" @endif
               class="flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                <x-icon name="home" class="w-5 h-5" />
                <span>{{ __('ourtask.nav.dashboard') }}</span>
            </a>

            <!-- Inbox + Badge -->
            <a href="{{ route('tasks.index', ['view' => 'inbox']) }}"
               @if(request()->routeIs('tasks.index') && request('view') === 'inbox') aria-current="page" @endif
               class="flex items-center justify-between px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('tasks.index') && request('view') === 'inbox' ? $navActive : $navIdle }}">
                <span class="flex items-center gap-gutter-md">
                    <x-icon name="inbox" class="w-5 h-5" />
                    <span>{{ __('ourtask.nav.inbox') }}</span>
                </span>
                <span x-data="{ count: {{ (int) $sidebarInboxCount }} }"
                      @inbox-count-updated.window="count = $event.detail.count"
                      x-show="count > 0"
                      x-cloak
                      x-text="count"
                      role="status"
                      class="inline-flex items-center justify-center min-w-6 h-6 px-gutter-xs rounded-full bg-light-lavender-card dark:bg-dark-lavender-card text-brand-purple dark:text-dark-primary font-label text-label-md tabular-nums">
                    {{ $sidebarInboxCount }}
                </span>
            </a>

            <!-- Tasks -->
            <a href="{{ route('tasks.index', ['view' => 'today']) }}"
               @if(request()->routeIs('tasks.*') && request('view') !== 'inbox' && request('view') !== 'upcoming') aria-current="page" @endif
               class="flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('tasks.*') && request('view') !== 'inbox' && request('view') !== 'upcoming' ? $navActive : $navIdle }}">
                <x-icon name="check_box" class="w-5 h-5" />
                <span>{{ __('ourtask.nav.tasks') }}</span>
            </a>

            <!-- Projects -->
            <div x-data="{ openProjects: {{ request()->routeIs('projects.*') ? 'true' : 'false' }} }" class="flex flex-col gap-gutter-xs">
                <div class="flex items-center justify-between px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('projects.*') ? $navActive : $navIdle }}">
                    <a href="{{ route('projects.index') }}" class="flex items-center gap-gutter-md flex-1 text-left">
                        <x-icon name="layers" class="w-5 h-5" />
                        <span>{{ __('ourtask.nav.projects') }}</span>
                    </a>
                    <button type="button"
                            @click="newProjectModal = true"
                            title="{{ __('ourtask.nav.new_project') }}"
                            class="w-6 h-6 rounded-md flex items-center justify-center text-light-on-surface-muted dark:text-dark-on-surface-muted hover:text-brand-purple dark:hover:text-dark-primary hover:bg-light-surface-subtle dark:hover:bg-dark-surface-subtle transition-colors">
                        <x-icon name="add" class="w-4 h-4" />
                    </button>
                </div>

                <div x-show="openProjects" x-transition class="pl-5 flex flex-col gap-gutter-xs" @if(!request()->routeIs('projects.*')) style="display: none;" @endif>
                    @foreach($sidebarProjects as $sidebarProject)
                        <a href="{{ route('projects.show', $sidebarProject) }}"
                           class="flex items-center justify-between px-gutter-md py-1.5 rounded-lg font-label text-label-md transition-colors {{ request()->routeIs('projects.show') && request()->route('project')?->id === $sidebarProject->id ? $navActive : $navIdle }}">
                            <span class="flex items-center gap-2 truncate">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $sidebarProject->color }}"></span>
                                <span class="truncate">{{ $sidebarProject->name }}</span>
                            </span>
                            @if(isset($sidebarProject->open_tasks_count) && $sidebarProject->open_tasks_count > 0)
                                <span class="text-label-sm tabular-nums text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ $sidebarProject->open_tasks_count }}</span>
                            @endif
                        </a>
                    @endforeach
                    <a href="{{ route('projects.archived') }}"
                       class="flex items-center gap-2 px-gutter-md py-1.5 rounded-lg font-label text-label-sm transition-colors {{ request()->routeIs('projects.archived') ? $navActive : $navIdle }}">
                        <x-icon name="inventory_2" class="w-4 h-4" />
                        <span>{{ __('ourtask.nav.archived_projects') }}</span>
                    </a>
                </div>
            </div>

            <!-- Habits -->
            <a href="{{ route('habits.index') }}"
               @if(request()->routeIs('habits.*')) aria-current="page" @endif
               class="flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('habits.*') ? $navActive : $navIdle }}">
                <x-icon name="schedule" class="w-5 h-5" />
                <span>{{ __('ourtask.nav.habits') }}</span>
            </a>

            <!-- Calendar -->
            <a href="{{ route('calendar.index') }}"
               @if(request()->routeIs('calendar.*')) aria-current="page" @endif
               class="flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('calendar.*') ? $navActive : $navIdle }}">
                <x-icon name="calendar_today" class="w-5 h-5" />
                <span>{{ __('ourtask.nav.calendar') }}</span>
            </a>

            <!-- AI Assistant -->
            <a href="{{ route('ai.index') }}"
               @if(request()->routeIs('ai.*')) aria-current="page" @endif
               class="flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('ai.*') ? $navActive : $navIdle }}">
                <x-icon name="auto_awesome" class="w-5 h-5" />
                <span>{{ __('ourtask.nav.ai_assistant') }}</span>
            </a>

            <!-- Reports -->
            <a href="{{ route('reports.index') }}"
               @if(request()->routeIs('reports.*')) aria-current="page" @endif
               class="flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                <x-icon name="bar_chart" class="w-5 h-5" />
                <span>{{ __('ourtask.nav.reports') }}</span>
            </a>
        </nav>
    </div>

    <!-- Bottom Section: Settings, Upgrade Card & Logout -->
    <div class="shrink-0 flex flex-col gap-gutter-md pt-gutter-lg border-t border-light-border dark:border-dark-border">
        @auth
            <a href="{{ route('profile.edit') }}"
               class="flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg transition-colors duration-state-change ease-state-change {{ request()->routeIs('profile.*') ? $navActive : $navIdle }}">
                <x-icon name="settings" class="w-5 h-5" />
                <span>{{ __('ourtask.nav.settings') }}</span>
            </a>

            @if($isFreeUser)
                <article class="upgrade-card-gradient border border-light-border dark:border-dark-border rounded-xl p-gutter-lg flex flex-col gap-gutter-md">
                    <header class="flex flex-col gap-gutter-xs">
                        <div class="flex items-center gap-gutter-sm">
                            <x-icon name="workspace_premium" class="w-5 h-5 text-brand-purple dark:text-dark-primary" />
                            <h3 class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.upgrade.title') }}</h3>
                        </div>
                        <p class="font-body text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted text-pretty">
                            {{ __('ourtask.upgrade.description') }}
                        </p>
                    </header>
                    <footer>
                        <button type="button"
                                @click="upgradeModal = true"
                                class="w-full py-gutter-sm px-gutter-md rounded-lg btn-primary-gradient focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring transition-all duration-state-change ease-state-change font-label text-label-md">
                            {{ __('ourtask.upgrade.cta') }}
                        </button>
                    </footer>
                </article>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center gap-gutter-md px-gutter-md py-gutter-sm rounded-lg font-label text-label-lg text-danger-text hover:bg-danger-bg dark:hover:bg-danger-text/10 transition-colors duration-state-change ease-state-change">
                    <x-icon name="logout" class="w-5 h-5" />
                    <span>{{ __('ourtask.nav.logout') }}</span>
                </button>
            </form>
        @endauth
    </div>
</aside>
