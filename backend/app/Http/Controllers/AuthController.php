<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\SecurityAudit;
use App\Support\TenantContext;
use App\Support\TokenPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 600;

    /**
     * Issue a stateless Bearer token for valid credentials.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $email = mb_strtolower(trim($data['email']));
        $keys = $this->loginThrottleKeys($email, $request->ip());

        if ($blocked = $this->blockedLoginResponse($keys, $email, $request)) {
            return $blocked;
        }

        // Login runs before any tenant context exists, so it explicitly uses
        // the audited bypass to resolve the user email across all tenants.
        $user = app(TenantContext::class)->withoutTenantScope(
            fn (): ?User => User::where('email', $email)->first(),
        );

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            $this->recordFailedLogin($keys, $email, $request, $user);

            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($user->activo === false) {
            SecurityAudit::record('auth.login.inactive', 'denied', [], $user->tenant_id, $user->id, $request, 'warning');

            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta al administrador.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->email_verified_at === null) {
            SecurityAudit::record('auth.login.unverified', 'denied', [], $user->tenant_id, $user->id, $request, 'warning');

            return response()->json([
                'message' => 'Debes verificar tu correo electrónico antes de iniciar sesión.',
            ], Response::HTTP_FORBIDDEN);
        }

        $this->clearLoginAttempts($keys);

        SecurityAudit::record('auth.login.succeeded', 'success', [], $user->tenant_id, $user->id, $request);

        $issued = TokenPolicy::issueApiToken($user);

        return response()->json([
            'token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['expires_at'],
            'user' => new UserResource($user->load('tenant')),
        ]);
    }

    /**
     * @return list<string>
     */
    private function loginThrottleKeys(string $email, ?string $ip): array
    {
        $origin = $ip ?: 'unknown';

        return [
            'login:ip-email:'.sha1($email.'|'.$origin),
            'login:account:'.sha1($email),
        ];
    }

    /**
     * @param  list<string>  $keys
     */
    private function blockedLoginResponse(array $keys, string $email, Request $request): ?JsonResponse
    {
        foreach ($keys as $key) {
            if (! RateLimiter::tooManyAttempts($key, self::MAX_LOGIN_ATTEMPTS)) {
                continue;
            }

            $seconds = max(1, RateLimiter::availableIn($key));

            SecurityAudit::record(
                'auth.login.blocked',
                'blocked',
                ['email_hash' => sha1($email), 'retry_after_seconds' => $seconds],
                null,
                null,
                $request,
                'alert',
            );

            return response()->json([
                'message' => 'Se recibieron demasiadas solicitudes. Inténtalo más tarde.',
            ], Response::HTTP_TOO_MANY_REQUESTS)->withHeaders([
                'Retry-After' => (string) $seconds,
            ]);
        }

        return null;
    }

    /**
     * @param  list<string>  $keys
     */
    private function recordFailedLogin(array $keys, string $email, Request $request, ?User $user): void
    {
        foreach ($keys as $key) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
        }

        SecurityAudit::record(
            'auth.login.failed',
            'failure',
            ['email_hash' => sha1($email), 'user_found' => $user !== null],
            $user?->tenant_id,
            $user?->id,
            $request,
            'warning',
        );
    }

    /**
     * @param  list<string>  $keys
     */
    private function clearLoginAttempts(array $keys): void
    {
        foreach ($keys as $key) {
            RateLimiter::clear($key);
        }
    }

    /**
     * Rotate the current Bearer token and revoke the previous one.
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentToken = $user->currentAccessToken();

        $issued = DB::transaction(function () use ($user, $currentToken): array {
            $currentToken->delete();

            return TokenPolicy::issueApiToken($user);
        });

        SecurityAudit::record(
            'auth.token.rotated',
            'success',
            ['old_token_id' => $currentToken->id],
            $user->tenant_id,
            $user->id,
            $request,
        );

        return response()->json([
            'token' => $issued['token'],
            'token_type' => 'Bearer',
            'expires_at' => $issued['expires_at'],
            'user' => new UserResource($user->load('tenant')),
        ]);
    }

    /**
     * Revoke the token used for the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada.',
        ]);
    }

    /**
     * Revoke all active tokens for the authenticated user across all devices.
     */
    public function logoutAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $revokedCount = $user->tokens()->delete();

        SecurityAudit::record(
            'auth.logout_all',
            'success',
            ['revoked_tokens' => $revokedCount],
            $user->tenant_id,
            $user->id,
            $request,
            $revokedCount > 1 ? 'warning' : 'info',
        );

        return response()->json([
            'message' => 'Todas las sesiones fueron cerradas.',
            'revoked_tokens' => $revokedCount,
        ]);
    }
}
