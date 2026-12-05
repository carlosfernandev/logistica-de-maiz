<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CamionRequest extends FormRequest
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
            'placa' => [
                'required',
                'string',
                'max:20',
                Rule::unique('camiones', 'placa')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId))
                    ->ignore($this->route('camion')),
            ],
            'capacidad_qq' => ['required', 'gt:0', ...ValidationRules::decimal(10)],
        ];
    }
}
