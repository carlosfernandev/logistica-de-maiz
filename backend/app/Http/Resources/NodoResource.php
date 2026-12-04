<?php

namespace App\Http\Resources;

use App\Models\Nodo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Nodo
 */
class NodoResource extends JsonResource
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
            'territorio_id' => $this->territorio_id,
            'finquero_id' => $this->finquero_id,
            'nombre' => $this->nombre,
            'tipo' => $this->tipo,
            'coordenadas' => $this->coordenadas,
            'territorio' => $this->when(
                $this->relationLoaded('territorio'),
                fn () => new TerritorioResource($this->territorio),
            ),
            'finquero' => $this->when(
                $this->relationLoaded('finquero') && $this->finquero !== null,
                fn () => new FinqueroResource($this->finquero),
            ),
        ];
    }
}
