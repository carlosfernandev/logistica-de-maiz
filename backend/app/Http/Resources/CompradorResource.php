<?php

namespace App\Http\Resources;

use App\Models\Comprador;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Comprador
 */
class CompradorResource extends JsonResource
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
            'punto_entrega' => $this->punto_entrega,
        ];
    }
}
