<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id',
    'tipo',
    'entidad_type',
    'entidad_id',
    'origen_type',
    'origen_id',
    'monto_total',
    'saldo_pendiente',
    'estado',
])]
class CuentaFinanciera extends Model
{
    use BelongsToTenant;

    protected $table = 'cuentas_financieras';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monto_total' => 'decimal:2',
            'saldo_pendiente' => 'decimal:2',
        ];
    }

    public function entidad(): MorphTo
    {
        return $this->morphTo();
    }

    public function origen(): MorphTo
    {
        return $this->morphTo();
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoFinanciero::class, 'cuenta_id');
    }
}
