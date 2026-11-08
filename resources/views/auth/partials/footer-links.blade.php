<div class="auth-footer">
    @if (request()->routeIs('login'))
        <p>
            {{ __("Don't have an account?") }}
            <a href="{{ route('register') }}" class="font-medium text-shop-primary hover:underline">{{ __('Sign up') }}</a>
        </p>
    @elseif (request()->routeIs('register'))
        <p>
            {{ __('Already have an account?') }}
            <a href="{{ route('login') }}" class="font-medium text-shop-primary hover:underline">{{ __('Sign in') }}</a>
        </p>
    @elseif (request()->routeIs('password.request', 'password.reset'))
        <p>
            <a href="{{ route('login') }}" class="font-medium text-shop-primary hover:underline">{{ __('Back to sign in') }}</a>
        </p>
    @endif

    <p>
        <a href="{{ route('home') }}" class="auth-footer-link-muted">
            ← {{ __('Continue shopping') }}
        </a>
    </p>
</div>
