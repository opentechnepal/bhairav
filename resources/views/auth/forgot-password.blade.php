<x-guest-layout>
    <header class="mb-6 text-center lg:text-left">
        <h2 class="text-xl lg:text-2xl auth-heading">{{ __('Reset your password') }}</h2>
        <p class="mt-2 auth-subheading">
            {{ __('Forgot your password? Enter your email and we will send you a link to choose a new one.') }}
        </p>
    </header>

    <x-auth-session-status class="mb-4 auth-session-status" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="input-field block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2 auth-error" />
        </div>

        <x-primary-button class="auth-submit w-full justify-center rounded-[10px] h-11 text-sm font-semibold">
            {{ __('Email Password Reset Link') }}
        </x-primary-button>
    </form>
</x-guest-layout>
