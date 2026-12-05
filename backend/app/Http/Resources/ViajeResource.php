<?php

namespace App\Http\Resources;

use App\Models\Viaje;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Viaje
 */
class ViajeResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $recepciones = $this->relationLoaded('recepciones')
            ? $this->recepciones
            : $this->recepciones()->get();

        $cargaTotal = round((float) $recepciones->sum('qq_reales'), 2);
        $capacidad = $this->camion !== null ? (float) $this->camion->capacidad_qq : 0.0;
        $exceso = round(max(0, $cargaTotal - $capacidad), 2);

        return [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'camion_id' => $this->camion_id,
            'camion' => $this->when(
                $this->relationLoaded('camion') && $this->camion !== null,
                fn () => new CamionResource($this->camion),
            ),
            'conductor_id' => $this->conductor_id,
            'conductor' => $this->when(
                $this->relationLoaded('conductor') && $this->conductor !== null,
                fn () => [
                    'id' => $this->conductor->id,
                    'name' => $this->conductor->name,
                    'rol' => $this->conductor->rol,
                ],
            ),
            'conductor_display' => $this->conductor?->name ?? 'Sin especificar',
            'fecha' => $this->fecha?->format('Y-m-d'),
            'estado' => $this->estado,
            'peso_entregado' => $this->peso_entregado,
            'merma' => $this->merma,
            'gastos_total' => $this->gastos_total,
            'carga_total' => number_format($cargaTotal, 2, '.', ''),
            'capacidad_qq' => number_format($capacidad, 2, '.', ''),
            'excede_capacidad' => $cargaTotal > $capacidad,
            'exceso_qq' => number_format($exceso, 2, '.', ''),
            'recepciones' => $this->when(
                $this->relationLoaded('recepciones'),
                fn () => RecepcionResource::collection($this->recepciones),
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
