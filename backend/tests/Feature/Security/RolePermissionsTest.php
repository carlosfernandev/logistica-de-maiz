<?php

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Models\Territorio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(Tenant $tenant, string $role): string
    {
        $user = User::factory()->forTenant($tenant)->create(['rol' => $role]);

        return $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');
    }

    private function asToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_conductor_and_recolector_cannot_write_catalogs_or_camiones(): void
    {
        $tenant = Tenant::factory()->create();
        $territorio = Territorio::create([
            'provincia' => 'Guayas',
            'canton' => 'Daule',
            'parroquia' => 'Daule',
        ]);

        $conductorToken = $this->tokenFor($tenant, 'Conductor');
        $recolectorToken = $this->tokenFor($tenant, 'Recolector');
        $adminToken = $this->tokenFor($tenant, 'Admin');

        foreach ([$conductorToken, $recolectorToken] as $token) {
            $this->asToken($token)->postJson('/api/nodos', [
                'territorio_id' => $territorio->id,
                'nombre' => 'Bodega No Autorizada',
                'tipo' => 'centro_acopio',
            ])->assertForbidden();

            $this->asToken($token)->putJson('/api/nodos/1', ['nombre' => 'X'])->assertForbidden();
            $this->asToken($token)->deleteJson('/api/nodos/1')->assertForbidden();

            $this->asToken($token)->postJson('/api/finqueros', ['nombre' => 'Finquero X'])->assertForbidden();
            $this->asToken($token)->putJson('/api/finqueros/1', ['nombre' => 'X'])->assertForbidden();
            $this->asToken($token)->deleteJson('/api/finqueros/1')->assertForbidden();

            $this->asToken($token)->postJson('/api/compradores', ['nombre' => 'Comprador X'])->assertForbidden();
            $this->asToken($token)->putJson('/api/compradores/1', ['nombre' => 'X'])->assertForbidden();
            $this->asToken($token)->deleteJson('/api/compradores/1')->assertForbidden();

            $this->asToken($token)->postJson('/api/camiones', [
                'placa' => 'ABC-1234',
                'capacidad_qq' => 100,
            ])->assertForbidden();
            $this->asToken($token)->putJson('/api/camiones/1', ['capacidad_qq' => 120])->assertForbidden();
            $this->asToken($token)->deleteJson('/api/camiones/1')->assertForbidden();
        }

        // Admin is allowed to write catalogs.
        $this->asToken($adminToken)->postJson('/api/camiones', [
            'placa' => 'GBA-1234',
            'capacidad_qq' => 150,
        ])->assertCreated();
    }

    public function test_viajes_enforce_role_permissions_for_create_read_and_close(): void
    {
        $tenant = Tenant::factory()->create();
        $jefeToken = $this->tokenFor($tenant, 'Jefe');
        $adminToken = $this->tokenFor($tenant, 'Admin');
        $recolectorToken = $this->tokenFor($tenant, 'Recolector');
        $conductorToken = $this->tokenFor($tenant, 'Conductor');

        foreach ([$adminToken, $recolectorToken, $conductorToken] as $token) {
            $this->asToken($token)->postJson('/api/viajes', [])->assertForbidden();
        }

        $this->asToken($recolectorToken)->getJson('/api/viajes/999')->assertForbidden();

        foreach ([$adminToken, $recolectorToken] as $token) {
            $this->asToken($token)->putJson('/api/viajes/999/cerrar', ['peso_entregado' => 10])->assertForbidden();
        }

        // Jefe and Conductor pass role middleware on show/close (404 because viaje 999 does not exist).
        $this->asToken($jefeToken)->getJson('/api/viajes/999')->assertNotFound();
        $this->asToken($conductorToken)->getJson('/api/viajes/999')->assertNotFound();
        $this->asToken($conductorToken)->putJson('/api/viajes/999/cerrar', ['peso_entregado' => 10])->assertNotFound();
    }

    public function test_only_jefe_can_adjust_inventory_and_conductor_cannot_read_inventory(): void
    {
        $tenant = Tenant::factory()->create();
        $jefeToken = $this->tokenFor($tenant, 'Jefe');
        $adminToken = $this->tokenFor($tenant, 'Admin');
        $recolectorToken = $this->tokenFor($tenant, 'Recolector');
        $conductorToken = $this->tokenFor($tenant, 'Conductor');

        $this->asToken($conductorToken)->getJson('/api/inventario')->assertForbidden();
        $this->asToken($jefeToken)->getJson('/api/inventario')->assertOk();
        $this->asToken($recolectorToken)->getJson('/api/inventario')->assertOk();

        foreach ([$adminToken, $recolectorToken, $conductorToken] as $token) {
            $this->asToken($token)->postJson('/api/inventario/ajustes', [
                'nodo_id' => 1,
                'qq' => -5,
                'motivo' => 'Merma',
            ])->assertForbidden();
        }
    }

    public function test_pedidos_and_comprobantes_restrict_reads_to_jefe_and_admin_and_ordenes_to_jefe_and_recolector(): void
    {
        $tenant = Tenant::factory()->create();
        $jefeToken = $this->tokenFor($tenant, 'Jefe');
        $adminToken = $this->tokenFor($tenant, 'Admin');
        $recolectorToken = $this->tokenFor($tenant, 'Recolector');
        $conductorToken = $this->tokenFor($tenant, 'Conductor');

        foreach ([$recolectorToken, $conductorToken] as $token) {
            $this->asToken($token)->getJson('/api/pedidos')->assertForbidden();
            $this->asToken($token)->getJson('/api/pedidos/999')->assertForbidden();
            $this->asToken($token)->getJson('/api/pedidos/999/comprobante')->assertForbidden();
        }

        $this->asToken($jefeToken)->getJson('/api/pedidos')->assertOk();
        $this->asToken($adminToken)->getJson('/api/pedidos')->assertOk();
        $this->asToken($adminToken)->postJson('/api/pedidos', [])->assertForbidden();

        $this->asToken($conductorToken)->getJson('/api/ordenes')->assertForbidden();
        $this->asToken($adminToken)->getJson('/api/ordenes')->assertForbidden();
        $this->asToken($recolectorToken)->getJson('/api/ordenes')->assertOk();
    }
}
