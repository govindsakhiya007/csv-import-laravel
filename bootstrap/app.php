<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
        |--------------------------------------------------------------------------
        | Validation Exception
        |--------------------------------------------------------------------------
        */
        $exceptions->render(
            function (
                ValidationException $exception,
                Request $request
            ) {

                if (! $request->expectsJson()) {
                    return null;
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed.',
                    'errors' => $exception->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Model Not Found
        |--------------------------------------------------------------------------
        */
        $exceptions->render(
            function (
                ModelNotFoundException $exception,
                Request $request
            ) {

                if (! $request->expectsJson()) {
                    return null;
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found.',
                ], Response::HTTP_NOT_FOUND);
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Route Not Found
        |--------------------------------------------------------------------------
        */
        $exceptions->render(
            function (
                NotFoundHttpException $exception,
                Request $request
            ) {

                if (! $request->expectsJson()) {
                    return null;
                }

                return response()->json([
                    'success' => false,
                    'message' => 'Endpoint not found.',
                ], Response::HTTP_NOT_FOUND);
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Authentication
        |--------------------------------------------------------------------------
        */
        $exceptions->render(
            function (
                AuthenticationException $exception,
                Request $request
            ) {

                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], Response::HTTP_UNAUTHORIZED);
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Authorization
        |--------------------------------------------------------------------------
        */
        $exceptions->render(
            function (
                AuthorizationException $exception,
                Request $request
            ) {

                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized action.',
                ], Response::HTTP_FORBIDDEN);
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Database Errors
        |--------------------------------------------------------------------------
        */
        $exceptions->render(
            function (
                QueryException $exception,
                Request $request
            ) {

                report($exception);

                return response()->json([
                    'success' => false,
                    'message' => 'Database error occurred.',
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Catch All Throwable
        |--------------------------------------------------------------------------
        */

        $exceptions->render(
            function (
                Throwable $exception,
                Request $request
            ) {
                report($exception);

                return response()->json([
                    'success' => false,
                    'message' =>
                        app()->environment(
                            'production'
                        )
                        ? 'Internal server error.'
                        : $exception->getMessage(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        );
    })->create();
