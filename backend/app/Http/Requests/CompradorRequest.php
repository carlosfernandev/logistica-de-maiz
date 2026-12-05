<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class CompradorRequest extends FormRequest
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
            'nombre' => ['required', ...ValidationRules::descriptiveText()],
            'telefono' => ['nullable', ...ValidationRules::phone()],
            'punto_entrega' => ['nullable', ...ValidationRules::descriptiveText()],
        ];
    }
}
