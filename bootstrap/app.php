<?php

use App\Http\Middleware\EnsureWenshApproved;
use App\Http\Middleware\EnsureWenshAuth;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'wensh_auth' => EnsureWenshAuth::class,
            'wensh_approved' => EnsureWenshApproved::class
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::unauthorized(__('api.auth.unauthenticated'));
        });

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return ApiResponse::validation($exception->errors());
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $message = match ($exception->getStatusCode()) {
                401 => __('api.auth.unauthenticated'),
                403 => __('api.errors.forbidden'),
                404 => __('api.errors.not_found'),
                429 => __('api.auth.rate_limited'),
                default => $exception->getStatusCode() >= 500
                    ? __('api.errors.server_error')
                    : __('api.errors.request_failed'),
            };

            return ApiResponse::error($message, $exception->getStatusCode());
        });

        // $exceptions->render(function (Throwable $exception, Request $request) {
        //     if (! $request->is('api/*')) {
        //         return null;
        //     }

        //     return ApiResponse::error(__('api.errors.server_error'), 500);
        // });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
