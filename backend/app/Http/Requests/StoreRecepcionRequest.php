<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecepcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;

        return [
            'orden_id' => [
                'required',
                'integer',
                Rule::exists('ordenes_recoleccion', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'qq_reales' => ['required', 'gt:0', ...ValidationRules::decimal(10)],
            'humedad' => ['required', 'between:0,100', ...ValidationRules::decimal(5)],
            'impurezas' => ['required', 'between:0,100', ...ValidationRules::decimal(5)],
            'fecha_hora_real' => ['required', 'date'],
            'observaciones' => ['nullable', ...ValidationRules::descriptiveText(255)],
        ];
    }
}
