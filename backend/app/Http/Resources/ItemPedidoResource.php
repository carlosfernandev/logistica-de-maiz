<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemPedidoResource extends JsonResource
{
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'descripcion' => $this->descripcion,
            'qq_solicitados' => $this->qq_solicitados,
            'precio_qq' => $this->precio_qq,
            'subtotal' => $this->subtotal,
        ];
    }
}
