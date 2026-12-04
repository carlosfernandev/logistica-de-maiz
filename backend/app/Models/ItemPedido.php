<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tenant_id',
    'pedido_venta_id',
    'descripcion',
    'qq_solicitados',
    'precio_qq',
    'subtotal',
])]
class ItemPedido extends Model
{
    use BelongsToTenant;

    protected $table = 'items_pedido';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qq_solicitados' => 'decimal:2',
            'precio_qq' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function pedidoVenta(): BelongsTo
    {
        return $this->belongsTo(PedidoVenta::class, 'pedido_venta_id');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoVenta::class);
    }
}
