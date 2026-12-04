<?php

namespace App\Http\Requests;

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
            'precio_base' => ['required', 'numeric', 'min:0'],
            'precio_piso' => ['required', 'numeric', 'min:0'],
            'precio_techo' => ['required', 'numeric', 'min:0', 'gte:precio_piso'],
        ];
    }
}
