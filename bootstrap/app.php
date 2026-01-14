<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        $middleware->api(append: [
            \App\Http\Middleware\LogThrottleResponses::class,
            'throttle:api',
        ]);

        // Register idempotency middleware alias
        $middleware->alias([
            'idempotency' => \App\Http\Middleware\IdempotencyMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, $request) {
            // Handle web route exceptions with toasts (before API handling)
            if (!$request->is('api/*')) {
                // 419 CSRF Token Mismatch
                if ($e instanceof \Illuminate\Session\TokenMismatchException) {
                    toast()->error('Your session expired. Please refresh and try again.', 'Session Expired');
                    return back()->withInput();
                }

                // 403 Forbidden / Authorization
                if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                    toast()->error('You do not have permission to perform this action.', 'Access Denied');
                    return back();
                }

                // 500 Server Errors (production only - don't interfere with debug mode)
                if (!config('app.debug') && $e instanceof \Throwable) {
                    $correlationId = \Illuminate\Support\Str::uuid();
                    \Illuminate\Support\Facades\Log::error('Server error', [
                        'correlation_id' => $correlationId,
                        'exception' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);
                    toast()->error('An unexpected error occurred. Please try again.', 'Error');
                    return back();
                }

                // Let Laravel handle other web exceptions (like 404, validation, etc.)
                return null;
            }

            // Only standardize API responses (existing API handling below)
            // Map exceptions to standardized responses
            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                    'errors' => (object)[],
                    'code' => 'AUTH_UNAUTHENTICATED',
                    'status' => 401,
                ], 401);
            }

            if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                return response()->json([
                    'message' => $e->getMessage() ?: 'This action is unauthorized.',
                    'errors' => (object)[],
                    'code' => 'AUTH_FORBIDDEN',
                    'status' => 403,
                ], 403);
            }

            if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                return response()->json([
                    'message' => 'Resource not found.',
                    'errors' => (object)[],
                    'code' => 'RESOURCE_NOT_FOUND',
                    'status' => 404,
                ], 404);
            }

            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json([
                    'message' => 'Resource not found.',
                    'errors' => (object)[],
                    'code' => 'RESOURCE_NOT_FOUND',
                    'status' => 404,
                ], 404);
            }

            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                    'code' => 'VALIDATION_FAILED',
                    'status' => 422,
                ], 422);
            }

            if ($e instanceof \Illuminate\Http\Exceptions\ThrottleRequestsException) {
                return response()->json([
                    'message' => 'Too many requests. Please try again later.',
                    'errors' => (object)[],
                    'code' => 'RATE_LIMITED',
                    'status' => 429,
                ], 429);
            }

            // 500 Server Error (only in production, preserve debug in local)
            if ($e instanceof \Throwable && config('app.debug') === false) {
                return response()->json([
                    'message' => 'An error occurred while processing your request.',
                    'errors' => (object)[],
                    'code' => 'SERVER_ERROR',
                    'status' => 500,
                ], 500);
            }

            // Let Laravel handle debug mode responses
            return null;
        });
    })->create();
