<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-ink-dark leading-tight">
            {{ __('ourtask.nav.profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white dark:bg-[#1E1C2E] border border-gray-200 dark:border-white/10 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-[#1E1C2E] border border-gray-200 dark:border-white/10 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <section>
                        <header>
                            <h2 class="text-lg font-medium text-gray-900 dark:text-ink-dark">
                                {{ __('ourtask.preferences.title') }}
                            </h2>

                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                {{ __('ourtask.preferences.description') }}
                            </p>
                        </header>

                        <form method="post" action="{{ route('profile.preferences.update') }}" class="mt-6 space-y-6">
                            @csrf
                            @method('patch')

                            <div>
                                <x-input-label for="locale" :value="__('ourtask.preferences.locale')" />
                                <select id="locale" name="locale" class="mt-1 block w-full rounded-md border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary shadow-sm text-sm">
                                    <option value="id" @selected(old('locale', $user->locale->value) === 'id')>Bahasa Indonesia (id)</option>
                                    <option value="en" @selected(old('locale', $user->locale->value) === 'en')>English (en)</option>
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('locale')" />
                            </div>

                            <div>
                                <x-input-label for="theme" :value="__('ourtask.preferences.theme')" />
                                <select id="theme" name="theme" class="mt-1 block w-full rounded-md border-gray-300 dark:border-white/15 dark:bg-[#12111A] dark:text-ink-dark focus:border-primary focus:ring-primary shadow-sm text-sm">
                                    <option value="system" @selected(old('theme', $user->theme->value) === 'system')>System</option>
                                    <option value="light" @selected(old('theme', $user->theme->value) === 'light')>Light</option>
                                    <option value="dark" @selected(old('theme', $user->theme->value) === 'dark')>Dark</option>
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('theme')" />
                            </div>

                            <div>
                                <x-input-label for="timezone" :value="__('ourtask.preferences.timezone')" />
                                <x-text-input id="timezone" name="timezone" type="text" class="mt-1 block w-full" :value="old('timezone', $user->timezone)" required />
                                <x-input-error class="mt-2" :messages="$errors->get('timezone')" />
                            </div>

                            <div class="flex items-center gap-4">
                                <x-primary-button>{{ __('ourtask.preferences.save') }}</x-primary-button>

                                @if (session('status') === 'preferences-updated')
                                    <p
                                        x-data="{ show: true }"
                                        x-show="show"
                                        x-transition
                                        x-init="setTimeout(() => show = false, 2000)"
                                        class="text-sm text-gray-600 dark:text-gray-400"
                                    >{{ __('ourtask.preferences.saved') }}</p>
                                @endif
                            </div>
                        </form>
                    </section>
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-[#1E1C2E] border border-gray-200 dark:border-white/10 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white dark:bg-[#1E1C2E] border border-gray-200 dark:border-white/10 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
