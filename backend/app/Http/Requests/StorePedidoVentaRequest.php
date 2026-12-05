<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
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
            'items.*.descripcion' => ['required', ...ValidationRules::descriptiveText()],
            'items.*.qq_solicitados' => ['required', 'gt:0', ...ValidationRules::decimal(10)],
            'items.*.precio_qq' => ['required', 'gte:0', ...ValidationRules::decimal(12)],
        ];
    }
}
