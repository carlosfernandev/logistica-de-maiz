<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NodoRequest extends FormRequest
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

        $uniqueName = Rule::unique('nodos', 'nombre')
            ->where(fn ($query) => $query->where('tenant_id', $tenantId));

        if (($nodoId = $this->route('nodo')) !== null) {
            $uniqueName->ignore($nodoId);
        }

        return [
            'nombre' => ['required', ...ValidationRules::descriptiveText(), $uniqueName],
            'tipo' => ['required', Rule::in(['finca', 'acopio', 'bodega', 'punto_venta'])],
            'territorio_id' => ['required', 'integer', Rule::exists('territorios', 'id')],
            'finquero_id' => [
                'nullable',
                'integer',
                'prohibited_unless:tipo,finca',
                Rule::exists('finqueros', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'coordenadas' => ['nullable', ...ValidationRules::coordinates()],
        ];
    }
}
