<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CuentaFinancieraResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $entidad = $this->entidad;

        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'entidad_type' => class_basename($this->entidad_type),
            'entidad_id' => $this->entidad_id,
            'entidad_nombre' => $entidad?->nombre,
            'origen_type' => class_basename($this->origen_type),
            'origen_id' => $this->origen_id,
            'monto_total' => $this->monto_total,
            'saldo_pendiente' => $this->saldo_pendiente,
            'estado' => $this->estado,
        ];
    }
}
