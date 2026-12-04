<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePedidoVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;

        return [
            'comprador_id' => ['required', 'integer', Rule::exists('compradores', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId))],
            'nodo_origen_id' => ['required', 'integer', Rule::exists('nodos', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId))],
            'fecha_entrega' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.descripcion' => ['required', 'string', 'max:255'],
            'items.*.qq_solicitados' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'items.*.precio_qq' => ['required', 'numeric', 'gte:0', 'decimal:0,2'],
        ];
    }
}
