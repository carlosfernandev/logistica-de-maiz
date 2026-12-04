<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'cuenta_id',
    'tipo',
    'monto',
    'metodo',
    'motivo',
    'user_id',
    'fecha',
    'saldo_anterior',
    'saldo_posterior',
    'movimiento_origen_id',
])]
class MovimientoFinanciero extends Model
{
    use BelongsToTenant;

    protected $table = 'movimientos_financieros';

    protected static function booted(): void
    {
        static::deleting(function (): never {
            throw new AuthorizationException('Los movimientos financieros son inmutables; registre una reversa.');
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'saldo_anterior' => 'decimal:2',
            'saldo_posterior' => 'decimal:2',
            'fecha' => 'datetime',
        ];
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(CuentaFinanciera::class, 'cuenta_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(self::class, 'movimiento_origen_id');
    }
}
