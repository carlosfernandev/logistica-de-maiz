<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\SecurityAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    /**
     * List all users inside the caller's tenant.
     */
    public function index(): AnonymousResourceCollection
    {
        $users = User::query()
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }

    /** List active tenant conductors for the trip assignment selector. */
    public function conductores(): JsonResponse
    {
        $conductores = User::query()
            ->where('rol', 'Conductor')
            ->where('activo', true)
            ->orderBy('name')
            ->get(['id', 'name', 'rol']);

        return response()->json($conductores);
    }

    /**
     * Create an operational user inside the caller's tenant.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        // The tenant always comes from the authenticated caller, never from
        // the request body, to preserve strict tenant isolation.
        $data['tenant_id'] = $request->user()->tenant_id;

        abort_unless(in_array($data['rol'], ['Recolector', 'Conductor'], true), Response::HTTP_FORBIDDEN);

        $data['email_verified_at'] = now();
        $data['activo'] = true;

        $user = User::create($data);

        SecurityAudit::record(
            'users.created',
            'success',
            ['created_user_id' => $user->id, 'created_rol' => $user->rol],
            $user->tenant_id,
            $request->user()->id,
            $request,
        );

        return response()->json([
            'user' => new UserResource($user),
        ], Response::HTTP_CREATED);
    }

    /**
     * Update an operational user's name, operational role, or active status.
     */
    public function update(UpdateUserRequest $request, int $user): JsonResponse
    {
        $target = User::query()->findOrFail($user);

        if (! in_array($target->rol, ['Recolector', 'Conductor'], true)) {
            return response()->json([
                'message' => 'No tienes permiso para modificar cuentas de rol privilegiado.',
            ], Response::HTTP_FORBIDDEN);
        }

        $data = $request->validated();
        $previousRole = $target->rol;
        $previousActive = (bool) $target->activo;

        $revokedTokens = DB::transaction(function () use ($target, $data, $previousRole, $previousActive): int {
            $target->update($data);

            $deactivated = $previousActive && $target->activo === false;
            $roleChanged = $previousRole !== $target->rol;

            if ($deactivated || $roleChanged) {
                return $target->tokens()->delete();
            }

            return 0;
        });

        SecurityAudit::record(
            'users.updated',
            'success',
            [
                'target_user_id' => $target->id,
                'previous_rol' => $previousRole,
                'new_rol' => $target->rol,
                'previous_activo' => $previousActive,
                'new_activo' => (bool) $target->activo,
                'revoked_tokens' => $revokedTokens,
            ],
            $target->tenant_id,
            $request->user()->id,
            $request,
            $previousRole !== $target->rol || ($previousActive && $target->activo === false) ? 'warning' : 'info',
        );

        return response()->json([
            'user' => new UserResource($target->fresh()),
        ]);
    }

    /**
     * Revoke all active tokens for an operational user inside the caller's tenant.
     */
    public function revokeSessions(Request $request, int $user): JsonResponse
    {
        $target = User::query()->findOrFail($user);

        if (! in_array($target->rol, ['Recolector', 'Conductor'], true)) {
            return response()->json([
                'message' => 'No tienes permiso para revocar sesiones de rol privilegiado.',
            ], Response::HTTP_FORBIDDEN);
        }

        $revoked = $target->tokens()->delete();

        SecurityAudit::record(
            'users.sessions_revoked',
            'success',
            ['target_user_id' => $target->id, 'revoked_tokens' => $revoked],
            $target->tenant_id,
            $request->user()->id,
            $request,
            'warning',
        );

        return response()->json([
            'message' => 'Sesiones del usuario revocadas.',
            'revoked_tokens' => $revoked,
        ]);
    }
}
