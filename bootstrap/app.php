<?php

use App\Http\Middleware\EnsureCheckoutEnabled;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureTokenAbility;
use App\Http\Middleware\EnsureUserIsNotBanned;
use App\Http\Middleware\IdentifyShop;
use App\Http\Middleware\PreventDebugInProduction;
use App\Http\Middleware\ResolveApiCart;
use App\Http\Middleware\SanitizeApiInput;
use App\Http\Middleware\SetSecurityHeaders;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES');
        if ($trustedProxies !== null && $trustedProxies !== '') {
            $at = $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies));
            $middleware->trustProxies(
                at: $at,
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO
                    | Request::HEADER_X_FORWARDED_AWS_ELB,
            );
        }

        $middleware->alias([
            'shop' => IdentifyShop::class,
            'checkout' => EnsureCheckoutEnabled::class,
            'verified.api' => EnsureEmailIsVerified::class,
            'token.ability' => EnsureTokenAbility::class,
            'api.cart' => ResolveApiCart::class,
            'not.banned' => EnsureUserIsNotBanned::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'payments/esewa/webhook',
            'payments/khalti/webhook',
            'payments/esewa/success',
            'payments/khalti/return',
        ]);

        $middleware->append(PreventDebugInProduction::class);

        $middleware->web(replace: [
            EncryptCookies::class => App\Http\Middleware\EncryptCookies::class,
        ]);

        $middleware->appendToGroup('web', [
            SetSecurityHeaders::class,
        ]);

        $middleware->appendToGroup('api', [
            SetSecurityHeaders::class,
            SanitizeApiInput::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error($exception->errors(), $exception->getMessage(), $exception->status);
            }
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    ['auth' => [$exception->getMessage() ?: 'Unauthenticated.']],
                    'Unauthenticated.',
                    401,
                );
            }
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    ['auth' => ['Forbidden.']],
                    'Forbidden.',
                    403,
                );
            }
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::error(
                    ['resource' => ['Not found.']],
                    'Not found.',
                    404,
                );
            }
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if ($request->is('api/*')) {
                $retryAfter = $exception->getHeaders()['Retry-After'] ?? null;

                return ApiResponse::error(
                    ['throttle' => ['Too many requests. Please slow down.']],
                    'Too many requests. Please slow down.',
                    429,
                )->withHeaders(array_filter(['Retry-After' => $retryAfter]));
            }
        });

        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->is('api/*')) {
                $message = app()->hasDebugModeEnabled()
                    ? $exception->getMessage()
                    : 'Something went wrong.';

                return ApiResponse::error(
                    ['server' => [$message]],
                    'Something went wrong.',
                    500,
                );
            }
        });
    })->create();
