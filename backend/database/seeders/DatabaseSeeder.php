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
        ])->map(fn (array $data) => Territorio::create($data));

        $tenants = collect([
            ['nombre' => 'Tenant A', 'ruc' => '1790000000001', 'contacto' => 'Administración Tenant A'],
            ['nombre' => 'Tenant B', 'ruc' => '1790000000002', 'contacto' => 'Administración Tenant B'],
        ])->map(fn (array $data) => Tenant::create($data + [
            'precio_base' => 17.45,
            'precio_piso' => 17.45,
            'precio_techo' => 19.61,
        ]));

        $roles = ['Jefe', 'Recolector', 'Conductor', 'Admin'];

        foreach ($tenants as $tenant) {
            $context->run($tenant->id, function () use ($tenant, $roles, $territorios): void {
                $slug = Str::slug($tenant->nombre);

                foreach ($roles as $rol) {
                    User::factory()->forTenant($tenant)->create([
                        'name' => "{$rol} {$tenant->nombre}",
                        'email' => strtolower($rol).".{$slug}@maiz.test",
                        'rol' => $rol,
                    ]);
                }

                $finquero = Finquero::create([
                    'tenant_id' => $tenant->id,
                    'nombre' => "Finquero {$tenant->nombre}",
                    'telefono' => '0999999999',
                ]);

                Nodo::create([
                    'tenant_id' => $tenant->id,
                    'territorio_id' => $territorios[0]->id,
                    'finquero_id' => $finquero->id,
                    'nombre' => "Finca {$tenant->nombre}",
                    'tipo' => 'finca',
                    'coordenadas' => '-0.2500,-79.1700',
                ]);

                Nodo::create([
                    'tenant_id' => $tenant->id,
                    'territorio_id' => $territorios[1]->id,
                    'finquero_id' => null,
                    'nombre' => "Acopio {$tenant->nombre}",
                    'tipo' => 'acopio',
                    'coordenadas' => '-0.0100,-79.3900',
                ]);

                Comprador::create([
                    'tenant_id' => $tenant->id,
                    'nombre' => "Comprador {$tenant->nombre}",
                    'telefono' => '0988888888',
                    'punto_entrega' => "Bodega {$tenant->nombre}",
                ]);
            });
        }
    }
}
