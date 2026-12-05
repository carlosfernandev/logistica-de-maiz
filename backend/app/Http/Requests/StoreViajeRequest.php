<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreViajeRequest extends FormRequest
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
            'camion_id' => [
                'required',
                'integer',
                Rule::exists('camiones', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'conductor_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where(fn ($query) => $query
                        ->where('tenant_id', $tenantId)
                        ->where('rol', 'Conductor')),
            ],
            'fecha' => ['required', 'date'],
            'recepcion_ids' => ['required', 'array', 'min:1'],
            'recepcion_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('recepciones', 'id')->where(
                    fn ($query) => $query
                        ->where('tenant_id', $tenantId)
                        ->whereNull('viaje_id'),
                ),
            ],
        ];
    }
}
