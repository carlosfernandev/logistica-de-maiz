<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\ResolveTenantMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Support\SecurityAudit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
        $middleware->api(prepend: [
            ForceJsonResponse::class,
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'tenant' => ResolveTenantMiddleware::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                return response()->json([
                    'message' => 'Los datos enviados no son válidos.',
                    'errors' => $exception->errors(),
                ], 422);
            }

            if ($exception instanceof AuthenticationException) {
                return response()->json(['message' => 'Debes iniciar sesión para realizar esta acción.'], 401);
            }

            if ($exception instanceof AuthorizationException) {
                SecurityAudit::record(
                    'authz.denied',
                    'denied',
                    ['path' => $request->path(), 'method' => $request->method()],
                    $request->user()?->tenant_id,
                    $request->user()?->id,
                    $request,
                    'warning',
                );

                return response()->json(['message' => 'No tienes permiso para realizar esta acción.'], 403);
            }

            $notFound = $exception instanceof ModelNotFoundException
                ? $exception
                : ($exception instanceof NotFoundHttpException
                    && $exception->getPrevious() instanceof ModelNotFoundException
                    ? $exception->getPrevious()
                    : null);

            $status = match (true) {
                $notFound !== null => 404,
                $exception instanceof HttpResponseException => $exception->getResponse()->getStatusCode(),
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };

            if ($status === 404) {
                $message = match ($notFound?->getModel()) {
                    \App\Models\Viaje::class => 'El viaje solicitado no existe o no está disponible.',
                    \App\Models\PedidoVenta::class => 'El pedido solicitado no existe o no está disponible.',
                    \App\Models\Recepcion::class => 'La recepción solicitada no existe o no está disponible.',
                    \App\Models\OrdenRecoleccion::class => 'La orden solicitada no existe o no está disponible.',
                    default => 'El recurso solicitado no existe o no está disponible.',
                };

                return response()->json(['message' => $message], 404);
            }

            if ($status >= 500) {
                return response()->json([
                    'message' => 'No fue posible completar la solicitud. Inténtalo nuevamente más tarde.',
                ], 500);
            }

            if ($status === 403) {
                SecurityAudit::record(
                    'authz.denied',
                    'denied',
                    ['path' => $request->path(), 'method' => $request->method()],
                    $request->user()?->tenant_id,
                    $request->user()?->id,
                    $request,
                    'warning',
                );
            }

            $message = match ($status) {
                401 => 'Debes iniciar sesión para realizar esta acción.',
                403 => 'No tienes permiso para realizar esta acción.',
                405 => 'La operación solicitada no está permitida.',
                422 => 'Los datos enviados no son válidos.',
                429 => 'Se recibieron demasiadas solicitudes. Inténtalo más tarde.',
                default => 'No fue posible procesar la solicitud.',
            };

            return response()->json(['message' => $message], $status >= 400 ? $status : 400);
        });
    })->create();
