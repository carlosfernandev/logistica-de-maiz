<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['tenant_id', 'nodo_id', 'qq_estimados', 'fecha_prevista', 'precio_pactado', 'estado', 'motivo_cancelacion'])]
class OrdenRecoleccion extends Model
{
    use BelongsToTenant;

    protected $table = 'ordenes_recoleccion';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qq_estimados' => 'decimal:2',
            'fecha_prevista' => 'date',
            'precio_pactado' => 'decimal:2',
        ];
    }

    public function nodo(): BelongsTo
    {
        return $this->belongsTo(Nodo::class);
    }

    public function recepcion(): HasOne
    {
        return $this->hasOne(Recepcion::class, 'orden_recoleccion_id');
    }
}
