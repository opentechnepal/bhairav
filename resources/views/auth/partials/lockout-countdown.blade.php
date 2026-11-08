@if ($seconds > 0)
    <p class="mt-2 text-sm auth-error" id="lockout-message">
        {{ __('Too many login attempts. Please try again in') }}
        <span id="lockout-seconds">{{ $seconds }}</span>
        {{ __('seconds.') }}
    </p>
@else
    <p class="mt-2 text-sm auth-session-status">
        {{ __('You can try logging in again now.') }}
    </p>
@endif
