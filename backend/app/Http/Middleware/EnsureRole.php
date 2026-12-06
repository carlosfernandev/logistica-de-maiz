<?php

namespace App\Http\Middleware;

use App\Support\SecurityAudit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Allow the request only when the authenticated user has one of the
     * given roles (usage: middleware "role:Jefe,Admin").
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->rol, $roles, true)) {
            SecurityAudit::record(
                'authz.denied',
                'denied',
                [
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'required_roles' => $roles,
                    'user_rol' => $user?->rol,
                ],
                $user?->tenant_id,
                $user?->id,
                $request,
                'warning',
            );

            return response()->json([
                'message' => 'No autorizado para esta acción.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
