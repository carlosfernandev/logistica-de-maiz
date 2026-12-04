<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'pedido_venta_id', 'evento_clave', 'tipo', 'mensaje', 'fecha'])]
class NotificacionPedido extends Model
{
    use BelongsToTenant;

    protected $table = 'notificaciones_pedido';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['fecha' => 'datetime'];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoVenta::class, 'pedido_venta_id');
    }
}
