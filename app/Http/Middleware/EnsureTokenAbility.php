<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTokenAbility
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token === null) {
            return $next($request);
        }

        $requiredAbility = config('sanctum.token_ability', 'mobile-app');

        if (! $token->can($requiredAbility)) {
            return ApiResponse::error(
                ['token' => ['This token is not authorized for mobile API access.']],
                'Forbidden.',
                403,
            );
        }

        return $next($request);
    }
}
