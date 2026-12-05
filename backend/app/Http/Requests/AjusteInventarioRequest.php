<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjusteInventarioRequest extends FormRequest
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
            'nodo_id' => [
                'required',
                'integer',
                Rule::exists('nodos', 'id')
                    ->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'qq' => [
                'required',
                ...ValidationRules::decimal(10),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ((float) $value === 0.0) {
                        $fail('La cantidad del ajuste no puede ser cero.');
                    }
                },
            ],
            'motivo' => ['required', ...ValidationRules::descriptiveText()],
        ];
    }
}
