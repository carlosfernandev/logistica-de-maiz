<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\ValidationRules;

class FinqueroRequest extends FormRequest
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
            'nombre' => ['required', ...ValidationRules::personName()],
            'telefono' => ['nullable', ...ValidationRules::phone()],
            'fincas' => ['nullable', 'array'],
            'fincas.*' => [
                'integer',
                'distinct',
                Rule::exists('nodos', 'id')->where(
                    fn ($query) => $query
                        ->where('tenant_id', $tenantId)
                        ->where('tipo', 'finca'),
                ),
            ],
        ];
    }
}
