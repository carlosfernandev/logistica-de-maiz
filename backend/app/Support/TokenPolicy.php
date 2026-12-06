<?php

namespace App\Support;

use App\Models\User;

class TokenPolicy
{
    /**
     * Resolve token TTL in minutes from Sanctum config.
     */
    public static function ttlMinutes(): int
    {
        return max(1, (int) config('sanctum.expiration', 120));
    }

    /**
     * Minimal abilities assigned to API tokens by user role.
     *
     * @return list<string>
     */
    public static function abilitiesForRole(string $role): array
    {
        return match ($role) {
            'Jefe' => [
                'api:access',
                'orders:manage',
                'prices:confirm',
                'finances:manage',
                'sales:manage',
                'inventory:adjust',
                'trips:manage',
            ],
            'Admin' => [
                'api:access',
                'users:manage',
                'catalogs:manage',
            ],
            'Recolector' => [
                'api:access',
                'receptions:create',
                'trips:manage',
                'catalogs:read',
            ],
            'Conductor' => [
                'api:access',
                'trips:read',
            ],
            default => ['api:access'],
        };
    }

    /**
     * Issue a Sanctum personal access token with explicit expiration and role abilities.
     *
     * @return array{token: string, expires_at: string}
     */
    public static function issueApiToken(User $user): array
    {
        $expiresAt = now()->addMinutes(self::ttlMinutes());
        $newToken = $user->createToken('api', self::abilitiesForRole($user->rol), $expiresAt);

        return [
            'token' => $newToken->plainTextToken,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }
}
