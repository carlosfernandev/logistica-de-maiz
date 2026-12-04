<?php

namespace App\Http\Resources;

use App\Models\Camion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Camion
 */
class CamionResource extends JsonResource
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
            'placa' => $this->placa,
            'capacidad_qq' => $this->capacidad_qq,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
