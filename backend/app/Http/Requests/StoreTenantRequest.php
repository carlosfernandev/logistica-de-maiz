<?php

namespace App\Http\Requests;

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
            'nombre' => ['required', 'string', 'max:255'],
            'ruc' => ['required', 'string', 'max:13', 'unique:tenants,ruc'],
            'contacto' => ['nullable', 'string', 'max:255'],
            'precio_base' => ['nullable', 'numeric', 'min:0'],
            'precio_piso' => ['nullable', 'numeric', 'min:0'],
            'precio_techo' => ['nullable', 'numeric', 'min:0'],
            'admin.name' => ['required', 'string', 'max:255'],
            'admin.email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'admin.password' => ['required', 'string', 'min:8'],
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
