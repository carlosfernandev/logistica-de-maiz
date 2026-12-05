<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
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
            'monto' => ['required', 'gt:0', ...ValidationRules::decimal(12)],
            'metodo' => ['required', Rule::in(['efectivo', 'transferencia'])],
        ];
    }
}
