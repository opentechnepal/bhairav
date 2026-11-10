<x-guest-layout>
    <header class="mb-6 text-center lg:text-left">
        <h2 class="text-xl lg:text-2xl auth-heading">{{ __('Verify your email') }}</h2>
        <p class="mt-2 auth-subheading">
            {{ __('Thanks for signing up! Please verify your email using the link we sent. Did not receive it? We can send another.') }}
        </p>
    </header>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 auth-status-success">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="auth-submit rounded-[10px] h-11 px-5 text-sm font-semibold">
                {{ __('Resend Verification Email') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm auth-footer-link-muted">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
