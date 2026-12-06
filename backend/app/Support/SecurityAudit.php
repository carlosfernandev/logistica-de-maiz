<?php

namespace App\Support;

use App\Models\SecurityAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SecurityAudit
{
    /**
     * Keys whose values must never be persisted or logged.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'current_password',
        'password_confirmation',
        'token',
        'plain_text_token',
        'authorization',
        'secret',
        'x-onboarding-token',
    ];

    /**
     * Record a security audit event in PostgreSQL and the dedicated security log channel.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $event,
        string $result,
        array $metadata = [],
        ?int $tenantId = null,
        ?int $userId = null,
        ?Request $request = null,
        string $severity = 'info',
    ): void {
        $sanitized = self::sanitize($metadata);
        $ip = $request?->ip();
        $userAgent = $request?->userAgent();

        SecurityAuditLog::create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'event' => $event,
            'result' => $result,
            'severity' => $severity,
            'ip_address' => $ip,
            'user_agent' => $userAgent !== null ? Str::limit($userAgent, 512, '') : null,
            'metadata' => $sanitized,
            'created_at' => now(),
        ]);

        $logLevel = match ($severity) {
            'alert', 'critical' => 'alert',
            'warning' => 'warning',
            default => 'info',
        };

        Log::channel('security')->log($logLevel, $event, [
            'result' => $result,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'ip' => $ip,
            'metadata' => $sanitized,
        ]);
    }

    /**
     * Recursively redact sensitive keys from audit metadata.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function sanitize(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $normalizedKey = mb_strtolower((string) $key);

            if (self::isSensitiveKey($normalizedKey)) {
                $clean[$key] = '[REDACTED]';

                continue;
            }

            $clean[$key] = is_array($value) ? self::sanitize($value) : $value;
        }

        return $clean;
    }

    private static function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($key === $sensitive || str_contains($key, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
