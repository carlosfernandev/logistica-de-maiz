<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoVentaResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'comprador_id' => $this->comprador_id,
            'comprador' => $this->whenLoaded('comprador'),
            'nodo_origen_id' => $this->nodo_origen_id,
            'nodo_origen' => $this->whenLoaded('nodoOrigen'),
            'fecha_entrega' => $this->fecha_entrega?->format('Y-m-d'),
            'numero_factura' => $this->numero_factura,
            'estado' => $this->estado,
            'total' => $this->total,
            'cantidad_solicitada' => number_format((float) $this->items->sum('qq_solicitados'), 2, '.', ''),
            'cantidad_recibida' => $this->cantidad_recibida,
            'comprobante_path' => $this->comprobante_path,
            'comprobante_disponible' => $this->comprobante_path !== null,
            'items' => ItemPedidoResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
