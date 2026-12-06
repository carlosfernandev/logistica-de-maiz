<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'Admin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', ...ValidationRules::personName()],
            // Admin can only assign operational roles; privileged roles cannot be escalated.
            'rol' => ['sometimes', 'required', Rule::in(['Recolector', 'Conductor'])],
            'activo' => ['sometimes', 'required', 'boolean'],
        ];
    }
}
