<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Domain\Exceptions\DomainException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('webhooks')
                ->prefix('webhooks')
                ->group(base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'webhooks/*',
        ]);

        $middleware->group('api', [
            \App\Http\Middleware\ForceJsonResponse::class,
        ]);

        $middleware->group('webhooks', [
            \App\Http\Middleware\ForceJsonResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Force JSON for API & webhooks
        $exceptions->shouldRenderJsonWhen(function (Request $request) {
            return $request->is('api/*') || $request->is('webhooks/*') || $request->expectsJson();
        });

        // Domain exceptions -> clean API errors
        $exceptions->render(function (DomainException $e, Request $request) {
            return response()->json([
                'error' => [
                    'code' => $e->errorCode,
                    'message' => $e->getMessage(),
                    'details' => $e->details,
                ],
            ], $e->httpStatus);
        });

        // Validation errors -> 422
        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Validation failed',
                    'details' => $e->errors(),
                ],
            ], 422);
        });

        // Not found -> 404
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            return response()->json([
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Resource not found',
                ],
            ], 404);
        });

        // Query exceptions (e.g. duplicate key)
        $exceptions->render(function (QueryException $e, Request $request) {
            if (($e->errorInfo[0] ?? null) === '23505') {
                return response()->json([
                    'error' => [
                        'code' => 'CONFLICT',
                        'message' => 'Conflict (duplicate key)',
                    ],
                ], 409);
            }

            return null; // allow fallback
        });

        // HTTP exceptions -> preserve status code
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            return response()->json([
                'error' => [
                    'code' => 'HTTP_ERROR',
                    'message' => $e->getMessage() ?: 'Request failed',
                ],
            ], $e->getStatusCode());
        });

        // Fallback -> 500 (no sensitive leakage in prod)
        $exceptions->render(function (Throwable $e, Request $request) {
            $debug = (bool) config('app.debug');

            return response()->json([
                'error' => [
                    'code' => 'INTERNAL_ERROR',
                    'message' => $debug ? $e->getMessage() : 'Internal server error',
                ],
            ], 500);
        });
    })->create();
