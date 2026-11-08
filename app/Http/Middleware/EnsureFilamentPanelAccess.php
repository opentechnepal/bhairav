<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Storefront and admin share the web guard. Customers logged into the shop
 * are still "authenticated" here — Filament would otherwise abort with 403.
 */
class EnsureFilamentPanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = Filament::auth()->user();

        if ($panel && $user && ! $user->canAccessPanel($panel)) {
            Filament::auth()->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to(Filament::getLoginUrl())
                ->with('status', __('You were signed in as a customer. Please log in with a staff account.'));
        }

        return $next($request);
    }
}
