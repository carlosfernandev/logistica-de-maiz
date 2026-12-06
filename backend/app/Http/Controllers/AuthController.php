<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\TenantContext;
use App\Support\TokenPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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

        if ($blocked = $this->blockedLoginResponse($keys, $email, $request->ip())) {
            return $blocked;
        }

        // Login runs before any tenant context exists, so it explicitly uses
        // the audited bypass to resolve the user email across all tenants.
        $user = app(TenantContext::class)->withoutTenantScope(
            fn (): ?User => User::where('email', $email)->first(),
        );

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            $this->recordFailedLogin($keys, $email, $request->ip(), $user !== null);

            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($user->activo === false) {
            Log::warning('auth.login.inactive', [
                'user_id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'message' => 'Tu cuenta está desactivada. Contacta al administrador.',
            ], Response::HTTP_FORBIDDEN);
        }

        if ($user->email_verified_at === null) {
            Log::warning('auth.login.unverified', [
                'user_id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'message' => 'Debes verificar tu correo electrónico antes de iniciar sesión.',
            ], Response::HTTP_FORBIDDEN);
        }

        $this->clearLoginAttempts($keys);

        Log::info('auth.login.succeeded', [
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'ip' => $request->ip(),
        ]);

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
    private function blockedLoginResponse(array $keys, string $email, ?string $ip): ?JsonResponse
    {
        foreach ($keys as $key) {
            if (! RateLimiter::tooManyAttempts($key, self::MAX_LOGIN_ATTEMPTS)) {
                continue;
            }

            $seconds = max(1, RateLimiter::availableIn($key));

            Log::warning('auth.login.blocked', [
                'email_hash' => sha1($email),
                'ip' => $ip,
                'retry_after_seconds' => $seconds,
            ]);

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
    private function recordFailedLogin(array $keys, string $email, ?string $ip, bool $userFound): void
    {
        foreach ($keys as $key) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
        }

        Log::warning('auth.login.failed', [
            'email_hash' => sha1($email),
            'ip' => $ip,
            'user_found' => $userFound,
        ]);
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

        Log::info('auth.token.rotated', [
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'old_token_id' => $currentToken->id,
            'ip' => $request->ip(),
        ]);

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

        Log::info('auth.logout_all', [
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'revoked_tokens' => $revokedCount,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'Todas las sesiones fueron cerradas.',
            'revoked_tokens' => $revokedCount,
        ]);
    }
}
