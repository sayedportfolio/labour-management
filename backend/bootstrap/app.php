<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\IsLabour;
use App\Http\Middleware\IsCompany;
use App\Http\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Redirect authenticated users away from guest routes
        $middleware->redirectGuestsTo('/');

        // Register role-based middleware aliases
        $middleware->alias([
            'labour' => IsLabour::class,
            'company' => IsCompany::class,
            'role' => RoleMiddleware::class,
            'subscription' => \App\Http\Middleware\SubscriptionGate::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Report custom exceptions
        $exceptions->report(function (\App\Exceptions\BusinessException $e) {
            // Log business logic errors
            \Illuminate\Support\Facades\Log::warning('Business Exception', [
                'message' => $e->getMessage(),
                'errors' => $e->getErrors(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        });

        $exceptions->report(function (\App\Exceptions\AuthorizationException $e) {
            // Log authorization errors
            \Illuminate\Support\Facades\Log::warning('Authorization Exception', [
                'message' => $e->getMessage(),
                'user_id' => auth()->id(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        });

        // Render custom exceptions
        $exceptions->render(function (\App\Exceptions\BusinessException $e, $request) {
            if ($request->expectsJson()) {
                return $e->render($request);
            }

            // For web requests, redirect with error message
            return redirect()->back()
                ->with('error', $e->getMessage())
                ->withInput();
        });

        $exceptions->render(function (\App\Exceptions\ValidationException $e, $request) {
            return $e->render($request);
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
        });

        $exceptions->render(function (\App\Exceptions\AuthorizationException $e, $request) {
            if ($request->expectsJson()) {
                return $e->render($request);
            }

            // For web requests, redirect to login or show error
            if (!auth()->check()) {
                return redirect()->route('login')
                    ->with('error', 'Please login to continue.');
            }

            return redirect()->back()
                ->with('error', $e->getMessage());
        });

        // Handle 404 errors
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found',
                    'error_code' => 'NotFound',
                ], 404);
            }

            return response()->view('errors.404', [], 404);
        });

        // Handle 403 errors
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied',
                    'error_code' => 'AccessDenied',
                ], 403);
            }

            return response()->view('errors.403', [], 403);
        });

        // Handle Sanctum authentication exceptions
        $exceptions->render(function (\Laravel\Sanctum\Exceptions\MissingAbilityException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                    'error_code' => 'Unauthorized',
                ], 401);
            }
        });

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                    'error_code' => 'Unauthenticated',
                ], 401);
            }
        });

        // Handle 419 errors (CSRF token mismatch)
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'CSRF token mismatch',
                    'error_code' => 'TokenMismatch',
                ], 419);
            }

            return redirect()->back()
                ->with('error', 'Your session has expired. Please try again.');
        });

        // Handle general server errors (500)
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Internal server error',
                    'error_code' => 'ServerError',
                ], 500);
            }

            return response()->view('errors.500', ['exception' => $e], 500);
        });
    })->create();
