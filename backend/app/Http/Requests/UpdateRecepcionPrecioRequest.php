<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRecepcionPrecioRequest extends FormRequest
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
            'precio_final' => ['required', 'min:0', ...ValidationRules::decimal(12)],
            'confirmar_fuera_banda' => ['sometimes', 'boolean'],
        ];
    }
}
