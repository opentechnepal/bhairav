<x-guest-layout>
    <header class="mb-6 hidden lg:block">
        <h2 class="text-2xl auth-heading">{{ __('Welcome back') }}</h2>
        <p class="mt-1 auth-subheading">{{ __('Sign in to track orders and checkout faster.') }}</p>
    </header>

    <header class="mb-6 lg:hidden text-center">
        <h2 class="text-xl auth-heading">{{ __('Sign in') }}</h2>
    </header>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @include('auth.partials.google-button')

    @include('auth.partials.divider')

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="input-field block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2 auth-error" />
            @if ($errors->has('email') && str_contains($errors->first('email'), 'Too many login attempts'))
                <div
                    id="lockout-timer"
                    hx-get="{{ route('login.lockout', ['email' => old('email')]) }}"
                    hx-trigger="load, every 1s"
                    hx-swap="innerHTML"
                >
                    @include('auth.partials.lockout-countdown', ['seconds' => 0])
                </div>
            @endif
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="input-field block mt-1 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2 auth-error" />
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="auth-checkbox" name="remember">
                <span class="ms-2 text-sm auth-subheading">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm text-shop-primary hover:underline" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <x-primary-button class="auth-submit w-full justify-center rounded-[10px] h-11 text-sm font-semibold mt-2">
            {{ __('Log in') }}
        </x-primary-button>
    </form>
</x-guest-layout>
