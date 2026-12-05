<?php

namespace App\Http\Requests;

use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreTenantRequest extends FormRequest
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
            'ruc' => ['required', ...ValidationRules::ruc(), 'unique:tenants,ruc'],
            'contacto' => ['nullable', ...ValidationRules::descriptiveText()],
            'precio_base' => ['nullable', 'min:0', ...ValidationRules::decimal(12)],
            'precio_piso' => ['nullable', 'min:0', ...ValidationRules::decimal(12)],
            'precio_techo' => ['nullable', 'min:0', ...ValidationRules::decimal(12)],
            'admin.name' => ['required', ...ValidationRules::personName()],
            'admin.email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'admin.password' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $admin = (array) $this->input('admin', []);

        if (isset($admin['email'])) {
            $admin['email'] = mb_strtolower((string) $admin['email']);
            $this->merge(['admin' => $admin]);
        }
    }
}
