<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cart API: Sanctum bearer token OR guest X-Device-Id / device_id header.
 */
class ResolveApiCart
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken()) {
            $user = Auth::guard('sanctum')->user();

            if (! $user) {
                return ApiResponse::error(
                    ['auth' => ['Invalid or expired token.']],
                    'Unauthenticated.',
                    401,
                );
            }

            Auth::setUser($user);

            return $next($request);
        }

        if (Auth::guard('sanctum')->check()) {
            return $next($request);
        }

        $deviceId = $request->header('X-Device-Id') ?? $request->header('device_id');

        if (! $deviceId) {
            return ApiResponse::error(
                ['device_id' => ['Provide a Bearer token or X-Device-Id header for cart access.']],
                'Authentication or device_id header required.',
                401,
            );
        }

        return $next($request);
    }
}
