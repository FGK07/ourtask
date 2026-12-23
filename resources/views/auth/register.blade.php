<x-guest-layout>
    <x-slot:header>
        <header class="flex flex-col items-center text-center">
            <div class="inline-flex items-center gap-2.5">
                {{-- OurTask checkmark logo from the Stitch design --}}
                <svg class="w-9 h-8 shrink-0" viewBox="0 0 38 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M12.8 25.6C11.7 26.7 9.9 26.7 8.8 25.6L2.4 19.2C1.3 18.1 1.3 16.3 2.4 15.2C3.5 14.1 5.3 14.1 6.4 15.2L10.8 19.6L25.2 5.2C26.3 4.1 28.1 4.1 29.2 5.2C30.3 6.3 30.3 8.1 29.2 9.2L12.8 25.6Z" fill="#7655D9"></path>
                    <path d="M17.2 26.2C16.2 27.2 14.6 27.2 13.6 26.2C12.6 25.2 12.6 23.6 13.6 22.6L26.2 10C27.2 9 28.8 9 29.8 10C30.8 11 30.8 12.6 29.8 13.6L17.2 26.2Z" fill="#75DDB4" fill-opacity="0.85"></path>
                </svg>
                <span class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface">
                    {{ __('ourtask.app_name') }}
                </span>
            </div>

            <p class="mt-1.5 text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
                {{ __('ourtask.auth.login_tagline') }}
            </p>

            <h1 class="mt-6 font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">
                {{ __('ourtask.auth.register_title') }}
            </h1>

            <p class="mt-2 max-w-[330px] text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
                {{ __('ourtask.auth.register_subtitle') }}
            </p>
        </header>
    </x-slot:header>

    @if ($errors->any() && ! $errors->hasAny(['name', 'email', 'password', 'password_confirmation']))
        <div role="alert" class="mb-5 rounded-xl border border-danger-text/30 bg-danger-bg px-3.5 py-2.5 text-body-sm text-danger-text">
            <p class="font-semibold">{{ __('ourtask.auth.error_summary_title') }}</p>
            <ul class="mt-1 list-disc space-y-0.5 ps-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-5" x-data="{ showPassword: false, showPasswordConfirmation: false }" novalidate>
        @csrf

        <!-- Name -->
        <div>
            <label for="name" class="block text-label-lg text-light-on-surface dark:text-dark-on-surface mb-2">
                {{ __('ourtask.auth.name_label') }}
            </label>

            <div @class([
                'auth-input-shell flex items-center gap-3 h-12 px-4 rounded-xl bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border',
                'is-invalid' => $errors->has('name'),
            ])>
                <svg class="w-4 h-4 shrink-0 text-light-on-surface-muted dark:text-dark-on-surface-muted" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5z"></path>
                </svg>

                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                       placeholder="{{ __('ourtask.auth.name_placeholder') }}"
                       aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                       @if ($errors->has('name')) aria-describedby="name-error" @endif
                       class="w-full border-0 bg-transparent p-0 text-body-md text-light-on-surface placeholder-light-on-surface-muted focus:border-0 focus:outline-none focus:ring-0 dark:text-dark-on-surface dark:placeholder-dark-on-surface-muted">
            </div>

            @error('name')
                <p id="name-error" role="alert" class="mt-2 text-body-sm text-danger-text">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-label-lg text-light-on-surface dark:text-dark-on-surface mb-2">
                {{ __('ourtask.auth.email_label') }}
            </label>

            <div @class([
                'auth-input-shell flex items-center gap-3 h-12 px-4 rounded-xl bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border',
                'is-invalid' => $errors->has('email'),
            ])>
                <svg class="w-4 h-4 shrink-0 text-light-on-surface-muted dark:text-dark-on-surface-muted" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2zm8 7.5L4.8 6.8A1 1 0 0 0 4 7.7v.1l7.45 4.84c.34.22.76.22 1.1 0L20 7.8v-.1a1 1 0 0 0-.8-.9L12 11.5z"></path>
                </svg>

                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                       placeholder="{{ __('ourtask.auth.email_placeholder') }}"
                       aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                       @if ($errors->has('email')) aria-describedby="email-error" @endif
                       class="w-full border-0 bg-transparent p-0 text-body-md text-light-on-surface placeholder-light-on-surface-muted focus:border-0 focus:outline-none focus:ring-0 dark:text-dark-on-surface dark:placeholder-dark-on-surface-muted">
            </div>

            @error('email')
                <p id="email-error" role="alert" class="mt-2 text-body-sm text-danger-text">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block text-label-lg text-light-on-surface dark:text-dark-on-surface mb-2">
                {{ __('ourtask.auth.password_label') }}
            </label>

            <div @class([
                'auth-input-shell flex items-center gap-3 h-12 px-4 rounded-xl bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border',
                'is-invalid' => $errors->has('password'),
            ])>
                <svg class="w-4 h-4 shrink-0 text-light-on-surface-muted dark:text-dark-on-surface-muted" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2zm-7-2a2 2 0 1 1 4 0v2h-4V7zm3 8.73V17a1 1 0 1 1-2 0v-1.27a1.75 1.75 0 1 1 2 0z"></path>
                </svg>

                <input id="password" type="password" name="password" required autocomplete="new-password"
                       x-bind:type="showPassword ? 'text' : 'password'"
                       placeholder="{{ __('ourtask.auth.password_placeholder') }}"
                       aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                       @if ($errors->has('password')) aria-describedby="password-error" @endif
                       class="w-full border-0 bg-transparent p-0 text-body-md text-light-on-surface placeholder-light-on-surface-muted focus:border-0 focus:outline-none focus:ring-0 dark:text-dark-on-surface dark:placeholder-dark-on-surface-muted">

                <button type="button" @click="showPassword = !showPassword"
                        x-bind:aria-label="showPassword ? '{{ __('ourtask.auth.hide_password') }}' : '{{ __('ourtask.auth.show_password') }}'"
                        aria-label="{{ __('ourtask.auth.show_password') }}"
                        class="p-1.5 rounded-md text-light-on-surface-muted transition-colors hover:text-light-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring dark:text-dark-on-surface-muted dark:hover:text-dark-on-surface">
                    <svg x-show="! showPassword" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 5C6.5 5 2.04 8.39.46 12c1.58 3.61 6.04 7 11.54 7s9.96-3.39 11.54-7C21.96 8.39 17.5 5 12 5zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9zm0-7a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z"></path>
                    </svg>
                    <svg x-show="showPassword" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l2.33 2.33C2.57 7.12 1.15 9.43.46 12c1.58 3.61 6.04 7 11.54 7 2.24 0 4.35-.56 6.18-1.52l2.54 2.54a.75.75 0 1 0 1.06-1.06L3.28 2.22zM12 16.5a4.5 4.5 0 0 1-4.38-5.53l1.73 1.73a2.5 2.5 0 0 0 2.95 2.95l1.73 1.73c-.63.33-1.31.12-2.03.12zm4.39-3.44-4.45-4.45a4.5 4.5 0 0 1 4.45 4.45zM12 5c-1.54 0-3.02.27-4.38.76l1.64 1.64A9.8 9.8 0 0 1 12 7c4.18 0 7.77 2.39 9.33 5a10.4 10.4 0 0 1-2.55 2.96l1.42 1.42C21.67 15.05 22.84 13.6 23.54 12 21.96 8.39 17.5 5 12 5z"></path>
                    </svg>
                </button>
            </div>

            @error('password')
                <p id="password-error" role="alert" class="mt-2 text-body-sm text-danger-text">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="password_confirmation" class="block text-label-lg text-light-on-surface dark:text-dark-on-surface mb-2">
                {{ __('ourtask.auth.confirm_password_label') }}
            </label>

            <div @class([
                'auth-input-shell flex items-center gap-3 h-12 px-4 rounded-xl bg-light-surface dark:bg-dark-surface-subtle border border-light-border dark:border-dark-border',
                'is-invalid' => $errors->has('password_confirmation'),
            ])>
                <svg class="w-4 h-4 shrink-0 text-light-on-surface-muted dark:text-dark-on-surface-muted" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2zm-7-2a2 2 0 1 1 4 0v2h-4V7zm3 8.73V17a1 1 0 1 1-2 0v-1.27a1.75 1.75 0 1 1 2 0z"></path>
                </svg>

                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                       x-bind:type="showPasswordConfirmation ? 'text' : 'password'"
                       placeholder="{{ __('ourtask.auth.confirm_password_placeholder') }}"
                       aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                       @if ($errors->has('password_confirmation')) aria-describedby="password-confirmation-error" @endif
                       class="w-full border-0 bg-transparent p-0 text-body-md text-light-on-surface placeholder-light-on-surface-muted focus:border-0 focus:outline-none focus:ring-0 dark:text-dark-on-surface dark:placeholder-dark-on-surface-muted">

                <button type="button" @click="showPasswordConfirmation = !showPasswordConfirmation"
                        x-bind:aria-label="showPasswordConfirmation ? '{{ __('ourtask.auth.hide_password') }}' : '{{ __('ourtask.auth.show_password') }}'"
                        aria-label="{{ __('ourtask.auth.show_password') }}"
                        class="p-1.5 rounded-md text-light-on-surface-muted transition-colors hover:text-light-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring dark:text-dark-on-surface-muted dark:hover:text-dark-on-surface">
                    <svg x-show="! showPasswordConfirmation" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 5C6.5 5 2.04 8.39.46 12c1.58 3.61 6.04 7 11.54 7s9.96-3.39 11.54-7C21.96 8.39 17.5 5 12 5zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9zm0-7a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z"></path>
                    </svg>
                    <svg x-show="showPasswordConfirmation" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l2.33 2.33C2.57 7.12 1.15 9.43.46 12c1.58 3.61 6.04 7 11.54 7 2.24 0 4.35-.56 6.18-1.52l2.54 2.54a.75.75 0 1 0 1.06-1.06L3.28 2.22zM12 16.5a4.5 4.5 0 0 1-4.38-5.53l1.73 1.73a2.5 2.5 0 0 0 2.95 2.95l1.73 1.73c-.63.33-1.31.12-2.03.12zm4.39-3.44-4.45-4.45a4.5 4.5 0 0 1 4.45 4.45zM12 5c-1.54 0-3.02.27-4.38.76l1.64 1.64A9.8 9.8 0 0 1 12 7c4.18 0 7.77 2.39 9.33 5a10.4 10.4 0 0 1-2.55 2.96l1.42 1.42C21.67 15.05 22.84 13.6 23.54 12 21.96 8.39 17.5 5 12 5z"></path>
                    </svg>
                </button>
            </div>

            @error('password_confirmation')
                <p id="password-confirmation-error" role="alert" class="mt-2 text-body-sm text-danger-text">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <!-- Submit -->
        <button type="submit" class="btn-primary-gradient inline-flex h-12 w-full items-center justify-center gap-2 rounded-2xl text-white transition-all duration-state-change focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
            <span class="text-title-md">{{ __('ourtask.auth.register_submit') }}</span>
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M13.293 5.293a1 1 0 0 1 1.414 0l6 6a1 1 0 0 1 0 1.414l-6 6a1 1 0 0 1-1.414-1.414L17.586 13H4a1 1 0 1 1 0-2h13.586l-4.293-4.293a1 1 0 0 1 0-1.414z"></path>
            </svg>
        </button>
    </form>

    <!-- Divider -->
    <div class="my-6 flex items-center gap-3.5">
        <div class="h-px flex-1 bg-light-border dark:bg-dark-border"></div>
        <span class="whitespace-nowrap text-body-sm text-light-on-surface-muted dark:text-dark-on-surface-muted">
            {{ __('ourtask.auth.or_continue_with') }}
        </span>
        <div class="h-px flex-1 bg-light-border dark:bg-dark-border"></div>
    </div>

    <!-- Google Login -->
    @if (Route::has('auth.google.redirect'))
        <a href="{{ route('auth.google.redirect') }}" class="auth-social-btn inline-flex h-12 w-full items-center justify-center gap-3 rounded-2xl border border-light-border bg-light-surface text-light-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring dark:border-dark-border dark:bg-dark-surface-subtle dark:text-dark-on-surface">
            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.45a5.52 5.52 0 0 1-2.39 3.62v3.01h3.87c2.26-2.08 3.56-5.15 3.56-8.66z"></path>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3.01c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A12 12 0 0 0 12 24z"></path>
                <path fill="#FBBC05" d="M5.28 14.28A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.28V6.62H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.38l4-3.1z"></path>
                <path fill="#EA4335" d="M12 4.77c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.62l4 3.1C6.23 6.88 8.88 4.77 12 4.77z"></path>
            </svg>
            <span class="text-label-lg">
                {{ __('ourtask.auth.continue_with_google') }}
            </span>
        </a>
    @endif

    <!-- Sign In Link -->
    <p class="mt-7 text-center text-body-md text-light-on-surface-muted dark:text-dark-on-surface-muted">
        {{ __('ourtask.auth.already_have_account') }}
        <a href="{{ route('login') }}" class="ms-1 text-label-lg text-brand-purple-dark transition-colors hover:text-brand-purple-hover dark:text-purple-300 dark:hover:text-purple-200">
            {{ __('ourtask.auth.sign_in') }}
        </a>
    </p>
</x-guest-layout>
