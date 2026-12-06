<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTenantRequest;
use App\Http\Requests\UpdateTenantPricesRequest;
use App\Http\Resources\TenantResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\VerifyTenantEmailNotification;
use App\Services\TenantRegistrationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class TenantController extends Controller
{
    /**
     * Register a tenant together with its first Jefe user (pending email verification).
     */
    public function store(StoreTenantRequest $request, TenantRegistrationService $service): JsonResponse
    {
        [$tenant, $jefe] = $service->register($request->validated());

        $verificationUrl = URL::temporarySignedRoute(
            'tenants.verify-email',
            now()->addHours(24),
            ['user' => $jefe->id, 'hash' => sha1($jefe->email)],
        );

        $jefe->notify(new VerifyTenantEmailNotification($verificationUrl));

        Log::info('tenants.registered', [
            'tenant_id' => $tenant->id,
            'jefe_user_id' => $jefe->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Asociación registrada. Verifica tu correo electrónico para activar el acceso.',
            'verification_required' => true,
            'tenant' => new TenantResource($tenant),
            'user' => new UserResource($jefe->load('tenant')),
        ], Response::HTTP_CREATED);
    }

    /**
     * Verify the initial Jefe email address via signed URL.
     */
    public function verifyEmail(Request $request, int $user, string $hash): JsonResponse
    {
        $account = app(TenantContext::class)->withoutTenantScope(
            fn (): User => User::findOrFail($user),
        );

        if (! hash_equals(sha1($account->email), $hash)) {
            return response()->json([
                'message' => 'El enlace de verificación no es válido.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($account->email_verified_at === null) {
            $account->forceFill(['email_verified_at' => now()])->save();

            Log::info('tenants.email_verified', [
                'user_id' => $account->id,
                'tenant_id' => $account->tenant_id,
                'ip' => $request->ip(),
            ]);
        }

        return response()->json([
            'message' => 'Correo verificado. Ya puedes iniciar sesión.',
        ]);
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
