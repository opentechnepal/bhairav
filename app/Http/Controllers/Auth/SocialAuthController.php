<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SocialAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use RuntimeException;
use Throwable;

class SocialAuthController extends Controller
{
    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(SocialAuthService $socialAuthService): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google sign-in was cancelled or failed. Please try again.',
            ]);
        }

        try {
            $user = $socialAuthService->findOrCreateFromGoogle([
                'google_id' => $googleUser->getId(),
                'email' => $googleUser->getEmail(),
                'name' => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Google User',
                'avatar' => $googleUser->getAvatar(),
                'email_verified' => true,
            ]);
        } catch (RuntimeException $exception) {
            return redirect()->route('login')->withErrors([
                'email' => $exception->getMessage(),
            ]);
        }

        Auth::login($user, remember: true);

        request()->session()->regenerate();

        if (blank($user->phone)) {
            return redirect()
                ->route('account.profile.edit')
                ->with('status', 'Please add your phone number so we can contact you about orders.');
        }

        return redirect()->intended(route('home', absolute: false));
    }
}
