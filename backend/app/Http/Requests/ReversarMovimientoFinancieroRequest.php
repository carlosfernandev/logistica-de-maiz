<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReversarMovimientoFinancieroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:3', 'max:255']];
    }
}
