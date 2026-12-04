<?php

namespace App\Http\Resources;

use App\Models\OrdenRecoleccion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrdenRecoleccion
 */
class OrdenRecoleccionResource extends JsonResource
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
            'nodo' => $this->when(
                $this->relationLoaded('nodo') && $this->nodo !== null,
                fn () => new NodoResource($this->nodo),
            ),
            'qq_estimados' => $this->qq_estimados,
            'fecha_prevista' => $this->fecha_prevista?->format('Y-m-d'),
            'precio_pactado' => $this->precio_pactado,
            'estado' => $this->estado,
            'motivo_cancelacion' => $this->motivo_cancelacion,
            'recepcion' => $this->when(
                $this->relationLoaded('recepcion') && $this->recepcion !== null,
                fn () => new RecepcionResource($this->recepcion),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
