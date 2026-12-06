<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        // Login runs before any tenant context exists, so the global scope is
        // inactive and the email can be resolved across all tenants.
        $user = User::where('email', $email)->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            $this->recordFailedLogin($keys, $email, $request->ip(), $user !== null);

            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $this->clearLoginAttempts($keys);

        Log::info('auth.login.succeeded', [
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'ip' => $request->ip(),
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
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
     * Revoke the token used for the current request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada.',
        ]);
    }
}
