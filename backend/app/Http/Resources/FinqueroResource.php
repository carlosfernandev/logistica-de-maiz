<?php

namespace App\Http\Resources;

use App\Models\Finquero;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Finquero
 */
class FinqueroResource extends JsonResource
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
            'nombre' => $this->nombre,
            'telefono' => $this->telefono,
            'nodos' => $this->when(
                $this->relationLoaded('nodos'),
                fn () => NodoResource::collection($this->nodos),
            ),
        ];
    }
}
