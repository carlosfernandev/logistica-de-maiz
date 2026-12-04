<?php

namespace App\Http\Middleware;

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
            return response()->json([
                'message' => 'No autorizado para esta acción.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
