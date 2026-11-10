<x-guest-layout>
    <header class="mb-6 text-center lg:text-left">
        <h2 class="text-xl lg:text-2xl auth-heading">{{ __('Choose a new password') }}</h2>
        <p class="mt-2 auth-subheading">{{ __('Enter your email and a secure new password below.') }}</p>
    </header>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="input-field block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2 auth-error" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="input-field block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2 auth-error" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" class="input-field block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2 auth-error" />
        </div>

        <x-primary-button class="auth-submit w-full justify-center rounded-[10px] h-11 text-sm font-semibold">
            {{ __('Reset Password') }}
        </x-primary-button>
    </form>
</x-guest-layout>
