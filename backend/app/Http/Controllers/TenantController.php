<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTenantRequest;
use App\Http\Requests\UpdateTenantPricesRequest;
use App\Http\Resources\TenantResource;
use App\Http\Resources\UserResource;
use App\Services\TenantRegistrationService;
use App\Support\TokenPolicy;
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

        $issued = TokenPolicy::issueApiToken($jefe);

        return response()->json([
            'token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['expires_at'],
            'tenant' => new TenantResource($tenant),
            'user' => new UserResource($jefe->load('tenant')),
        ], Response::HTTP_CREATED);
    }

    /**
     * Configure the tenant price band (base, floor and ceiling).
     */
    public function updatePrecios(UpdateTenantPricesRequest $request): TenantResource
    {
        $tenant = $request->user()->tenant;

        $tenant->update($request->validated());

        return new TenantResource($tenant);
    }
}
