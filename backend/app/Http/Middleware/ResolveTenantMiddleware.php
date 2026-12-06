<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantMiddleware
{
    public function __construct(private readonly TenantContext $context) {}

    /**
     * Resolve the authenticated user's tenant and expose it to Eloquent for
     * the duration of the request, restoring the previous context afterwards.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->tenant_id === null) {
            return response()->json([
                'message' => 'El usuario no tiene un tenant asignado.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->activo === false) {
            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta al administrador.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $this->context->run(
            (int) $user->tenant_id,
            fn (): Response => $next($request),
        );
    }
}
