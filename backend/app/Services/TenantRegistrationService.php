<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TenantRegistrationService
{
    /**
     * Register a tenant together with its first Jefe user.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: Tenant, 1: User}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $tenant = Tenant::create([
                'nombre' => $data['nombre'],
                'ruc' => $data['ruc'],
                'contacto' => $data['contacto'] ?? null,
                'precio_base' => $data['precio_base'] ?? null,
                'precio_piso' => $data['precio_piso'] ?? null,
                'precio_techo' => $data['precio_techo'] ?? null,
            ]);

            $admin = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['admin']['name'],
                'email' => $data['admin']['email'],
                'password' => $data['admin']['password'],
                'rol' => 'Jefe',
            ]);

            return [$tenant, $admin];
        });
    }
}
