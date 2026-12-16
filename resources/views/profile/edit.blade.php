<x-app-layout>
    @php
        $requestedTab = request()->query('tab');
        $allowedTabs = ['account', 'preferences', 'security', 'billing', 'about'];

        if (is_string($requestedTab) && in_array($requestedTab, $allowedTabs, true)) {
            $initialTab = $requestedTab;
        } elseif ($errors->updatePassword->isNotEmpty() || $errors->userDeletion->isNotEmpty()) {
            $initialTab = 'security';
        } elseif (session('status') === 'preferences-updated') {
            $initialTab = 'preferences';
        } else {
            $initialTab = 'account';
        }

        $isPro = $user->isPro();
    @endphp

    <div
        x-data="{
            activeTab: @js($initialTab),
            billingCycle: 'yearly',
            showCheckoutModal: false,
            paymentMethod: 'qris',
            methodLabels: {
                qris: 'QRIS',
                bank_transfer: 'Transfer Bank',
                ewallet: 'E-Wallet'
            },
            submitDemoCheckout() {
                const label = this.methodLabels[this.paymentMethod] || this.paymentMethod;
                const template = @js(__('ourtask.settings.billing.checkout_success_toast', ['method' => ':method']));
                this.showCheckoutModal = false;
                $dispatch('notify', {
                    type: 'success',
                    message: template.replace(':method', label)
                });
            }
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6"
    >
        {{-- Page Header --}}
        <header class="flex items-start gap-3.5">
            <span class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#7655D9] to-[#8C68F2] text-white flex items-center justify-center shadow-sm shadow-[#7655D9]/25 shrink-0">
                <x-icon name="settings" class="w-6 h-6" />
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[var(--text-primary)]">
                    {{ __('ourtask.settings.title') }}
                </h1>
                <p class="text-sm text-[var(--text-secondary)] mt-0.5">
                    {{ __('ourtask.settings.subtitle') }}
                </p>
            </div>
        </header>

        {{-- 2-Column Settings Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Sub-Navigation --}}
            <aside class="lg:col-span-3 bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-3 shadow-xs space-y-1">
                @php
                    $settingsTabs = [
                        ['key' => 'account', 'label' => __('ourtask.settings.tabs.account'), 'icon' => 'person'],
                        ['key' => 'preferences', 'label' => __('ourtask.settings.tabs.preferences'), 'icon' => 'palette'],
                        ['key' => 'security', 'label' => __('ourtask.settings.tabs.security'), 'icon' => 'shield'],
                        ['key' => 'billing', 'label' => __('ourtask.settings.tabs.billing'), 'icon' => 'workspace_premium'],
                        ['key' => 'about', 'label' => __('ourtask.settings.tabs.about'), 'icon' => 'info'],
                    ];
                @endphp

                @foreach ($settingsTabs as $sTab)
                    <button
                        type="button"
                        @click="activeTab = '{{ $sTab['key'] }}'"
                        :class="activeTab === '{{ $sTab['key'] }}'
                            ? 'bg-[#EDE7FF] text-[#7655D9] dark:bg-[#2A2247] dark:text-[#D4C5FF] font-semibold'
                            : 'text-[var(--text-secondary)] hover:bg-[var(--surface-secondary)] hover:text-[var(--text-primary)]'"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm text-left transition"
                    >
                        <x-icon :name="$sTab['icon']" class="w-5 h-5 shrink-0" />
                        <span class="truncate">{{ $sTab['label'] }}</span>
                    </button>
                @endforeach
            </aside>

            {{-- Right Content Panels --}}
            <div class="lg:col-span-9 space-y-6">
                {{-- Tab 1: Account & Profile --}}
                <section x-show="activeTab === 'account'" x-cloak class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-6 sm:p-8 shadow-xs">
                    <div class="max-w-xl">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </section>

                {{-- Tab 2: Preferences & Display --}}
                <section x-show="activeTab === 'preferences'" x-cloak class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-6 sm:p-8 shadow-xs">
                    <div class="max-w-xl">
                        <header>
                            <h2 class="text-lg font-bold text-[var(--text-primary)]">
                                {{ __('ourtask.preferences.title') }}
                            </h2>
                            <p class="mt-1 text-sm text-[var(--text-secondary)]">
                                {{ __('ourtask.preferences.description') }}
                            </p>
                        </header>

                        <form method="post" action="{{ route('profile.preferences.update') }}" class="mt-6 space-y-5">
                            @csrf
                            @method('patch')

                            <div>
                                <x-input-label for="locale" :value="__('ourtask.preferences.locale')" />
                                <select id="locale" name="locale" class="mt-1 block w-full rounded-xl border-[var(--border)] bg-[var(--surface)] text-[var(--text-primary)] focus:border-[#7655D9] focus:ring-[#7655D9] shadow-xs text-sm">
                                    <option value="id" @selected(old('locale', $user->locale->value) === 'id')>Bahasa Indonesia (id)</option>
                                    <option value="en" @selected(old('locale', $user->locale->value) === 'en')>English (en)</option>
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('locale')" />
                            </div>

                            <div>
                                <x-input-label for="theme" :value="__('ourtask.preferences.theme')" />
                                <select id="theme" name="theme" class="mt-1 block w-full rounded-xl border-[var(--border)] bg-[var(--surface)] text-[var(--text-primary)] focus:border-[#7655D9] focus:ring-[#7655D9] shadow-xs text-sm">
                                    <option value="system" @selected(old('theme', $user->theme->value) === 'system')>System</option>
                                    <option value="light" @selected(old('theme', $user->theme->value) === 'light')>Light</option>
                                    <option value="dark" @selected(old('theme', $user->theme->value) === 'dark')>Dark</option>
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('theme')" />
                            </div>

                            <div>
                                <x-input-label for="timezone" :value="__('ourtask.preferences.timezone')" />
                                <x-text-input id="timezone" name="timezone" type="text" class="mt-1 block w-full rounded-xl" :value="old('timezone', $user->timezone)" required />
                                <x-input-error class="mt-2" :messages="$errors->get('timezone')" />
                            </div>

                            <div class="flex items-center gap-4 pt-1">
                                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition">
                                    <x-icon name="check" class="w-4 h-4" />
                                    {{ __('ourtask.preferences.save') }}
                                </button>

                                @if (session('status') === 'preferences-updated')
                                    <p
                                        x-data="{ show: true }"
                                        x-show="show"
                                        x-transition
                                        x-init="setTimeout(() => show = false, 2500)"
                                        class="text-sm font-medium text-[#25B987]"
                                    >{{ __('ourtask.preferences.saved') }}</p>
                                @endif
                            </div>
                        </form>
                    </div>
                </section>

                {{-- Tab 3: Security & Privacy --}}
                <div x-show="activeTab === 'security'" x-cloak class="space-y-6">
                    <section class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-6 sm:p-8 shadow-xs">
                        <div class="max-w-xl">
                            @include('profile.partials.update-password-form')
                        </div>
                    </section>

                    <section class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-6 sm:p-8 shadow-xs">
                        <div class="max-w-xl">
                            @include('profile.partials.delete-user-form')
                        </div>
                    </section>
                </div>

                {{-- Tab 4: Billing & Subscription --}}
                <div x-show="activeTab === 'billing'" x-cloak class="space-y-6">
                    {{-- Current Plan Status Card --}}
                    <section class="rounded-2xl border border-[#D4C5FF] dark:border-[#5033A9] bg-gradient-to-br from-[#F5F2FF] via-[#FFFFFF] to-[#EDE7FF] dark:from-[#2A2247] dark:via-[#242238] dark:to-[#1E1B33] p-6 shadow-xs space-y-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="flex items-start gap-3.5">
                                <span class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#7655D9] to-[#8C68F2] text-white flex items-center justify-center shadow-sm shadow-[#7655D9]/25 shrink-0">
                                    <x-icon name="workspace_premium" class="w-6 h-6" />
                                </span>
                                <div>
                                    <span class="text-xs font-semibold uppercase tracking-wider text-[#6242C4] dark:text-[#B69BFF]">
                                        {{ __('ourtask.settings.billing.current_plan_label') }}
                                    </span>
                                    <div class="flex items-center gap-2.5 mt-0.5">
                                        <h2 class="text-xl font-bold text-[var(--text-primary)]">
                                            {{ $isPro ? __('ourtask.settings.billing.pro_plan') : __('ourtask.settings.billing.free_plan') }}
                                        </h2>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $isPro ? 'bg-[#EDFCF5] text-[#117353] dark:bg-[#104A39]/60 dark:text-[#75DDB4]' : 'bg-[#EDE7FF] text-[#6242C4] dark:bg-[#38354D] dark:text-[#D4C5FF]' }}">
                                            {{ __('ourtask.settings.billing.active_badge') }}
                                        </span>
                                    </div>
                                    @if ($isPro)
                                        <p class="text-xs text-[var(--text-secondary)] mt-1">
                                            {{ __('ourtask.settings.billing.active_pro_note') }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            @if (! $isPro)
                                <button
                                    type="button"
                                    @click="showCheckoutModal = true"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition"
                                >
                                    <x-icon name="auto_awesome" class="w-4 h-4" />
                                    {{ __('ourtask.settings.billing.upgrade_cta') }}
                                </button>
                            @endif
                        </div>

                        {{-- Active Quotas --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="bg-[var(--surface)]/90 border border-[var(--border)] rounded-xl p-3.5">
                                <span class="text-xs text-[var(--text-secondary)] block">{{ __('ourtask.settings.billing.quota_projects') }}</span>
                                <span class="text-base font-bold text-[var(--text-primary)] mt-1 block">
                                    {{ $isPro ? __('ourtask.settings.billing.unlimited') : '3' }}
                                </span>
                            </div>
                            <div class="bg-[var(--surface)]/90 border border-[var(--border)] rounded-xl p-3.5">
                                <span class="text-xs text-[var(--text-secondary)] block">{{ __('ourtask.settings.billing.quota_habits') }}</span>
                                <span class="text-base font-bold text-[var(--text-primary)] mt-1 block">
                                    {{ $isPro ? __('ourtask.settings.billing.unlimited') : '3' }}
                                </span>
                            </div>
                            <div class="bg-[var(--surface)]/90 border border-[var(--border)] rounded-xl p-3.5">
                                <span class="text-xs text-[var(--text-secondary)] block">{{ __('ourtask.settings.billing.quota_ai') }}</span>
                                <span class="text-base font-bold text-[var(--text-primary)] mt-1 block">
                                    {{ $isPro ? '50' : '5' }}
                                </span>
                            </div>
                        </div>
                    </section>

                    {{-- Billing Cycle Selector Card --}}
                    <section class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-6 shadow-xs space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-[var(--text-primary)]">
                                {{ __('ourtask.settings.billing.billing_cycle_title') }}
                            </h2>

                            <div class="inline-flex items-center p-1 rounded-xl bg-[var(--surface-secondary)] border border-[var(--border)]">
                                <button
                                    type="button"
                                    @click="billingCycle = 'monthly'"
                                    :class="billingCycle === 'monthly' ? 'bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-xs' : 'text-[var(--text-secondary)]'"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition"
                                >
                                    {{ __('ourtask.settings.billing.monthly') }}
                                </button>
                                <button
                                    type="button"
                                    @click="billingCycle = 'yearly'"
                                    :class="billingCycle === 'yearly' ? 'bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-xs' : 'text-[var(--text-secondary)]'"
                                    class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1.5"
                                >
                                    <span>{{ __('ourtask.settings.billing.yearly') }}</span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#EDFCF5] text-[#117353]">
                                        {{ __('ourtask.settings.billing.save_badge') }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- Monthly Card --}}
                            <div
                                @click="billingCycle = 'monthly'"
                                :class="billingCycle === 'monthly' ? 'border-[#7655D9] bg-[#F5F2FF]/60 dark:bg-[#2A2247]/60 ring-1 ring-[#7655D9]' : 'border-[var(--border)]'"
                                class="rounded-2xl border p-5 cursor-pointer transition space-y-3"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-bold text-[var(--text-primary)]">{{ __('ourtask.settings.billing.monthly') }}</span>
                                    <span x-show="billingCycle === 'monthly'" class="text-[#7655D9]">
                                        <x-icon name="check_circle" class="w-5 h-5" />
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-2xl font-extrabold text-[var(--text-primary)] tabular-nums">{{ __('ourtask.settings.billing.monthly_price') }}</span>
                                    <span class="text-xs text-[var(--text-secondary)]">{{ __('ourtask.settings.billing.per_month') }}</span>
                                </div>
                            </div>

                            {{-- Yearly Card --}}
                            <div
                                @click="billingCycle = 'yearly'"
                                :class="billingCycle === 'yearly' ? 'border-[#7655D9] bg-[#F5F2FF]/60 dark:bg-[#2A2247]/60 ring-1 ring-[#7655D9]' : 'border-[var(--border)]'"
                                class="rounded-2xl border p-5 cursor-pointer transition space-y-3"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-[var(--text-primary)]">{{ __('ourtask.settings.billing.yearly') }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#EDFCF5] text-[#117353] dark:bg-[#104A39]/60 dark:text-[#75DDB4]">
                                            {{ __('ourtask.settings.billing.save_amount') }}
                                        </span>
                                    </div>
                                    <span x-show="billingCycle === 'yearly'" class="text-[#7655D9]">
                                        <x-icon name="check_circle" class="w-5 h-5" />
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-2xl font-extrabold text-[var(--text-primary)] tabular-nums">{{ __('ourtask.settings.billing.yearly_price') }}</span>
                                    <span class="text-xs text-[var(--text-secondary)]">{{ __('ourtask.settings.billing.per_year') }}</span>
                                </div>
                            </div>
                        </div>

                        @if (! $isPro)
                            <div class="flex justify-end">
                                <button
                                    type="button"
                                    @click="showCheckoutModal = true"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition"
                                >
                                    <x-icon name="bolt" class="w-4 h-4" />
                                    {{ __('ourtask.settings.billing.upgrade_cta') }}
                                </button>
                            </div>
                        @endif
                    </section>

                    {{-- Feature Comparison Matrix (3 columns) --}}
                    <section class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-6 shadow-xs space-y-4">
                        <h2 class="text-base font-bold text-[var(--text-primary)]">
                            {{ __('ourtask.settings.billing.comparison_title') }}
                        </h2>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="border-b border-[var(--border)] text-xs font-bold uppercase tracking-wider text-[var(--text-secondary)]">
                                        <th class="py-3 pr-4">{{ __('ourtask.settings.billing.feature_col') }}</th>
                                        <th class="py-3 px-4">{{ __('ourtask.settings.billing.free_col') }}</th>
                                        <th class="py-3 pl-4 text-[#7655D9] dark:text-[#B69BFF]">{{ __('ourtask.settings.billing.pro_col') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[var(--border)] text-xs sm:text-sm">
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-[var(--text-primary)]">{{ __('ourtask.settings.billing.row_projects') }}</td>
                                        <td class="py-3 px-4 text-[var(--text-secondary)]">{{ __('ourtask.settings.billing.row_projects_free') }}</td>
                                        <td class="py-3 pl-4 font-semibold text-[#25B987]">{{ __('ourtask.settings.billing.unlimited') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-[var(--text-primary)]">{{ __('ourtask.settings.billing.row_habits') }}</td>
                                        <td class="py-3 px-4 text-[var(--text-secondary)]">{{ __('ourtask.settings.billing.row_habits_free') }}</td>
                                        <td class="py-3 pl-4 font-semibold text-[#25B987]">{{ __('ourtask.settings.billing.unlimited') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-[var(--text-primary)]">{{ __('ourtask.settings.billing.row_ai') }}</td>
                                        <td class="py-3 px-4 text-[var(--text-secondary)]">{{ __('ourtask.settings.billing.row_ai_free') }}</td>
                                        <td class="py-3 pl-4 font-semibold text-[#7655D9] dark:text-[#B69BFF]">{{ __('ourtask.settings.billing.row_ai_pro') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-[var(--text-primary)]">{{ __('ourtask.settings.billing.row_insights') }}</td>
                                        <td class="py-3 px-4 text-[var(--text-secondary)]">{{ __('ourtask.settings.billing.limited') }}</td>
                                        <td class="py-3 pl-4 font-semibold text-[#25B987] inline-flex items-center gap-1.5">
                                            <x-icon name="check_circle" class="w-4 h-4 text-[#25B987]" />
                                            {{ __('ourtask.settings.billing.included') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-[var(--text-primary)]">{{ __('ourtask.settings.billing.row_support') }}</td>
                                        <td class="py-3 px-4 text-[var(--text-secondary)]">-</td>
                                        <td class="py-3 pl-4 font-semibold text-[#25B987] inline-flex items-center gap-1.5">
                                            <x-icon name="check_circle" class="w-4 h-4 text-[#25B987]" />
                                            {{ __('ourtask.settings.billing.included') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                {{-- Tab 5: About OurTask --}}
                <section x-show="activeTab === 'about'" x-cloak class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-6 sm:p-8 shadow-xs space-y-5">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-[#EDE7FF] dark:bg-[#2A2247] text-[#7655D9] dark:text-[#B69BFF] flex items-center justify-center">
                            <x-icon name="info" class="w-5 h-5" />
                        </span>
                        <h2 class="text-lg font-bold text-[var(--text-primary)]">
                            {{ __('ourtask.settings.about.title') }}
                        </h2>
                    </div>

                    <p class="text-sm text-[var(--text-secondary)] leading-relaxed">
                        {{ __('ourtask.settings.about.description') }}
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div class="rounded-xl bg-[var(--surface-secondary)]/60 border border-[var(--border)] p-4">
                            <span class="text-xs font-semibold text-[var(--text-secondary)] block">{{ __('ourtask.settings.about.version_label') }}</span>
                            <span class="text-sm font-bold text-[var(--text-primary)] mt-1 block">{{ __('ourtask.settings.about.version_value') }}</span>
                        </div>
                        <div class="rounded-xl bg-[var(--surface-secondary)]/60 border border-[var(--border)] p-4">
                            <span class="text-xs font-semibold text-[var(--text-secondary)] block">{{ __('ourtask.settings.about.privacy_label') }}</span>
                            <span class="text-xs text-[var(--text-primary)] mt-1 block leading-relaxed">{{ __('ourtask.settings.about.privacy_value') }}</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        {{-- Xendit Demo Checkout Modal --}}
        <div
            x-show="showCheckoutModal"
            x-transition.opacity
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
            style="display: none;"
        >
            <div @click.away="showCheckoutModal = false" class="bg-[var(--surface)] border border-[var(--border)] rounded-2xl max-w-md w-full p-6 shadow-xl space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#7655D9] to-[#8C68F2] text-white flex items-center justify-center shrink-0">
                            <x-icon name="workspace_premium" class="w-5 h-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-[var(--text-primary)]">{{ __('ourtask.settings.billing.checkout_title') }}</h3>
                            <p class="text-xs text-[var(--text-secondary)]">{{ __('ourtask.settings.billing.checkout_subtitle') }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showCheckoutModal = false" class="p-1.5 rounded-lg text-[var(--text-secondary)] hover:bg-[var(--surface-secondary)]">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>

                {{-- Selected Cycle Summary --}}
                <div class="rounded-xl bg-[#F5F2FF] dark:bg-[#2A2247] border border-[#D4C5FF] dark:border-[#5033A9] p-3.5 flex items-center justify-between text-sm">
                    <span class="font-semibold text-[#5033A9] dark:text-[#D4C5FF]" x-text="billingCycle === 'yearly' ? @js(__('ourtask.settings.billing.pro_plan') . ' (' . __('ourtask.settings.billing.yearly') . ')') : @js(__('ourtask.settings.billing.pro_plan') . ' (' . __('ourtask.settings.billing.monthly') . ')')"></span>
                    <span class="font-extrabold text-[#7655D9] dark:text-[#D4C5FF]" x-text="billingCycle === 'yearly' ? @js(__('ourtask.settings.billing.yearly_price')) : @js(__('ourtask.settings.billing.monthly_price'))"></span>
                </div>

                {{-- Payment Methods --}}
                <div class="space-y-2.5">
                    <span class="text-xs font-bold uppercase tracking-wider text-[var(--text-secondary)] block">
                        {{ __('ourtask.settings.billing.payment_method_label') }}
                    </span>

                    @foreach ([
                        ['key' => 'qris', 'label' => __('ourtask.settings.billing.qris')],
                        ['key' => 'bank_transfer', 'label' => __('ourtask.settings.billing.bank_transfer')],
                        ['key' => 'ewallet', 'label' => __('ourtask.settings.billing.ewallet')],
                    ] as $pm)
                        <label
                            @click="paymentMethod = '{{ $pm['key'] }}'"
                            :class="paymentMethod === '{{ $pm['key'] }}' ? 'border-[#7655D9] bg-[#F5F2FF]/60 dark:bg-[#2A2247]/60' : 'border-[var(--border)]'"
                            class="flex items-center justify-between gap-3 p-3 rounded-xl border cursor-pointer transition"
                        >
                            <span class="text-xs font-semibold text-[var(--text-primary)]">{{ $pm['label'] }}</span>
                            <input type="radio" name="demo_payment_method" value="{{ $pm['key'] }}" x-model="paymentMethod" class="text-[#7655D9] focus:ring-[#7655D9]">
                        </label>
                    @endforeach
                </div>

                <p class="text-xs text-[var(--text-secondary)] bg-[var(--surface-secondary)]/70 rounded-xl p-3 leading-relaxed">
                    {{ __('ourtask.settings.billing.xendit_notice') }}
                </p>

                <div class="flex items-center justify-end gap-2.5 pt-1">
                    <button type="button" @click="showCheckoutModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-[var(--border)] text-[var(--text-secondary)] hover:text-[var(--text-primary)]">
                        {{ __('ourtask.actions.cancel') }}
                    </button>
                    <button
                        type="button"
                        @click="submitDemoCheckout()"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-[#7655D9] to-[#8C68F2] text-white shadow-sm shadow-[#7655D9]/25 hover:opacity-95 transition"
                    >
                        {{ __('ourtask.settings.billing.confirm_checkout') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
