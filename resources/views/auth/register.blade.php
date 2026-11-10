<x-guest-layout>
    <header class="mb-6 hidden lg:block">
        <h2 class="text-2xl auth-heading">{{ __('Create your account') }}</h2>
        <p class="mt-1 auth-subheading">{{ __('Join us to save your cart and track deliveries.') }}</p>
    </header>

    <header class="mb-6 lg:hidden text-center">
        <h2 class="text-xl auth-heading">{{ __('Sign up') }}</h2>
    </header>

    @include('auth.partials.google-button')

    @include('auth.partials.divider')

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="input-field block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2 auth-error" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="input-field block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2 auth-error" />
        </div>

        <div>
            <x-input-label for="phone" :value="__('Phone')" />
            <x-text-input id="phone" class="input-field block mt-1 w-full" type="tel" name="phone" :value="old('phone')" pattern="98[0-9]{8}" placeholder="98xxxxxxxx" autocomplete="tel" required />
            <p class="mt-1 text-xs auth-subheading">{{ __('Nepal mobile number — we use this to contact you about orders.') }}</p>
            <x-input-error :messages="$errors->get('phone')" class="mt-2 auth-error" />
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

        <x-primary-button class="auth-submit w-full justify-center rounded-[10px] h-11 text-sm font-semibold mt-2">
            {{ __('Create account') }}
        </x-primary-button>
    </form>
</x-guest-layout>
