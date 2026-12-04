<?php

namespace App\Http\Requests;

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
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:255'],
            'punto_entrega' => ['nullable', 'string', 'max:255'],
        ];
    }
}
