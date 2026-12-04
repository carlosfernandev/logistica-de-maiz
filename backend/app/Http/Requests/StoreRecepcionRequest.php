<?php

namespace App\Http\Requests;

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
            'qq_reales' => ['required', 'numeric', 'gt:0'],
            'humedad' => ['required', 'numeric', 'between:0,100'],
            'impurezas' => ['required', 'numeric', 'between:0,100'],
            'fecha_hora_real' => ['required', 'date'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ];
    }
}
