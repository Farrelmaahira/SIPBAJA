<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApiRequest = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $errorEnvelope = fn (string $message, int $status, ?array $errors = null, array $headers = []): JsonResponse => response()->json([
            'message' => $message,
            'data' => $errors !== null ? ['errors' => $errors] : null,
            'status' => $status,
        ], $status, $headers);

        $exceptions->shouldRenderJsonWhen($isApiRequest);

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $errorEnvelope('Unauthenticated.', 401);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $errorEnvelope($e->getMessage() ?: 'Anda tidak memiliki izin untuk melakukan tindakan ini.', 403);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $errorEnvelope($e->getMessage() ?: 'Anda tidak memiliki izin untuk melakukan tindakan ini.', 403);
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $errorEnvelope('Data tidak ditemukan.', 404);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $errorEnvelope('Data tidak ditemukan.', 404);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $errorEnvelope('Validasi gagal.', 422, $e->errors());
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $errorEnvelope(
                $e->getMessage() ?: 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
                429,
                null,
                $e->getHeaders()
            );
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $errorEnvelope(
                $e->getMessage() ?: 'Terjadi kesalahan pada permintaan.',
                $e->getStatusCode(),
                null,
                $e->getHeaders()
            );
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($isApiRequest, $errorEnvelope): ?JsonResponse {
            if (! $isApiRequest($request)) {
                return null;
            }

            if (app()->environment(['local', 'development'])) {
                return response()->json([
                    'message' => $e->getMessage() ?: 'Terjadi kesalahan pada server.',
                    'data' => [
                        'exception' => get_class($e),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => collect($e->getTrace())->take(10)->all(),
                    ],
                    'status' => 500,
                ], 500);
            }

            return $errorEnvelope('Terjadi kesalahan pada server.', 500);
        });
    })->create();
