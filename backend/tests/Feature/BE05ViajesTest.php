<?php

namespace Tests\Feature;

use App\Models\Camion;
use App\Models\Finquero;
use App\Models\Nodo;
use App\Models\OrdenRecoleccion;
use App\Models\Recepcion;
use App\Models\Tenant;
use App\Models\Territorio;
use App\Models\User;
use App\Models\Viaje;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BE05ViajesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Tenant $tenant, string $rol): User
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

    private function requestAs(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function makeTerritorio(): Territorio
    {
        return Territorio::create([
            'provincia' => 'Pichincha',
            'canton' => 'Quito',
            'parroquia' => 'La Magdalena',
        ]);
    }

    private function makeFinquero(Tenant $tenant): Finquero
    {
        return Finquero::create([
            'tenant_id' => $tenant->id,
            'nombre' => 'Finquero '.uniqid(),
            'telefono' => '0999999999',
        ]);
    }

    private function makeFinca(Tenant $tenant, Territorio $territorio, Finquero $finquero): Nodo
    {
        return Nodo::create([
            'tenant_id' => $tenant->id,
            'territorio_id' => $territorio->id,
            'finquero_id' => $finquero->id,
            'nombre' => 'Finca '.uniqid(),
            'tipo' => 'finca',
        ]);
    }

    private function makeRecepcion(Tenant $tenant, Nodo $finca, string $qq): Recepcion
    {
        $orden = OrdenRecoleccion::create([
            'tenant_id' => $tenant->id,
            'nodo_id' => $finca->id,
            'qq_estimados' => (float) $qq,
            'fecha_prevista' => '2026-12-10',
            'precio_pactado' => 17.45,
            'estado' => 'concretada',
        ]);

        return Recepcion::create([
            'tenant_id' => $tenant->id,
            'orden_recoleccion_id' => $orden->id,
            'nodo_id' => $finca->id,
            'qq_reales' => $qq,
            'humedad' => 13,
            'impurezas' => 1,
            'fecha_hora_real' => now(),
        ]);
    }

    public function test_camion_crud_is_tenant_scoped(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $jefeA = $this->makeUser($tenantA, 'Jefe');
        $jefeB = $this->makeUser($tenantB, 'Jefe');

        $tokenA = $this->login($jefeA);
        $tokenB = $this->login($jefeB);

        $camionId = $this->requestAs($tokenA)
            ->postJson('/api/camiones', ['placa' => 'PBA-4521', 'capacidad_qq' => 100])
            ->assertCreated()
            ->assertJsonPath('placa', 'PBA-4521')
            ->assertJsonPath('capacidad_qq', '100.00')
            ->json('id');

        $this->requestAs($tokenA)->getJson('/api/camiones')->assertOk()->assertJsonCount(1);

        $this->requestAs($tokenA)
            ->postJson('/api/camiones', ['placa' => 'PBA-4521', 'capacidad_qq' => 80])
            ->assertStatus(422)
            ->assertJsonValidationErrors('placa');

        $this->requestAs($tokenA)
            ->putJson('/api/camiones/'.$camionId, ['placa' => 'PBA-4521', 'capacidad_qq' => 120])
            ->assertOk()
            ->assertJsonPath('capacidad_qq', '120.00');

        $this->requestAs($tokenB)
            ->postJson('/api/camiones', ['placa' => 'PBA-4521', 'capacidad_qq' => 90])
            ->assertCreated();

        $this->requestAs($tokenB)->getJson('/api/camiones/'.$camionId)->assertNotFound();
    }

    public function test_viaje_reports_overweight_load(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $conductor = $this->makeUser($tenant, 'Conductor');
        $territorio = $this->makeTerritorio();
        $finquero = $this->makeFinquero($tenant);
        $finca = $this->makeFinca($tenant, $territorio, $finquero);

        $token = $this->login($jefe);
        $camionId = $this->requestAs($token)
            ->postJson('/api/camiones', ['placa' => 'PBA-0001', 'capacidad_qq' => 100])
            ->assertCreated()
            ->json('id');

        $recepciones = collect(['60.00', '30.00', '25.00'])
            ->map(fn (string $qq) => $this->makeRecepcion($tenant, $finca, $qq));

        $viajeId = $this->requestAs($token)
            ->postJson('/api/viajes', [
                'camion_id' => $camionId,
                'conductor_id' => $conductor->id,
                'fecha' => '2026-12-04',
                'recepcion_ids' => $recepciones->pluck('id')->all(),
            ])
            ->assertCreated()
            ->assertJsonPath('estado', 'Abierto')
            ->assertJsonPath('carga_total', '115.00')
            ->assertJsonPath('capacidad_qq', '100.00')
            ->assertJsonPath('excede_capacidad', true)
            ->assertJsonPath('exceso_qq', '15.00')
            ->json('id');

        $this->assertSame(3, $recepciones->filter(
            fn (Recepcion $recepcion) => $recepcion->fresh()->viaje_id === $viajeId,
        )->count());

        $this->requestAs($token)
            ->getJson('/api/viajes/'.$viajeId)
            ->assertOk()
            ->assertJsonPath('carga_total', '115.00')
            ->assertJsonPath('excede_capacidad', true)
            ->assertJsonPath('exceso_qq', '15.00')
            ->assertJsonCount(3, 'recepciones');
    }

    public function test_close_viaje_calculates_merma(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $conductor = $this->makeUser($tenant, 'Conductor');
        $territorio = $this->makeTerritorio();
        $finquero = $this->makeFinquero($tenant);
        $finca = $this->makeFinca($tenant, $territorio, $finquero);

        $token = $this->login($jefe);
        $camionId = $this->requestAs($token)
            ->postJson('/api/camiones', ['placa' => 'PBA-0002', 'capacidad_qq' => 150])
            ->assertCreated()
            ->json('id');

        $recepcion = $this->makeRecepcion($tenant, $finca, '100.00');

        $viajeId = $this->requestAs($token)
            ->postJson('/api/viajes', [
                'camion_id' => $camionId,
                'conductor_id' => $conductor->id,
                'fecha' => '2026-12-04',
                'recepcion_ids' => [$recepcion->id],
            ])
            ->assertCreated()
            ->assertJsonPath('merma', null)
            ->json('id');

        $this->requestAs($token)
            ->putJson('/api/viajes/'.$viajeId.'/cerrar', ['peso_entregado' => 98])
            ->assertOk()
            ->assertJsonPath('estado', 'Cerrado')
            ->assertJsonPath('peso_entregado', '98.00')
            ->assertJsonPath('merma', '2.00');

        $this->assertDatabaseHas('viajes', [
            'id' => $viajeId,
            'estado' => 'Cerrado',
            'peso_entregado' => '98.00',
            'merma' => '2.00',
        ]);

        $this->requestAs($token)
            ->putJson('/api/viajes/'.$viajeId.'/cerrar', ['peso_entregado' => 98])
            ->assertStatus(422);
    }

    public function test_viaje_validates_receptions_and_is_isolated_between_tenants(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $jefeA = $this->makeUser($tenantA, 'Jefe');
        $jefeB = $this->makeUser($tenantB, 'Jefe');
        $conductorA = $this->makeUser($tenantA, 'Conductor');
        $conductorB = $this->makeUser($tenantB, 'Conductor');
        $territorio = $this->makeTerritorio();
        $finqueroA = $this->makeFinquero($tenantA);
        $fincaA = $this->makeFinca($tenantA, $territorio, $finqueroA);
        $recepcionA = $this->makeRecepcion($tenantA, $fincaA, '50.00');

        $tokenA = $this->login($jefeA);
        $tokenB = $this->login($jefeB);

        $camionA = $this->requestAs($tokenA)
            ->postJson('/api/camiones', ['placa' => 'PBA-1000', 'capacidad_qq' => 100])
            ->assertCreated()
            ->json('id');

        $this->requestAs($tokenA)
            ->postJson('/api/viajes', [
                'camion_id' => $camionA,
                'conductor_id' => $conductorA->id,
                'fecha' => '2026-12-04',
                'recepcion_ids' => [],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('recepcion_ids');

        $this->requestAs($tokenB)
            ->postJson('/api/viajes', [
                'camion_id' => $camionA,
                'conductor_id' => $conductorA->id,
                'fecha' => '2026-12-04',
                'recepcion_ids' => [$recepcionA->id],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['camion_id', 'conductor_id', 'recepcion_ids.0']);

        $viajeId = $this->requestAs($tokenA)
            ->postJson('/api/viajes', [
                'camion_id' => $camionA,
                'conductor_id' => $conductorA->id,
                'fecha' => '2026-12-04',
                'recepcion_ids' => [$recepcionA->id],
            ])
            ->assertCreated()
            ->json('id');

        $this->requestAs($tokenA)
            ->postJson('/api/viajes', [
                'camion_id' => $camionA,
                'conductor_id' => $conductorA->id,
                'fecha' => '2026-12-05',
                'recepcion_ids' => [$recepcionA->id],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('recepcion_ids.0');

        $this->requestAs($tokenB)->getJson('/api/viajes/'.$viajeId)->assertNotFound();
        $this->requestAs($tokenB)
            ->putJson('/api/viajes/'.$viajeId.'/cerrar', ['peso_entregado' => 50])
            ->assertNotFound();

        app(\App\Support\TenantContext::class)->withoutTenantScope(function (): void {
            $this->assertSame(1, Viaje::count());
            $this->assertSame(1, Camion::count());
        });
    }

    public function test_close_requires_at_least_one_reception(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $conductor = $this->makeUser($tenant, 'Conductor');

        $token = $this->login($jefe);
        $camionId = $this->requestAs($token)
            ->postJson('/api/camiones', ['placa' => 'PBA-2000', 'capacidad_qq' => 100])
            ->assertCreated()
            ->json('id');

        $viaje = Viaje::create([
            'tenant_id' => $tenant->id,
            'camion_id' => $camionId,
            'conductor_id' => $conductor->id,
            'fecha' => '2026-12-04',
            'estado' => 'Abierto',
            'gastos_total' => 0,
        ]);

        $this->requestAs($token)
            ->putJson('/api/viajes/'.$viaje->id.'/cerrar', ['peso_entregado' => 10])
            ->assertStatus(422);
    }
}
