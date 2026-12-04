<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMovimientoFinancieroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cuenta_id' => [
                'required',
                'integer',
                Rule::exists('cuentas_financieras', 'id')->where(fn ($query) => $query->where('tenant_id', $this->user()->tenant_id)),
            ],
            'monto' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'metodo' => ['required', Rule::in(['efectivo', 'transferencia'])],
        ];
    }
}
