<?php

namespace App\Http\Resources;

use App\Models\MovimientoInventario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin MovimientoInventario
 */
class MovimientoInventarioResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'nodo_id' => $this->nodo_id,
            'viaje_id' => $this->viaje_id,
            'tipo' => $this->tipo,
            'qq' => $this->qq,
            'motivo' => $this->motivo,
            'referencia_type' => $this->referencia_type,
            'referencia_id' => $this->referencia_id,
            'user_id' => $this->user_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
