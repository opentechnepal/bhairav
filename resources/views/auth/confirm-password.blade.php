<x-guest-layout>
    <header class="mb-6 text-center lg:text-left">
        <h2 class="text-xl lg:text-2xl auth-heading">{{ __('Confirm your password') }}</h2>
        <p class="mt-2 auth-subheading">
            {{ __('This is a secure area. Please confirm your password before continuing.') }}
        </p>
    </header>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="input-field block mt-1 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2 auth-error" />
        </div>

        <x-primary-button class="auth-submit w-full justify-center rounded-[10px] h-11 text-sm font-semibold">
            {{ __('Confirm') }}
        </x-primary-button>
    </form>
</x-guest-layout>
