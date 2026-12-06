<?php

namespace App\Http\Requests;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use App\Support\ValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Validator;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $configuredToken = (string) config('services.onboarding.invite_token', '');

        if ($configuredToken === '') {
            return true;
        }

        $providedToken = (string) $this->header('X-Onboarding-Token', '');

        if ($providedToken === '' || ! hash_equals($configuredToken, $providedToken)) {
            Log::warning('tenants.registration.rejected_invite_token', [
                'ip' => $this->ip(),
            ]);

            return false;
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', ...ValidationRules::descriptiveText()],
            'ruc' => ['required', ...ValidationRules::ruc()],
            'contacto' => ['nullable', ...ValidationRules::descriptiveText()],
            'precio_base' => ['nullable', 'min:0', ...ValidationRules::decimal(12)],
            'precio_piso' => ['nullable', 'min:0', ...ValidationRules::decimal(12)],
            'precio_techo' => ['nullable', 'min:0', ...ValidationRules::decimal(12)],
            'admin.name' => ['required', ...ValidationRules::personName()],
            'admin.email' => ['required', 'string', 'email', 'max:255'],
            'admin.password' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $ruc = (string) $this->input('ruc');
                $email = (string) $this->input('admin.email');

                $rucExists = Tenant::where('ruc', $ruc)->exists();
                $emailExists = app(TenantContext::class)->withoutTenantScope(
                    fn (): bool => User::where('email', $email)->exists(),
                );

                // Generic error key/message avoids disclosing whether RUC or email is registered.
                if ($rucExists || $emailExists) {
                    Log::warning('tenants.registration.conflict', [
                        'ip' => $this->ip(),
                    ]);
                    $validator->errors()->add(
                        'registro',
                        'No fue posible completar el registro con los datos proporcionados.',
                    );
                }
            },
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
