<?php

namespace App\Http\Resources;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Tenant
 */
class TenantResource extends JsonResource
{
    /**
     * Return the resource unwrapped so single-tenant responses are flat.
     */
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'ruc' => $this->ruc,
            'contacto' => $this->contacto,
            'precio_base' => $this->precio_base,
            'precio_piso' => $this->precio_piso,
            'precio_techo' => $this->precio_techo,
        ];
    }
}
