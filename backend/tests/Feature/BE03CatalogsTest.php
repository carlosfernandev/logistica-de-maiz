<?php

namespace Tests\Feature;

use App\Models\Finquero;
use App\Models\Nodo;
use App\Models\Tenant;
use App\Models\Territorio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BE03CatalogsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Tenant $tenant, string $rol = 'Jefe'): User
    {
        return User::factory()->forTenant($tenant)->create(['rol' => $rol]);
    }

    private function login(User $user): string
    {
        return $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');
    }

    /**
     * Sanctum caches the resolved user across simulated requests, so the guards
     * are flushed before switching tokens inside a single test.
     */
    private function requestAs(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function makeTerritorio(string $provincia, string $canton, string $parroquia): Territorio
    {
        return Territorio::create([
            'provincia' => $provincia,
            'canton' => $canton,
            'parroquia' => $parroquia,
        ]);
    }

    private function makeNodo(Tenant $tenant, Territorio $territorio, array $attributes = []): Nodo
    {
        return Nodo::create(array_merge([
            'tenant_id' => $tenant->id,
            'territorio_id' => $territorio->id,
            'nombre' => 'Nodo '.uniqid(),
            'tipo' => 'acopio',
        ], $attributes));
    }

    private function makeFinquero(Tenant $tenant, array $attributes = []): Finquero
    {
        return Finquero::create(array_merge([
            'tenant_id' => $tenant->id,
            'nombre' => 'Finquero '.uniqid(),
        ], $attributes));
    }

    public function test_catalog_endpoints_require_authentication(): void
    {
        $this->getJson('/api/territorios')->assertStatus(401);
        $this->getJson('/api/nodos')->assertStatus(401);
        $this->getJson('/api/finqueros')->assertStatus(401);
        $this->getJson('/api/compradores')->assertStatus(401);
    }

    public function test_territorios_catalog_is_shared_between_tenants(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $this->makeTerritorio('Manabi', 'Manta', 'Tarqui');

        $tokenA = $this->login($this->makeUser($tenantA));
        $tokenB = $this->login($this->makeUser($tenantB));

        $fromA = $this->requestAs($tokenA)->getJson('/api/territorios')->assertOk();
        $fromB = $this->requestAs($tokenB)->getJson('/api/territorios')->assertOk();

        $this->assertSame($fromA->json(), $fromB->json());
        $fromA->assertJsonCount(2);
    }

    public function test_territorios_can_be_filtered_by_provincia_canton_or_parroquia(): void
    {
        $tenant = Tenant::factory()->create();
        $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $this->makeTerritorio('Manabi', 'Manta', 'Tarqui');
        $this->makeTerritorio('Guayas', 'Guayaquil', 'Tarqui');

        $token = $this->login($this->makeUser($tenant));

        $this->requestAs($token)
            ->getJson('/api/territorios?provincia=Pichincha')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.canton', 'Quito');

        $this->requestAs($token)
            ->getJson('/api/territorios?canton=Manta')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.provincia', 'Manabi');

        $this->requestAs($token)
            ->getJson('/api/territorios?parroquia=Tarqui')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.provincia', 'Guayas')
            ->assertJsonPath('1.provincia', 'Manabi');
    }

    public function test_nodo_crud_covers_every_type_and_filters(): void
    {
        $tenant = Tenant::factory()->create();
        $finquero = $this->makeFinquero($tenant);
        $quito = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $manta = $this->makeTerritorio('Manabi', 'Manta', 'Tarqui');

        $token = $this->login($this->makeUser($tenant));

        $this->requestAs($token)
            ->postJson('/api/nodos', [
                'nombre' => 'Finca La Esperanza',
                'tipo' => 'finca',
                'territorio_id' => $quito->id,
                'finquero_id' => $finquero->id,
                'coordenadas' => '-0.1807,-78.4678',
            ])
            ->assertCreated()
            ->assertJsonPath('tipo', 'finca')
            ->assertJsonPath('finquero.id', $finquero->id)
            ->assertJsonPath('territorio.id', $quito->id);

        $this->requestAs($token)
            ->postJson('/api/nodos', [
                'nombre' => 'Acopio Manta',
                'tipo' => 'acopio',
                'territorio_id' => $manta->id,
            ])
            ->assertCreated();

        $this->requestAs($token)
            ->postJson('/api/nodos', [
                'nombre' => 'Bodega Quito',
                'tipo' => 'bodega',
                'territorio_id' => $quito->id,
            ])
            ->assertCreated();

        $puntoVenta = $this->requestAs($token)
            ->postJson('/api/nodos', [
                'nombre' => 'Punto de Venta Centro',
                'tipo' => 'punto_venta',
                'territorio_id' => $quito->id,
            ])
            ->assertCreated()
            ->json('id');

        $this->requestAs($token)->getJson('/api/nodos')->assertOk()->assertJsonCount(4);

        $this->requestAs($token)
            ->getJson('/api/nodos?tipo=acopio')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre', 'Acopio Manta');

        $this->requestAs($token)
            ->getJson('/api/nodos?canton=Quito')
            ->assertOk()
            ->assertJsonCount(3);

        $this->requestAs($token)
            ->getJson('/api/nodos?parroquia=Tarqui')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre', 'Acopio Manta');

        $this->requestAs($token)
            ->getJson('/api/nodos?finquero_id='.$finquero->id)
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre', 'Finca La Esperanza');

        $this->requestAs($token)
            ->putJson('/api/nodos/'.$puntoVenta, [
                'nombre' => 'Punto de Venta Norte',
                'tipo' => 'punto_venta',
                'territorio_id' => $quito->id,
            ])
            ->assertOk()
            ->assertJsonPath('nombre', 'Punto de Venta Norte');

        $this->requestAs($token)
            ->deleteJson('/api/nodos/'.$puntoVenta)
            ->assertNoContent();

        $this->assertDatabaseMissing('nodos', ['id' => $puntoVenta]);
    }

    public function test_nodo_name_is_unique_only_within_the_same_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');

        $tokenA = $this->login($this->makeUser($tenantA));
        $tokenB = $this->login($this->makeUser($tenantB));

        $payload = [
            'nombre' => 'Centro Compartido',
            'tipo' => 'acopio',
            'territorio_id' => $territorio->id,
        ];

        $this->requestAs($tokenA)->postJson('/api/nodos', $payload)->assertCreated();
        $this->requestAs($tokenA)->postJson('/api/nodos', $payload)->assertStatus(422);

        $this->requestAs($tokenB)->postJson('/api/nodos', $payload)->assertCreated();
    }

    public function test_nodo_finquero_must_belong_to_active_tenant_and_only_for_finca(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $finqueroB = $this->makeFinquero($tenantB);
        $finqueroA = $this->makeFinquero($tenantA);

        $tokenA = $this->login($this->makeUser($tenantA));

        $this->requestAs($tokenA)
            ->postJson('/api/nodos', [
                'nombre' => 'Finca Ajena',
                'tipo' => 'finca',
                'territorio_id' => $territorio->id,
                'finquero_id' => $finqueroB->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('finquero_id');

        $this->requestAs($tokenA)
            ->postJson('/api/nodos', [
                'nombre' => 'Acopio con Finquero',
                'tipo' => 'acopio',
                'territorio_id' => $territorio->id,
                'finquero_id' => $finqueroA->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('finquero_id');

        $this->requestAs($tokenA)
            ->postJson('/api/nodos', [
                'nombre' => 'Finca Propia',
                'tipo' => 'finca',
                'territorio_id' => $territorio->id,
                'finquero_id' => $finqueroA->id,
            ])
            ->assertCreated();
    }

    public function test_nodos_are_isolated_between_tenants(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');

        $nodoA = $this->makeNodo($tenantA, $territorio, ['nombre' => 'Nodo A']);
        $this->makeNodo($tenantB, $territorio, ['nombre' => 'Nodo B']);

        $tokenA = $this->login($this->makeUser($tenantA));
        $tokenB = $this->login($this->makeUser($tenantB));

        $this->requestAs($tokenB)
            ->getJson('/api/nodos')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.nombre', 'Nodo B');

        $this->requestAs($tokenB)->getJson('/api/nodos/'.$nodoA->id)->assertNotFound();

        $this->requestAs($tokenB)
            ->putJson('/api/nodos/'.$nodoA->id, [
                'nombre' => 'Intruso',
                'tipo' => 'acopio',
                'territorio_id' => $territorio->id,
            ])
            ->assertNotFound();

        $this->requestAs($tokenB)->deleteJson('/api/nodos/'.$nodoA->id)->assertNotFound();

        $this->assertDatabaseHas('nodos', ['id' => $nodoA->id, 'nombre' => 'Nodo A']);
    }

    public function test_finquero_crud_synchronizes_finca_nodes(): void
    {
        $tenant = Tenant::factory()->create();
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $fincaUno = $this->makeNodo($tenant, $territorio, ['nombre' => 'Finca Uno', 'tipo' => 'finca']);
        $fincaDos = $this->makeNodo($tenant, $territorio, ['nombre' => 'Finca Dos', 'tipo' => 'finca']);

        $token = $this->login($this->makeUser($tenant));

        $finqueroId = $this->requestAs($token)
            ->postJson('/api/finqueros', [
                'nombre' => 'Don Manuel',
                'telefono' => '0999999999',
                'fincas' => [$fincaUno->id, $fincaDos->id],
            ])
            ->assertCreated()
            ->assertJsonPath('nombre', 'Don Manuel')
            ->assertJsonCount(2, 'nodos')
            ->json('id');

        $this->assertSame($finqueroId, $fincaUno->fresh()->finquero_id);
        $this->assertSame($finqueroId, $fincaDos->fresh()->finquero_id);

        $this->requestAs($token)->getJson('/api/finqueros')->assertOk()->assertJsonCount(1);

        $this->requestAs($token)
            ->putJson('/api/finqueros/'.$finqueroId, [
                'nombre' => 'Don Manuel Actualizado',
                'fincas' => [$fincaUno->id],
            ])
            ->assertOk()
            ->assertJsonPath('nombre', 'Don Manuel Actualizado')
            ->assertJsonCount(1, 'nodos');

        $this->assertSame($finqueroId, $fincaUno->fresh()->finquero_id);
        $this->assertNull($fincaDos->fresh()->finquero_id);

        $this->requestAs($token)->getJson('/api/finqueros/'.$finqueroId)->assertOk();

        $this->requestAs($token)->deleteJson('/api/finqueros/'.$finqueroId)->assertNoContent();

        $this->assertDatabaseMissing('finqueros', ['id' => $finqueroId]);
    }

    public function test_finqueros_are_isolated_between_tenants(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');

        $finqueroA = $this->makeFinquero($tenantA, ['nombre' => 'Finquero A']);
        $this->makeNodo($tenantA, $territorio, [
            'nombre' => 'Finca A',
            'tipo' => 'finca',
            'finquero_id' => $finqueroA->id,
        ]);

        $tokenB = $this->login($this->makeUser($tenantB));

        $this->requestAs($tokenB)->getJson('/api/finqueros')->assertOk()->assertJsonCount(0);
        $this->requestAs($tokenB)->getJson('/api/finqueros/'.$finqueroA->id)->assertNotFound();
        $this->requestAs($tokenB)
            ->putJson('/api/finqueros/'.$finqueroA->id, ['nombre' => 'Intruso'])
            ->assertNotFound();
        $this->requestAs($tokenB)->deleteJson('/api/finqueros/'.$finqueroA->id)->assertNotFound();

        $this->assertDatabaseHas('finqueros', ['id' => $finqueroA->id, 'nombre' => 'Finquero A']);
    }

    public function test_comprador_crud_and_tenant_isolation(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $tokenA = $this->login($this->makeUser($tenantA));
        $tokenB = $this->login($this->makeUser($tenantB));

        $compradorId = $this->requestAs($tokenA)
            ->postJson('/api/compradores', [
                'nombre' => 'Molinos del Norte',
                'telefono' => '022222222',
                'punto_entrega' => 'Planta Norte',
            ])
            ->assertCreated()
            ->assertJsonPath('nombre', 'Molinos del Norte')
            ->assertJsonPath('punto_entrega', 'Planta Norte')
            ->json('id');

        $this->requestAs($tokenA)->getJson('/api/compradores')->assertOk()->assertJsonCount(1);

        $this->requestAs($tokenA)
            ->putJson('/api/compradores/'.$compradorId, [
                'nombre' => 'Molinos del Sur',
                'telefono' => '022222222',
                'punto_entrega' => 'Planta Sur',
            ])
            ->assertOk()
            ->assertJsonPath('nombre', 'Molinos del Sur')
            ->assertJsonPath('punto_entrega', 'Planta Sur');

        $this->requestAs($tokenA)->getJson('/api/compradores/'.$compradorId)->assertOk();

        $this->requestAs($tokenB)->getJson('/api/compradores')->assertOk()->assertJsonCount(0);
        $this->requestAs($tokenB)->getJson('/api/compradores/'.$compradorId)->assertNotFound();

        $this->requestAs($tokenA)->deleteJson('/api/compradores/'.$compradorId)->assertNoContent();

        $this->assertDatabaseMissing('compradores', ['id' => $compradorId]);
    }
}
