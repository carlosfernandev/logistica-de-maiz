<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    /** List tenant conductors for the trip assignment selector. */
    public function conductores(): JsonResponse
    {
        $conductores = User::query()
            ->where('rol', 'Conductor')
            ->orderBy('name')
            ->get(['id', 'name', 'rol']);

        return response()->json($conductores);
    }

    /**
     * Create a user inside the caller's tenant.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        // The tenant always comes from the authenticated caller, never from
        // the request body, to preserve strict tenant isolation.
        $data['tenant_id'] = $request->user()->tenant_id;

        abort_unless(in_array($data['rol'], ['Recolector', 'Conductor'], true), Response::HTTP_FORBIDDEN);

        $data['email_verified_at'] = now();

        $user = User::create($data);

        Log::info('users.created', [
            'actor_user_id' => $request->user()->id,
            'actor_rol' => $request->user()->rol,
            'created_user_id' => $user->id,
            'created_rol' => $user->rol,
            'tenant_id' => $user->tenant_id,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'user' => new UserResource($user),
        ], Response::HTTP_CREATED);
    }
}
