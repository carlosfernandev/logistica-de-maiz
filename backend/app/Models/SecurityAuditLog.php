<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'tenant_id',
    'user_id',
    'event',
    'result',
    'severity',
    'ip_address',
    'user_agent',
    'metadata',
    'created_at',
])]
class SecurityAuditLog extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): bool {
            throw new AuthorizationException('Los registros de auditoría de seguridad son inmutables.');
        });

        static::deleting(function (): bool {
            throw new AuthorizationException('No se permite eliminar registros de auditoría de seguridad.');
        });
    }
}
