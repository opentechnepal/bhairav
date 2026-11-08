<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $user = $user->fresh();
        }

        if ($user instanceof User && $user->isBanned()) {
            if ($request->is('api/*')) {
                $user->tokens()->delete();

                return ApiResponse::accountDisabled();
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return ApiResponse::accountDisabled();
            }

            return redirect()->route('login')
                ->withErrors(['email' => 'This account has been disabled. Contact the store if you need help.']);
        }

        return $next($request);
    }
}
