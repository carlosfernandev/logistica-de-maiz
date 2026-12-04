<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTenantRequest;
use App\Http\Resources\TenantResource;
use App\Http\Resources\UserResource;
use App\Services\TenantRegistrationService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class TenantController extends Controller
{
    /**
     * Register a tenant together with its first Jefe user.
     */
    public function store(StoreTenantRequest $request, TenantRegistrationService $service): JsonResponse
    {
        [$tenant, $jefe] = $service->register($request->validated());

        $token = $jefe->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'tenant' => new TenantResource($tenant),
            'user' => new UserResource($jefe->load('tenant')),
        ], Response::HTTP_CREATED);
    }
}
