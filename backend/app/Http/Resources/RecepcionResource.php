<?php

namespace App\Http\Resources;

use App\Models\Recepcion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Recepcion
 */
class RecepcionResource extends JsonResource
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
            'orden_recoleccion_id' => $this->orden_recoleccion_id,
            'nodo_id' => $this->nodo_id,
            'viaje_id' => $this->viaje_id,
            'qq_reales' => $this->qq_reales,
            'humedad' => $this->humedad,
            'impurezas' => $this->impurezas,
            'precio_final' => $this->precio_final,
            'total' => $this->total,
            'fecha_hora_real' => $this->fecha_hora_real?->toIso8601String(),
            'observaciones' => $this->observaciones,
            'nodo' => $this->when(
                $this->relationLoaded('nodo') && $this->nodo !== null,
                fn () => new NodoResource($this->nodo),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
