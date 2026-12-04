<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'tenant_id',
    'orden_recoleccion_id',
    'nodo_id',
    'viaje_id',
    'qq_reales',
    'humedad',
    'impurezas',
    'precio_final',
    'total',
    'fecha_hora_real',
    'observaciones',
])]
class Recepcion extends Model
{
    use BelongsToTenant;

    protected $table = 'recepciones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qq_reales' => 'decimal:2',
            'humedad' => 'decimal:2',
            'impurezas' => 'decimal:2',
            'precio_final' => 'decimal:2',
            'total' => 'decimal:2',
            'fecha_hora_real' => 'datetime',
        ];
    }

    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenRecoleccion::class, 'orden_recoleccion_id');
    }

    public function nodo(): BelongsTo
    {
        return $this->belongsTo(Nodo::class);
    }

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class);
    }

    public function movimientosInventario(): MorphMany
    {
        return $this->morphMany(MovimientoInventario::class, 'referencia');
    }
}
