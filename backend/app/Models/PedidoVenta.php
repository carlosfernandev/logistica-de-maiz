<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable([
    'tenant_id',
    'comprador_id',
    'nodo_origen_id',
    'fecha_entrega',
    'numero_factura',
    'estado',
    'total',
    'cantidad_recibida',
    'comprobante_path',
])]
class PedidoVenta extends Model
{
    use BelongsToTenant;

    protected $table = 'pedidos_venta';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'date',
            'total' => 'decimal:2',
            'cantidad_recibida' => 'decimal:2',
        ];
    }

    public function comprador(): BelongsTo
    {
        return $this->belongsTo(Comprador::class);
    }

    public function nodoOrigen(): BelongsTo
    {
        return $this->belongsTo(Nodo::class, 'nodo_origen_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemPedido::class);
    }

    public function cuentaPorCobrar(): MorphOne
    {
        return $this->morphOne(CuentaFinanciera::class, 'origen');
    }

    public function notificaciones(): HasMany
    {
        return $this->hasMany(NotificacionPedido::class);
    }
}
