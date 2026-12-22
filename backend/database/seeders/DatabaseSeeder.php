<?php

namespace Database\Seeders;

use App\Models\Comprador;
use App\Models\Finquero;
use App\Models\Nodo;
use App\Models\Tenant;
use App\Models\Territorio;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $context = app(TenantContext::class);

        // Shared, read-only catalog (no tenant_id).
        $territorios = collect([
            ['provincia' => 'Santo Domingo de los Tsáchilas', 'canton' => 'Santo Domingo', 'parroquia' => 'La Unión'],
            ['provincia' => 'Santo Domingo de los Tsáchilas', 'canton' => 'La Concordia', 'parroquia' => 'La Concordia'],
            ['provincia' => 'Santo Domingo de los Tsáchilas', 'canton' => 'Santo Domingo', 'parroquia' => 'Santo Domingo'],
        ])->map(fn (array $data) => Territorio::firstOrCreate($data));

        $tenants = collect([
            ['nombre' => 'Tenant A', 'ruc' => '1790000000001', 'contacto' => 'Administración Tenant A'],
            ['nombre' => 'Tenant B', 'ruc' => '1790000000002', 'contacto' => 'Administración Tenant B'],
        ])->map(fn (array $data) => Tenant::firstOrCreate(
            ['ruc' => $data['ruc']],
            $data + [
                'precio_base' => 17.45,
                'precio_piso' => 17.45,
                'precio_techo' => 19.61,
            ]
        ));

        $roles = ['Jefe', 'Recolector', 'Conductor', 'Admin'];
        $defaultPassword = Hash::make('password');

        foreach ($tenants as $tenant) {
            $context->run($tenant->id, function () use ($tenant, $roles, $territorios, $defaultPassword): void {
                $slug = Str::slug($tenant->nombre);

                foreach ($roles as $rol) {
                    $email = strtolower($rol).".{$slug}@maiz.test";

                    User::firstOrCreate(
                        ['email' => $email],
                        [
                            'tenant_id' => $tenant->id,
                            'name' => "{$rol} {$tenant->nombre}",
                            'email_verified_at' => now(),
                            'password' => $defaultPassword,
                            'rol' => $rol,
                            'activo' => true,
                            'remember_token' => Str::random(10),
                        ]
                    );
                }

                $finquero = Finquero::firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'nombre' => "Finquero {$tenant->nombre}",
                    ],
                    [
                        'telefono' => '0999999999',
                    ]
                );

                Nodo::firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'nombre' => "Finca {$tenant->nombre}",
                    ],
                    [
                        'territorio_id' => $territorios[0]->id,
                        'finquero_id' => $finquero->id,
                        'tipo' => 'finca',
                        'coordenadas' => '-0.2500,-79.1700',
                    ]
                );

                Nodo::firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'nombre' => "Acopio {$tenant->nombre}",
                    ],
                    [
                        'territorio_id' => $territorios[1]->id,
                        'finquero_id' => null,
                        'tipo' => 'acopio',
                        'coordenadas' => '-0.0100,-79.3900',
                    ]
                );

                Comprador::firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'nombre' => "Comprador {$tenant->nombre}",
                    ],
                    [
                        'telefono' => '0988888888',
                        'punto_entrega' => "Bodega {$tenant->nombre}",
                    ]
                );
            });
        }
    }
}
