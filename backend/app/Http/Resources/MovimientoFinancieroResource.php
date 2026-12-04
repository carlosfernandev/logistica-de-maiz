<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovimientoFinancieroResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cuenta_id' => $this->cuenta_id,
            'tipo' => $this->tipo,
            'monto' => $this->monto,
            'metodo' => $this->metodo,
            'motivo' => $this->motivo,
            'user_id' => $this->user_id,
            'fecha' => $this->fecha?->toIso8601String(),
            'saldo_anterior' => $this->saldo_anterior,
            'saldo_posterior' => $this->saldo_posterior,
            'movimiento_origen_id' => $this->movimiento_origen_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
