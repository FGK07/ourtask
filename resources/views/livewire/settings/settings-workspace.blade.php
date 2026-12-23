<div
    x-data="{
        applyTheme(theme) {
            const root = document.documentElement;
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const isDark = theme === 'dark' || (theme === 'system' && prefersDark);

            root.classList.toggle('dark', isDark);
            root.setAttribute('data-theme', isDark ? 'dark' : 'light');
            root.setAttribute('data-theme-mode', theme);

            try {
                localStorage.setItem('ourtask-theme', theme);
            } catch (error) {
                // Storage may be unavailable; the server preference remains authoritative.
            }
        }
    }"
    x-on:theme-updated.window="applyTheme($event.detail.theme)"
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-28 lg:pb-10 flex flex-col gap-5 sm:gap-6"
>
    {{-- Page Header --}}
    <header class="flex items-center gap-3 sm:gap-3.5">
        <span class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl btn-primary-gradient flex items-center justify-center shadow-sm shrink-0">
            <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M11.078 2.25c-.917 0-1.699.663-1.85 1.567L9.05 4.889c-.02.12-.115.26-.297.348a7.493 7.493 0 0 0-.986.57c-.166.115-.334.126-.45.083L6.3 5.508a1.875 1.875 0 0 0-2.282.819l-.922 1.597a1.875 1.875 0 0 0 .432 2.385l.84.692c.095.078.17.229.154.43a7.598 7.598 0 0 0 0 1.139c.015.2-.059.352-.153.43l-.841.692a1.875 1.875 0 0 0-.432 2.385l.922 1.597a1.875 1.875 0 0 0 2.282.818l1.019-.382c.115-.043.283-.031.45.082.312.214.641.405.985.57.182.088.277.228.297.35l.178 1.071c.151.904.933 1.567 1.85 1.567h1.844c.916 0 1.699-.663 1.85-1.567l.178-1.072c.02-.12.114-.26.297-.349.344-.165.673-.356.985-.57.167-.114.335-.125.45-.082l1.02.382a1.875 1.875 0 0 0 2.28-.819l.923-1.597a1.875 1.875 0 0 0-.432-2.385l-.84-.692c-.095-.078-.17-.229-.154-.43a7.614 7.614 0 0 0 0-1.139c-.016-.2.059-.352.153-.43l.84-.692c.708-.582.891-1.59.433-2.385l-.922-1.597a1.875 1.875 0 0 0-2.282-.818l-1.02.382c-.114.043-.282.031-.449-.083a7.49 7.49 0 0 0-.985-.57c-.183-.087-.277-.227-.297-.348l-.179-1.072a1.875 1.875 0 0 0-1.85-1.567h-1.843ZM12 15.75a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5Z" clip-rule="evenodd" />
            </svg>
        </span>
        <div class="min-w-0">
            <h1 class="font-headline text-xl sm:text-2xl lg:text-3xl text-light-on-surface dark:text-dark-on-surface leading-tight">
                {{ __('ourtask.settings.title') }}
            </h1>
            <p class="font-body text-xs sm:text-sm text-light-on-surface-muted dark:text-dark-on-surface-muted mt-0.5">
                {{ __('ourtask.settings.subtitle') }}
            </p>
        </div>
    </header>

    @php
        $categories = [
            ['key' => 'account', 'label' => __('ourtask.settings.tabs.account')],
            ['key' => 'preferences', 'label' => __('ourtask.settings.tabs.preferences')],
            ['key' => 'notifications', 'label' => __('ourtask.settings.tabs.notifications')],
            ['key' => 'security', 'label' => __('ourtask.settings.tabs.security')],
            ['key' => 'billing', 'label' => __('ourtask.settings.tabs.billing')],
            ['key' => 'integrations', 'label' => __('ourtask.settings.tabs.integrations')],
            ['key' => 'support', 'label' => __('ourtask.settings.tabs.support')],
            ['key' => 'about', 'label' => __('ourtask.settings.tabs.about')],
        ];
    @endphp

    {{-- Mobile Horizontal Scrollable Category Pills (No Visible Scrollbar) --}}
    <nav aria-label="Settings categories mobile"
         class="flex lg:hidden overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden items-center gap-2 -mx-4 px-4 sm:mx-0 sm:px-0 pb-1 whitespace-nowrap">
        @foreach($categories as $cat)
            <button type="button"
                    wire:click="setTab('{{ $cat['key'] }}')"
                    class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold whitespace-nowrap shrink-0 transition {{ $activeTab === $cat['key'] ? 'bg-[#EDE7FF] dark:bg-[#30205F] text-[#7655D9] dark:text-[#D4C5FF]' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border text-light-on-surface-muted dark:text-dark-on-surface-muted' }}">
                {{ $cat['label'] }}
            </button>
        @endforeach
    </nav>

    {{-- Main 2-Column Stitch Layout --}}
    <div class="flex flex-col lg:flex-row gap-6 items-start">
        {{-- Desktop Left Settings Nav --}}
        <nav aria-label="Settings categories" class="hidden lg:flex w-64 shrink-0 flex-col gap-1">
            @foreach($categories as $cat)
                @php $isActive = $activeTab === $cat['key']; @endphp
                <button type="button"
                        wire:click="setTab('{{ $cat['key'] }}')"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold text-left transition {{ $isActive ? 'bg-[#EDE7FF] dark:bg-[#30205F] text-[#7655D9] dark:text-[#D4C5FF]' : 'text-light-on-surface-muted dark:text-dark-on-surface-muted hover:bg-light-surface dark:hover:bg-dark-surface hover:text-light-on-surface dark:hover:text-dark-on-surface' }}">
                    @if($cat['key'] === 'account')
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd" /></svg>
                    @elseif($cat['key'] === 'preferences')
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M20.599 1.5c-.376 0-.743.111-1.055.32l-5.08 3.385a18.747 18.747 0 0 0-3.471 2.987 10.04 10.04 0 0 1 4.815 4.815 18.748 18.748 0 0 0 2.987-3.472l3.386-5.079A1.902 1.902 0 0 0 20.599 1.5Zm-8.3 14.025a18.76 18.76 0 0 0 1.896-1.207 8.026 8.026 0 0 0-4.513-4.513A18.75 18.75 0 0 0 8.475 11.7l-.278.5a5.26 5.26 0 0 1 3.601 3.602l.502-.278ZM6.75 13.5A3.75 3.75 0 0 0 3 17.25a1.5 1.5 0 0 1-1.601 1.497.75.75 0 0 0-.7 1.123 5.25 5.25 0 0 0 9.8-2.62 3.75 3.75 0 0 0-3.75-3.75Z" clip-rule="evenodd" /></svg>
                    @elseif($cat['key'] === 'notifications')
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M5.25 9a6.75 6.75 0 0 1 13.5 0v.75c0 2.123.8 4.057 2.118 5.52a.75.75 0 0 1-.297 1.206c-1.544.57-3.16.99-4.831 1.243a3.75 3.75 0 1 1-7.48 0 24.585 24.585 0 0 1-4.831-1.244.75.75 0 0 1-.298-1.205A8.217 8.217 0 0 0 5.25 9.75V9Zm4.502 8.9a2.25 2.25 0 1 0 4.496 0 25.057 25.057 0 0 1-4.496 0Z" clip-rule="evenodd" /></svg>
                    @elseif($cat['key'] === 'security')
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M12.516 2.17a.75.75 0 0 0-1.032 0 11.209 11.209 0 0 1-7.877 3.08.75.75 0 0 0-.722.515A12.74 12.74 0 0 0 2.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 0 0 .374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.39-.223-2.73-.635-3.985a.75.75 0 0 0-.722-.516l-.143.001c-2.996 0-5.717-1.17-7.734-3.08Z" clip-rule="evenodd" /></svg>
                    @elseif($cat['key'] === 'billing')
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" /></svg>
                    @elseif($cat['key'] === 'integrations')
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M3 6a3 3 0 0 1 3-3h2.25a3 3 0 0 1 3 3v2.25a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V6Zm9.75 0a3 3 0 0 1 3-3H18a3 3 0 0 1 3 3v2.25a3 3 0 0 1-3 3h-2.25a3 3 0 0 1-3-3V6ZM3 15.75a3 3 0 0 1 3-3h2.25a3 3 0 0 1 3 3V18a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3v-2.25Zm9.75 0a3 3 0 0 1 3-3H18a3 3 0 0 1 3 3V18a3 3 0 0 1-3 3h-2.25a3 3 0 0 1-3-3v-2.25Z" clip-rule="evenodd" /></svg>
                    @elseif($cat['key'] === 'support')
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm11.378-3.917c-.89-.777-2.366-.777-3.255 0a.75.75 0 0 1-.988-1.129c1.454-1.272 3.776-1.272 5.23 0 1.513 1.324 1.513 3.518 0 4.842a3.75 3.75 0 0 1-.837.552c-.676.328-1.028.774-1.028 1.152v.75a.75.75 0 0 1-1.5 0v-.75c0-1.279 1.06-2.107 1.875-2.502.182-.088.351-.199.503-.331.83-.727.83-1.857 0-2.584ZM12 18a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z" clip-rule="evenodd" /></svg>
                    @else
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm8.706-1.442c1.146-.573 2.437.463 2.126 1.706l-.709 2.836.042-.02a.75.75 0 0 1 .67 1.34l-.04.022c-1.147.573-2.438-.463-2.127-1.706l.71-2.836-.042.02a.75.75 0 1 1-.671-1.34l.041-.022ZM12 9a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z" clip-rule="evenodd" /></svg>
                    @endif
                    <span>{{ $cat['label'] }}</span>
                </button>
            @endforeach
        </nav>

        {{-- Right Main Content Card --}}
        <section class="flex-1 min-w-0 w-full bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border rounded-2xl p-4 sm:p-6 space-y-5 sm:space-y-6">

            {{-- 1. ACCOUNT & PROFILE --}}
            @if($activeTab === 'account')
                <header class="space-y-1">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.tabs.account') }}</h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.settings.account_sub') }}</p>
                </header>

                <form wire:submit="saveProfile" class="space-y-5">
                    {{-- Avatar Upload --}}
                    <div class="flex flex-wrap items-center gap-4">
                        @if($avatarUpload)
                            <img src="{{ $avatarUpload->temporaryUrl() }}" alt="{{ $user->name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border border-light-border shrink-0" />
                        @elseif($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border border-light-border shrink-0" />
                        @else
                            <span class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl btn-primary-gradient text-white flex items-center justify-center font-headline text-xl font-bold shrink-0">
                                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                            </span>
                        @endif

                        <div class="flex flex-wrap items-center gap-2">
                            <label class="px-3.5 py-2 rounded-xl bg-[#F4F2FC] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#D4C5FF] text-xs font-semibold cursor-pointer hover:opacity-90 transition">
                                <span>{{ __('ourtask.settings.upload_photo') }}</span>
                                <input type="file" wire:model="avatarUpload" accept="image/*" class="hidden" />
                            </label>
                            @if($user->avatarUrl() || $avatarUpload)
                                <button type="button" wire:click="removeAvatar"
                                        class="px-3.5 py-2 rounded-xl bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-950/30 dark:text-red-400 dark:border-red-900/50 text-xs font-semibold transition">
                                    {{ __('ourtask.settings.remove_photo') }}
                                </button>
                            @endif
                        </div>
                        @error('avatarUpload') <p class="w-full text-xs text-[#E05260]">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.full_name') }}</label>
                            <input type="text" wire:model="name"
                                   class="w-full h-10 px-3.5 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border text-sm focus:border-[#7655D9] focus:ring-0" />
                            @error('name') <p class="text-xs text-[#E05260]">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.settings.email') }}
                                @if($user->email_verified_at)
                                    <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EDFCF5] text-[#25B987]">{{ __('ourtask.settings.verified') }}</span>
                                @else
                                    <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF6E5] text-[#D99016]">{{ __('ourtask.settings.unverified') }}</span>
                                @endif
                            </label>
                            <input type="email" wire:model="email"
                                   class="w-full h-10 px-3.5 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border text-sm focus:border-[#7655D9] focus:ring-0" />
                            @error('email') <p class="text-xs text-[#E05260]">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="block text-xs font-semibold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.phone') }}</label>
                            <input type="text" wire:model="phone" placeholder="+62 812..."
                                   class="w-full h-10 px-3.5 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border text-sm focus:border-[#7655D9] focus:ring-0" />
                            @error('phone') <p class="text-xs text-[#E05260]">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-light-border/60 dark:border-dark-border/60">
                        <span class="text-xs text-light-on-surface-muted">{{ __('ourtask.settings.member_since', ['date' => $user->created_at?->format('d M Y') ?? '—']) }}</span>
                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl btn-primary-gradient text-xs font-semibold text-center">
                            {{ __('ourtask.settings.save_changes') }}
                        </button>
                    </div>
                </form>

            {{-- 2. PREFERENCES & APPEARANCE --}}
            @elseif($activeTab === 'preferences')
                <header class="space-y-1">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.tabs.preferences') }}</h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.settings.preferences_sub') }}</p>
                </header>

                <form wire:submit="savePreferences" class="space-y-5">
                    {{-- Theme Picker --}}
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold">{{ __('ourtask.settings.theme_label') }}</label>
                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach(['light', 'dark', 'system'] as $th)
                                <button type="button"
                                        wire:click="$set('theme', '{{ $th }}')"
                                        class="p-3 rounded-xl border text-xs font-semibold transition {{ $theme === $th ? 'border-[#7655D9] bg-[#F5F2FF] dark:bg-[#30205F] text-[#7655D9] dark:text-[#D4C5FF]' : 'border-light-border dark:border-dark-border hover:bg-light-canvas dark:hover:bg-dark-surface-subtle' }}">
                                    {{ __('ourtask.settings.themes.'.$th) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold">{{ __('ourtask.settings.language') }}</label>
                            <x-custom-select
                                model="locale"
                                :options="[
                                    ['value' => 'id', 'label' => 'Bahasa Indonesia (ID)'],
                                    ['value' => 'en', 'label' => 'English (EN)'],
                                ]"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold">{{ __('ourtask.settings.timezone') }}</label>
                            <x-custom-select
                                model="timezone"
                                :options="[
                                    ['value' => 'Asia/Jakarta', 'label' => 'Asia/Jakarta (WIB)'],
                                    ['value' => 'Asia/Makassar', 'label' => 'Asia/Makassar (WITA)'],
                                    ['value' => 'Asia/Jayapura', 'label' => 'Asia/Jayapura (WIT)'],
                                    ['value' => 'Asia/Singapore', 'label' => 'Asia/Singapore'],
                                    ['value' => 'UTC', 'label' => 'UTC'],
                                ]"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold">{{ __('ourtask.settings.date_format') }}</label>
                            <x-custom-select
                                model="dateFormat"
                                :options="[
                                    ['value' => 'd M Y', 'label' => '17 Dec 2026 (d M Y)'],
                                    ['value' => 'Y-m-d', 'label' => '2026-12-17 (Y-m-d)'],
                                    ['value' => 'd/m/Y', 'label' => '17/12/2026 (d/m/Y)'],
                                    ['value' => 'M d, Y', 'label' => 'Dec 17, 2026 (M d, Y)'],
                                ]"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold">{{ __('ourtask.settings.time_format') }}</label>
                            <x-custom-select
                                model="timeFormat"
                                :options="[
                                    ['value' => '24', 'label' => '24-hour (14:30)'],
                                    ['value' => '12', 'label' => '12-hour (02:30 PM)'],
                                ]"
                            />
                        </div>

                        <div class="space-y-1.5 sm:col-span-2">
                            <label class="block text-xs font-semibold">{{ __('ourtask.settings.default_calendar_view') }}</label>
                            <x-custom-select
                                model="defaultCalendarView"
                                :options="[
                                    ['value' => 'day', 'label' => __('ourtask.calendar.views.day')],
                                    ['value' => 'week', 'label' => __('ourtask.calendar.views.week')],
                                    ['value' => 'month', 'label' => __('ourtask.calendar.views.month')],
                                    ['value' => 'agenda', 'label' => __('ourtask.calendar.views.agenda')],
                                ]"
                            />
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-light-border/60 dark:border-dark-border/60">
                        <button type="button" wire:click="resetPreferences"
                                class="w-full sm:w-auto px-4 py-2 rounded-xl border border-light-border dark:border-dark-border text-xs font-semibold text-light-on-surface-muted hover:text-light-on-surface transition text-center">
                            {{ __('ourtask.settings.reset_preferences') }}
                        </button>
                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl btn-primary-gradient text-xs font-semibold text-center">
                            {{ __('ourtask.settings.save_changes') }}
                        </button>
                    </div>
                </form>

            {{-- 3. NOTIFICATION SETTINGS --}}
            @elseif($activeTab === 'notifications')
                <header class="space-y-1">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.tabs.notifications') }}</h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.settings.notifications_sub', ['tz' => $timezone]) }}</p>
                </header>

                <form wire:submit="saveNotifications" class="space-y-3">
                    @foreach([
                        'task_reminders' => __('ourtask.settings.notif.task_reminders'),
                        'deadline_reminders' => __('ourtask.settings.notif.deadline_reminders'),
                        'habit_reminders' => __('ourtask.settings.notif.habit_reminders'),
                        'project_updates' => __('ourtask.settings.notif.project_updates'),
                        'ai_notifications' => __('ourtask.settings.notif.ai_notifications'),
                        'email_channel' => __('ourtask.settings.notif.email_channel'),
                        'push_channel' => __('ourtask.settings.notif.push_channel'),
                    ] as $nKey => $nLabel)
                        <label class="flex items-center justify-between gap-4 p-3.5 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle border border-light-border/60 dark:border-dark-border/60 cursor-pointer">
                            <span class="text-xs font-semibold text-light-on-surface dark:text-dark-on-surface">{{ $nLabel }}</span>
                            <input type="checkbox" wire:model="notifications.{{ $nKey }}" class="rounded border-light-border text-[#7655D9] focus:ring-[#B69BFF]" />
                        </label>
                    @endforeach

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-xl btn-primary-gradient text-xs font-semibold text-center">
                            {{ __('ourtask.settings.save_changes') }}
                        </button>
                    </div>
                </form>

            {{-- 4. SECURITY & PRIVACY --}}
            @elseif($activeTab === 'security')
                <header class="space-y-1">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.tabs.security') }}</h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.settings.security_sub') }}</p>
                </header>

                {{-- Change Password --}}
                <form wire:submit="updatePassword" class="p-4 rounded-2xl bg-light-canvas dark:bg-dark-surface-subtle border border-light-border/60 dark:border-dark-border/60 space-y-3">
                    <h3 class="text-sm font-bold">{{ __('ourtask.settings.change_password') }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1">{{ __('ourtask.settings.current_password') }}</label>
                            <input type="password" wire:model="currentPassword" class="w-full h-9 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border text-xs" />
                            @error('currentPassword') <p class="text-[11px] text-[#E05260] mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1">{{ __('ourtask.settings.new_password') }}</label>
                            <input type="password" wire:model="newPassword" class="w-full h-9 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border text-xs" />
                            @error('newPassword') <p class="text-[11px] text-[#E05260] mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1">{{ __('ourtask.settings.confirm_password') }}</label>
                            <input type="password" wire:model="newPasswordConfirmation" class="w-full h-9 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-border text-xs" />
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-xl btn-primary-gradient text-xs font-semibold">{{ __('ourtask.settings.update_password_btn') }}</button>
                    </div>
                </form>

                {{-- 2FA & AI Privacy --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-4 rounded-2xl border border-light-border dark:border-dark-border space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-bold">{{ __('ourtask.settings.two_factor_title') }}</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#F4F2FC] text-[#7655D9]">{{ __('ourtask.settings.coming_soon') }}</span>
                        </div>
                        <p class="text-[11px] text-light-on-surface-muted">{{ __('ourtask.settings.two_factor_desc') }}</p>
                    </div>

                    <label class="p-4 rounded-2xl border border-light-border dark:border-dark-border flex items-start justify-between gap-3 cursor-pointer">
                        <div>
                            <h3 class="text-xs font-bold">{{ __('ourtask.settings.ai_privacy_title') }}</h3>
                            <p class="text-[11px] text-light-on-surface-muted mt-0.5">{{ __('ourtask.settings.ai_privacy_desc') }}</p>
                        </div>
                        <input type="checkbox" wire:model="aiContextEnabled" wire:change="toggleAiPrivacy" class="mt-0.5 rounded border-light-border text-[#7655D9]" />
                    </label>
                </div>

                {{-- Active Sessions --}}
                <div class="p-4 rounded-2xl border border-light-border dark:border-dark-border space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold">{{ __('ourtask.settings.active_sessions') }}</h3>
                        <button type="button" wire:click="$set('showLogoutOthersModal', true)"
                                class="px-3 py-1.5 rounded-xl border border-light-border dark:border-dark-border text-xs font-semibold hover:bg-light-canvas transition">
                            {{ __('ourtask.settings.logout_others_btn') }}
                        </button>
                    </div>
                    <div class="space-y-2">
                        @forelse($activeSessions as $sess)
                            <div class="flex items-center justify-between gap-3 text-xs p-2.5 rounded-xl bg-light-canvas dark:bg-dark-surface-subtle">
                                <div class="min-w-0">
                                    <p class="font-semibold truncate">{{ $sess['user_agent'] }}</p>
                                    <p class="text-[11px] text-light-on-surface-muted">{{ $sess['ip'] }} • {{ $sess['last_active'] }}</p>
                                </div>
                                @if($sess['is_current'])
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EDFCF5] text-[#25B987] shrink-0">{{ __('ourtask.settings.current_device') }}</span>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.settings.session_driver_note') }}</p>
                        @endforelse
                    </div>
                </div>

                {{-- Download Data & Danger Zone --}}
                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-light-border/60 dark:border-dark-border/60">
                    <button type="button" wire:click="downloadPersonalData"
                            class="px-4 py-2 rounded-xl border border-light-border dark:border-dark-border text-xs font-semibold hover:border-[#7655D9] transition">
                        {{ __('ourtask.settings.download_data') }}
                    </button>

                    <button type="button" wire:click="$set('showDeleteAccountModal', true)"
                            class="px-4 py-2 rounded-full bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-950/30 dark:text-red-400 dark:border-red-900/50 text-xs font-semibold transition">
                        {{ __('ourtask.settings.delete_account_btn') }}
                    </button>
                </div>

            {{-- 5. BILLING & SUBSCRIPTION (100% Stitch Design) --}}
            @elseif($activeTab === 'billing')
                <header class="space-y-1">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-[#7655D9] dark:text-dark-primary shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                        </svg>
                        <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.tabs.billing') }}</h2>
                    </div>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.settings.billing_sub') }}</p>
                </header>

                {{-- Top 2-Column Plan & Upgrade Grid --}}
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
                    {{-- Left: Current Plan Card (5 cols) --}}
                    <article class="xl:col-span-5 bg-[#EDFCF5] dark:bg-[#082E23] border border-light-border dark:border-dark-border rounded-2xl p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-light-surface dark:bg-dark-surface text-[#168F69] dark:text-emerald-400 text-[11px] font-semibold">
                                {{ __('ourtask.settings.billing.current_plan_label') }}
                            </span>
                            <h3 class="font-headline text-xl font-bold text-light-on-surface dark:text-dark-on-surface">
                                {{ $isPro ? __('ourtask.settings.billing.pro_plan') : __('ourtask.settings.billing.free_plan') }}
                            </h3>
                            <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">
                                {{ $isPro ? __('ourtask.settings.billing.active_pro_note') : __('ourtask.settings.billing.free_plan_desc') }}
                            </p>
                        </div>

                        <div class="flex items-end justify-between gap-3">
                            <ul class="space-y-1.5 text-xs">
                                <li class="flex items-center gap-1.5"><span class="text-[#25B987]">✓</span> {{ __('ourtask.settings.billing.unlimited') }} tasks</li>
                                <li class="flex items-center gap-1.5"><span class="text-[#25B987]">✓</span> {{ $isPro ? __('ourtask.settings.billing.unlimited') : __('ourtask.settings.billing.row_projects_free') }}</li>
                                <li class="flex items-center gap-1.5"><span class="text-[#25B987]">✓</span> {{ $isPro ? __('ourtask.settings.billing.unlimited') : __('ourtask.settings.billing.row_habits_free') }}</li>
                            </ul>
                            <div class="w-16 h-16 rounded-xl bg-[#EDE7FF] dark:bg-[#30205F] flex items-center justify-center text-[#7655D9] dark:text-[#D4C5FF] shrink-0" aria-hidden="true">
                                <svg class="w-9 h-9" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd" d="M6.75 2.25A.75.75 0 0 1 7.5 3v1.5h9V3A.75.75 0 0 1 18 3v1.5h.75a3 3 0 0 1 3 3v11.25a3 3 0 0 1-3 3H5.25a3 3 0 0 1-3-3V7.5a3 3 0 0 1 3-3H6V3a.75.75 0 0 1 .75-.75Zm13.5 9a1.5 1.5 0 0 0-1.5-1.5H5.25a1.5 1.5 0 0 0-1.5 1.5v7.5a1.5 1.5 0 0 0 1.5 1.5h13.5a1.5 1.5 0 0 0 1.5-1.5v-7.5Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </div>

                        @if($isPro)
                            <button type="button" wire:click="$set('showCancelSubModal', true)"
                                    class="w-full py-2 rounded-full bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 text-xs font-semibold transition">
                                {{ __('ourtask.settings.billing.cancel_subscription') }}
                            </button>
                        @endif
                    </article>

                    {{-- Right: Upgrade to OurTask Pro Card (7 cols) --}}
                    <article class="xl:col-span-7 bg-light-canvas dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border rounded-2xl p-5 flex flex-col justify-between gap-4">
                        <div>
                            <h3 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">
                                {{ __('ourtask.settings.billing.upgrade_cta') }}
                            </h3>
                            <p class="text-xs text-light-on-surface-muted mt-0.5">{{ __('ourtask.settings.billing.choose_cycle_sub') }}</p>
                        </div>

                        {{-- Cycle Toggle --}}
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="$set('billingCycle', 'monthly')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $billingCycle === 'monthly' ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border' }}">
                                {{ __('ourtask.settings.billing.monthly') }}
                            </button>
                            <button type="button" wire:click="$set('billingCycle', 'yearly')"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition {{ $billingCycle === 'yearly' ? 'btn-primary-gradient' : 'bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border' }}">
                                <span>{{ __('ourtask.settings.billing.yearly') }}</span>
                                <span class="px-1.5 py-0.5 rounded-full bg-[#EDFCF5] text-[#168F69] text-[10px] font-bold">{{ __('ourtask.settings.billing.save_badge') }}</span>
                            </button>
                        </div>

                        {{-- 2 Selectable Radio Pricing Cards --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button type="button" wire:click="$set('billingCycle', 'monthly')"
                                    class="text-left bg-light-surface dark:bg-dark-surface rounded-xl p-3.5 space-y-1 transition {{ $billingCycle === 'monthly' ? 'border-2 border-[#7655D9]' : 'border border-light-border dark:border-dark-border' }}">
                                <div class="flex items-center gap-2 text-xs font-bold">
                                    <span class="w-4 h-4 rounded-full {{ $billingCycle === 'monthly' ? 'border-4 border-[#7655D9]' : 'border border-light-border' }}"></span>
                                    <span>{{ __('ourtask.settings.billing.monthly') }}</span>
                                </div>
                                <p class="font-headline text-base font-bold tabular-nums">
                                    {{ __('ourtask.settings.billing.monthly_price') }}
                                    <span class="text-xs font-normal text-light-on-surface-muted">{{ __('ourtask.settings.billing.per_month') }}</span>
                                </p>
                            </button>

                            <button type="button" wire:click="$set('billingCycle', 'yearly')"
                                    class="text-left bg-light-surface dark:bg-dark-surface rounded-xl p-3.5 space-y-1 transition {{ $billingCycle === 'yearly' ? 'border-2 border-[#7655D9]' : 'border border-light-border dark:border-dark-border' }}">
                                <div class="flex items-center gap-2 text-xs font-bold">
                                    <span class="w-4 h-4 rounded-full {{ $billingCycle === 'yearly' ? 'border-4 border-[#7655D9]' : 'border border-light-border' }}"></span>
                                    <span>{{ __('ourtask.settings.billing.yearly') }}</span>
                                </div>
                                <p class="font-headline text-base font-bold tabular-nums">
                                    {{ __('ourtask.settings.billing.yearly_price') }}
                                    <span class="text-xs font-normal text-light-on-surface-muted">{{ __('ourtask.settings.billing.per_year') }}</span>
                                </p>
                                <span class="inline-block px-2 py-0.5 rounded-full bg-[#EDFCF5] text-[#168F69] text-[10px] font-bold">
                                    {{ __('ourtask.settings.billing.save_amount') }}
                                </span>
                            </button>
                        </div>

                        <button type="button" wire:click="$set('showCheckoutModal', true)"
                                class="w-full py-2.5 px-4 rounded-xl btn-primary-gradient text-xs font-semibold">
                            {{ __('ourtask.settings.billing.upgrade_cta') }}
                        </button>
                    </article>
                </div>

                {{-- 3-Column Comparison Matrix --}}
                <div class="space-y-3">
                    <h3 class="font-headline text-sm font-bold">{{ __('ourtask.settings.billing.comparison_title') }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-light-canvas dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border rounded-xl p-4 space-y-2 text-xs">
                            <p class="font-bold pb-2 border-b border-light-border dark:border-dark-border">{{ __('ourtask.settings.billing.feature_col') }}</p>
                            <p>{{ __('ourtask.settings.billing.row_projects') }}</p>
                            <p>{{ __('ourtask.settings.billing.row_habits') }}</p>
                            <p>{{ __('ourtask.settings.billing.row_ai') }}</p>
                            <p>{{ __('ourtask.settings.billing.row_insights') }}</p>
                        </div>
                        <div class="bg-[#EDFCF5] dark:bg-[#082E23] border border-light-border dark:border-dark-border rounded-xl p-4 space-y-2 text-xs">
                            <p class="font-bold pb-2 border-b border-light-border dark:border-dark-border">{{ __('ourtask.settings.billing.free_col') }}</p>
                            <p>{{ __('ourtask.settings.billing.row_projects_free') }}</p>
                            <p>{{ __('ourtask.settings.billing.row_habits_free') }}</p>
                            <p>{{ __('ourtask.settings.billing.row_ai_free') }}</p>
                            <p>{{ __('ourtask.settings.billing.limited') }}</p>
                        </div>
                        <div class="bg-[#F5F2FF] dark:bg-[#30205F] border border-light-border dark:border-dark-border rounded-xl p-4 space-y-2 text-xs">
                            <p class="font-bold text-[#7655D9] dark:text-[#D4C5FF] pb-2 border-b border-light-border dark:border-dark-border">{{ __('ourtask.settings.billing.pro_col') }}</p>
                            <p>{{ __('ourtask.settings.billing.unlimited') }}</p>
                            <p>{{ __('ourtask.settings.billing.unlimited') }}</p>
                            <p>{{ __('ourtask.settings.billing.row_ai_pro') }}</p>
                            <p>{{ __('ourtask.settings.billing.included') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Payment & Invoice History --}}
                <div class="space-y-2">
                    <h3 class="font-headline text-sm font-bold">{{ __('ourtask.settings.billing.history_title') }}</h3>
                    <div class="overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden border border-light-border dark:border-dark-border rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-light-canvas dark:bg-dark-surface-subtle text-light-on-surface-muted">
                                <tr>
                                    <th class="px-3.5 py-2.5 font-semibold">Invoice</th>
                                    <th class="px-3.5 py-2.5 font-semibold">Date</th>
                                    <th class="px-3.5 py-2.5 font-semibold">Description</th>
                                    <th class="px-3.5 py-2.5 font-semibold">Amount</th>
                                    <th class="px-3.5 py-2.5 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-light-border/60 dark:divide-dark-border/60">
                                @forelse($billingHistory as $inv)
                                    <tr>
                                        <td class="px-3.5 py-2.5 font-semibold tabular-nums">{{ $inv['id'] ?? '—' }}</td>
                                        <td class="px-3.5 py-2.5 tabular-nums">{{ $inv['date'] ?? '—' }}</td>
                                        <td class="px-3.5 py-2.5">{{ $inv['description'] ?? '—' }}</td>
                                        <td class="px-3.5 py-2.5 tabular-nums">{{ $inv['amount'] ?? '—' }}</td>
                                        <td class="px-3.5 py-2.5 capitalize">{{ $inv['status'] ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-3.5 py-4 text-center text-light-on-surface-muted">{{ __('ourtask.settings.billing.no_history') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            {{-- 6. INTEGRATIONS --}}
            @elseif($activeTab === 'integrations')
                <header class="space-y-1">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.tabs.integrations') }}</h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.settings.integrations_sub') }}</p>
                </header>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach(['google_calendar' => 'Google Calendar', 'apple_calendar' => 'Apple Calendar'] as $intKey => $intName)
                        @php $connected = (bool) ($integrations[$intKey] ?? false); @endphp
                        <div class="p-4 rounded-2xl border border-light-border dark:border-dark-border flex items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold">{{ $intName }}</h3>
                                    @if(! $isPro)
                                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-[#F4F2FC] text-[#7655D9]">PRO</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-light-on-surface-muted mt-0.5">
                                    {{ $connected ? __('ourtask.settings.connected') : __('ourtask.settings.not_connected') }}
                                </p>
                            </div>
                            <button type="button" wire:click="toggleIntegration('{{ $intKey }}')"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ $connected ? 'bg-red-50 text-red-600 border border-red-200' : 'btn-primary-gradient' }}">
                                {{ $connected ? __('ourtask.settings.disconnect') : __('ourtask.settings.connect') }}
                            </button>
                        </div>
                    @endforeach
                </div>

            {{-- 7. HELP & SUPPORT --}}
            @elseif($activeTab === 'support')
                <header class="space-y-1">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.tabs.support') }}</h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.settings.support_sub') }}</p>
                </header>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @foreach([
                        ['title' => __('ourtask.settings.support.help_center'), 'desc' => __('ourtask.settings.support.help_center_desc')],
                        ['title' => __('ourtask.settings.support.faq'), 'desc' => __('ourtask.settings.support.faq_desc')],
                        ['title' => __('ourtask.settings.support.contact'), 'desc' => 'support@ourtask.app'],
                        ['title' => __('ourtask.settings.support.report_problem'), 'desc' => __('ourtask.settings.support.report_problem_desc')],
                        ['title' => __('ourtask.settings.support.feature_request'), 'desc' => __('ourtask.settings.support.feature_request_desc')],
                    ] as $item)
                        <div class="p-4 rounded-2xl bg-light-canvas dark:bg-dark-surface-subtle border border-light-border/60 dark:border-dark-border/60 space-y-1">
                            <h3 class="font-bold text-light-on-surface dark:text-dark-on-surface">{{ $item['title'] }}</h3>
                            <p class="text-light-on-surface-muted">{{ $item['desc'] }}</p>
                        </div>
                    @endforeach
                </div>

            {{-- 8. ABOUT OURTASK --}}
            @elseif($activeTab === 'about')
                <header class="space-y-1">
                    <h2 class="font-headline text-base font-bold text-light-on-surface dark:text-dark-on-surface">{{ __('ourtask.settings.about.title') }}</h2>
                    <p class="text-xs text-light-on-surface-muted dark:text-dark-on-surface-muted">{{ __('ourtask.settings.about.description') }}</p>
                </header>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-4 rounded-2xl bg-light-canvas dark:bg-dark-surface-subtle space-y-1">
                        <p class="text-light-on-surface-muted">{{ __('ourtask.settings.about.version_label') }}</p>
                        <p class="font-bold">{{ __('ourtask.settings.about.version_value') }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-light-canvas dark:bg-dark-surface-subtle space-y-1">
                        <p class="text-light-on-surface-muted">{{ __('ourtask.settings.about.privacy_label') }}</p>
                        <p class="font-bold">{{ __('ourtask.settings.about.privacy_value') }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-light-canvas dark:bg-dark-surface-subtle space-y-1">
                        <p class="font-bold">{{ __('ourtask.settings.about.terms_title') }}</p>
                        <p class="text-light-on-surface-muted">{{ __('ourtask.settings.about.terms_desc') }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-light-canvas dark:bg-dark-surface-subtle space-y-1">
                        <p class="font-bold">{{ __('ourtask.settings.about.credits_title') }}</p>
                        <p class="text-light-on-surface-muted">OurTask Team • Laravel 13 + Livewire + Tailwind CSS</p>
                    </div>
                </div>
            @endif
        </section>
    </div>

    {{-- MODAL: Xendit Demo Checkout --}}
    <div x-cloak x-show="$wire.showCheckoutModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border dark:border-dark-border p-5 space-y-4 shadow-xl">
            <div class="flex items-center justify-between">
                <h3 class="font-headline text-base font-bold">{{ __('ourtask.settings.billing.checkout_title') }}</h3>
                <button type="button" wire:click="$set('showCheckoutModal', false)" class="text-light-on-surface-muted hover:text-light-on-surface">✕</button>
            </div>
            <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.settings.billing.checkout_subtitle') }}</p>

            <div class="space-y-2 text-xs">
                <label class="block font-semibold">{{ __('ourtask.settings.billing.payment_method_label') }}</label>
                @foreach([
                    'qris' => __('ourtask.settings.billing.qris'),
                    'bank_transfer' => __('ourtask.settings.billing.bank_transfer'),
                    'ewallet' => __('ourtask.settings.billing.ewallet'),
                ] as $mKey => $mLabel)
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-light-border dark:border-dark-border cursor-pointer">
                        <input type="radio" wire:model="paymentMethod" value="{{ $mKey }}" class="text-[#7655D9]" />
                        <span class="font-medium">{{ $mLabel }}</span>
                    </label>
                @endforeach
            </div>

            <p class="text-[11px] text-light-on-surface-muted bg-light-canvas dark:bg-dark-surface-subtle p-3 rounded-xl">
                {{ __('ourtask.settings.billing.xendit_notice') }}
            </p>

            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showCheckoutModal', false)" class="px-4 py-2 rounded-xl border border-light-border text-xs font-semibold">{{ __('ourtask.common.cancel') }}</button>
                <button type="button" wire:click="submitDemoCheckout" class="px-4 py-2 rounded-xl btn-primary-gradient text-xs font-semibold">{{ __('ourtask.settings.billing.confirm_checkout') }}</button>
            </div>
        </div>
    </div>

    {{-- MODAL: Cancel Subscription --}}
    @if($showCancelSubModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border p-5 space-y-4 shadow-xl">
                <h3 class="font-headline text-base font-bold">{{ __('ourtask.settings.billing.cancel_subscription') }}</h3>
                <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.settings.billing.cancel_confirm_desc') }}</p>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showCancelSubModal', false)" class="px-4 py-2 rounded-xl border border-light-border text-xs font-semibold">{{ __('ourtask.common.cancel') }}</button>
                    <button type="button" wire:click="cancelSubscription" class="px-4 py-2 rounded-full bg-red-600 text-white text-xs font-semibold">{{ __('ourtask.settings.billing.confirm_cancel_btn') }}</button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: Logout Other Devices --}}
    @if($showLogoutOthersModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <form wire:submit="logoutOtherDevices" class="w-full max-w-md rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border p-5 space-y-4 shadow-xl">
                <h3 class="font-headline text-base font-bold">{{ __('ourtask.settings.logout_others_btn') }}</h3>
                <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.settings.logout_others_desc') }}</p>
                <div>
                    <input type="password" wire:model="sessionPassword" placeholder="{{ __('ourtask.settings.current_password') }}" class="w-full h-10 px-3 rounded-xl border border-light-border text-xs" />
                    @error('sessionPassword') <p class="text-xs text-[#E05260] mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showLogoutOthersModal', false)" class="px-4 py-2 rounded-xl border border-light-border text-xs font-semibold">{{ __('ourtask.common.cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-xl btn-primary-gradient text-xs font-semibold">{{ __('ourtask.settings.logout_others_confirm') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- MODAL: Delete Account --}}
    @if($showDeleteAccountModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <form wire:submit="deleteAccount" class="w-full max-w-md rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border p-5 space-y-4 shadow-xl">
                <h3 class="font-headline text-base font-bold text-[#E05260]">{{ __('ourtask.settings.delete_account_btn') }}</h3>
                <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.settings.delete_account_desc') }}</p>
                <div>
                    <input type="password" wire:model="deletePassword" placeholder="{{ __('ourtask.settings.current_password') }}" class="w-full h-10 px-3 rounded-xl border border-light-border text-xs" />
                    @error('deletePassword') <p class="text-xs text-[#E05260] mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showDeleteAccountModal', false)" class="px-4 py-2 rounded-xl border border-light-border text-xs font-semibold">{{ __('ourtask.common.cancel') }}</button>
                    <button type="submit" class="px-4 py-2 rounded-full bg-red-600 text-white text-xs font-semibold">{{ __('ourtask.settings.delete_account_confirm') }}</button>
                </div>
            </form>
        </div>
    @endif

    {{-- MODAL: Pro Required --}}
    @if($showUpgradeModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="w-full max-w-sm rounded-2xl bg-light-surface dark:bg-dark-surface border border-light-border p-5 space-y-4 shadow-xl text-center">
                <h3 class="font-headline text-base font-bold">{{ __('ourtask.settings.billing.upgrade_cta') }}</h3>
                <p class="text-xs text-light-on-surface-muted">{{ __('ourtask.reports.pro_required') }}</p>
                <div class="flex justify-center gap-2">
                    <button type="button" wire:click="$set('showUpgradeModal', false)" class="px-4 py-2 rounded-xl border border-light-border text-xs font-semibold">{{ __('ourtask.common.cancel') }}</button>
                    <button type="button" wire:click="setTab('billing'); $set('showUpgradeModal', false)" class="px-4 py-2 rounded-xl btn-primary-gradient text-xs font-semibold">{{ __('ourtask.settings.billing.upgrade_cta') }}</button>
                </div>
            </div>
        </div>
    @endif
</div>
