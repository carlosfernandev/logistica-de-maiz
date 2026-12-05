<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantPricesRequest extends FormRequest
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
        return [
            'precio_base' => ['required', 'min:0', ...ValidationRules::decimal(12)],
            'precio_piso' => ['required', 'min:0', ...ValidationRules::decimal(12)],
            'precio_techo' => ['required', 'min:0', 'gte:precio_piso', ...ValidationRules::decimal(12)],
        ];
    }
}
