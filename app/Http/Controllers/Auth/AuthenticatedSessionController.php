<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request, CartService $cartService): RedirectResponse
    {
        $guestSessionId = $cartService->resolveGuestSessionId();

        $request->authenticate();

        $cartService->mergeGuestCart($request->user(), $guestSessionId);

        $request->session()->regenerate();

        return redirect()->intended(route('home', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function lockoutStatus(Request $request): View
    {
        $email = (string) $request->query('email', '');
        $key = Str::transliterate(Str::lower($email).'|'.$request->ip());
        $seconds = RateLimiter::tooManyAttempts($key, 5)
            ? RateLimiter::availableIn($key)
            : 0;

        return view('auth.partials.lockout-countdown', ['seconds' => $seconds]);
    }
}
