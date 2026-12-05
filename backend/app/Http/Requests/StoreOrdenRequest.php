<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use App\Models\Nodo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrdenRequest extends FormRequest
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
                Rule::exists('nodos', 'id')->where(
                    fn ($query) => $query
                        ->where('tenant_id', $tenantId)
                        ->where('tipo', 'finca'),
                ),
                function (string $attribute, mixed $value, Closure $fail) use ($tenantId): void {
                    $hasFinquero = Nodo::query()
                        ->where('tenant_id', $tenantId)
                        ->where('id', $value)
                        ->whereNotNull('finquero_id')
                        ->exists();

                    if (! $hasFinquero) {
                        $fail('La finca seleccionada debe tener un finquero asociado.');
                    }
                },
            ],
            'qq_estimados' => ['required', 'gt:0', ...ValidationRules::decimal(10)],
            'fecha_prevista' => ['required', 'date'],
            'precio_pactado' => ['nullable', 'min:0', ...ValidationRules::decimal(12)],
        ];
    }
}
