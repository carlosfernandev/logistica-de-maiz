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
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BE06InventarioTest extends TestCase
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

    private function makeNodo(Tenant $tenant, Territorio $territorio, string $tipo = 'acopio'): Nodo
    {
        return Nodo::create([
            'tenant_id' => $tenant->id,
            'territorio_id' => $territorio->id,
            'nombre' => 'Nodo '.uniqid(),
            'tipo' => $tipo,
        ]);
    }

    private function stockOf(array $nodos, int $nodoId): ?string
    {
        $nodo = collect($nodos)->firstWhere('nodo_id', $nodoId);

        return $nodo['stock_qq'] ?? null;
    }

    public function test_inventory_reports_stock_after_entry_and_exit(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $nodo = $this->makeNodo($tenant, $this->makeTerritorio());

        $service = app(InventarioService::class);
        $service->registrarEntrada($nodo->id, 100, $jefe, 'Compra');
        $service->registrarSalida($nodo->id, 40, $jefe, 'Despacho');

        $response = $this->requestAs($this->login($jefe))
            ->getJson('/api/inventario')
            ->assertOk()
            ->assertJsonPath('stock_total', '60.00')
            ->assertJsonPath('total_en_transito', '0.00');

        $this->assertSame('60.00', $this->stockOf($response->json('nodos'), $nodo->id));
    }

    public function test_adjustment_requires_motivo_and_updates_stock(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $nodo = $this->makeNodo($tenant, $this->makeTerritorio());
        $token = $this->login($jefe);

        $this->requestAs($token)
            ->postJson('/api/inventario/ajustes', ['nodo_id' => $nodo->id, 'qq' => 10])
            ->assertStatus(422)
            ->assertJsonValidationErrors('motivo');

        $this->requestAs($token)
            ->postJson('/api/inventario/ajustes', [
                'nodo_id' => $nodo->id,
                'qq' => 0,
                'motivo' => 'Nada',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('qq');

        $this->requestAs($token)
            ->postJson('/api/inventario/ajustes', [
                'nodo_id' => $nodo->id,
                'qq' => 10,
                'motivo' => 'Conteo físico',
            ])
            ->assertCreated()
            ->assertJsonPath('tipo', 'ajuste')
            ->assertJsonPath('qq', '10.00')
            ->assertJsonPath('motivo', 'Conteo físico');

        $this->requestAs($token)
            ->postJson('/api/inventario/ajustes', [
                'nodo_id' => $nodo->id,
                'qq' => -4,
                'motivo' => 'Merma por humedad',
            ])
            ->assertCreated();

        $response = $this->requestAs($token)->getJson('/api/inventario')->assertOk();

        $this->assertSame('6.00', $this->stockOf($response->json('nodos'), $nodo->id));
    }

    public function test_inventory_and_adjustments_are_tenant_scoped(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $jefeA = $this->makeUser($tenantA, 'Jefe');
        $jefeB = $this->makeUser($tenantB, 'Jefe');
        $territorio = $this->makeTerritorio();
        $nodoA = $this->makeNodo($tenantA, $territorio);
        $nodoB = $this->makeNodo($tenantB, $territorio);

        app(InventarioService::class)->registrarEntrada($nodoA->id, 50, $jefeA, 'Compra');

        $tokenB = $this->login($jefeB);

        $this->requestAs($tokenB)
            ->postJson('/api/inventario/ajustes', [
                'nodo_id' => $nodoA->id,
                'qq' => 5,
                'motivo' => 'Intruso',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nodo_id');

        $response = $this->requestAs($tokenB)->getJson('/api/inventario')->assertOk();

        $this->assertCount(1, $response->json('nodos'));
        $this->assertSame('0.00', $this->stockOf($response->json('nodos'), $nodoB->id));
        $this->assertNull($this->stockOf($response->json('nodos'), $nodoA->id));
        $this->assertSame('0.00', $response->json('stock_total'));
    }

    public function test_reversa_restores_stock_and_cannot_be_repeated(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $nodo = $this->makeNodo($tenant, $this->makeTerritorio());

        $service = app(InventarioService::class);
        $context = app(\App\Support\TenantContext::class);

        $salida = $context->run($tenant->id, function () use ($service, $nodo, $jefe) {
            $service->registrarEntrada($nodo->id, 100, $jefe, 'Compra');

            return $service->registrarSalida($nodo->id, 40, $jefe, 'Despacho');
        });

        $response = $this->requestAs($this->login($jefe))->getJson('/api/inventario')->assertOk();
        $this->assertSame('60.00', $this->stockOf($response->json('nodos'), $nodo->id));

        $context->run($tenant->id, fn () => $service->registrarReversa($salida, $jefe, 'Despacho anulado'));

        $response = $this->requestAs($this->login($jefe))->getJson('/api/inventario')->assertOk();
        $this->assertSame('100.00', $this->stockOf($response->json('nodos'), $nodo->id));

        $this->expectException(ValidationException::class);
        $context->run(
            $tenant->id,
            fn () => $service->registrarReversa($salida->fresh(), $jefe, 'Doble reversa'),
        );
    }

    public function test_total_en_transito_counts_only_open_trips(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $conductor = $this->makeUser($tenant, 'Conductor');
        $territorio = $this->makeTerritorio();
        $finquero = Finquero::create([
            'tenant_id' => $tenant->id,
            'nombre' => 'Finquero '.uniqid(),
        ]);
        $finca = $this->makeNodo($tenant, $territorio, 'finca');
        $finca->update(['finquero_id' => $finquero->id]);

        $orden = OrdenRecoleccion::create([
            'tenant_id' => $tenant->id,
            'nodo_id' => $finca->id,
            'qq_estimados' => 50,
            'fecha_prevista' => '2026-12-10',
            'estado' => 'concretada',
        ]);

        $recepcion = Recepcion::create([
            'tenant_id' => $tenant->id,
            'orden_recoleccion_id' => $orden->id,
            'nodo_id' => $finca->id,
            'qq_reales' => 50,
            'humedad' => 13,
            'impurezas' => 1,
            'fecha_hora_real' => now(),
        ]);

        $camion = Camion::create([
            'tenant_id' => $tenant->id,
            'placa' => 'PBA-3000',
            'capacidad_qq' => 100,
        ]);

        $viaje = Viaje::create([
            'tenant_id' => $tenant->id,
            'camion_id' => $camion->id,
            'conductor_id' => $conductor->id,
            'fecha' => '2026-12-04',
            'estado' => 'Abierto',
            'gastos_total' => 0,
        ]);

        $recepcion->update(['viaje_id' => $viaje->id]);

        $this->requestAs($this->login($jefe))
            ->getJson('/api/inventario')
            ->assertOk()
            ->assertJsonPath('total_en_transito', '50.00');

        $viaje->update(['estado' => 'Cerrado']);

        $this->requestAs($this->login($jefe))
            ->getJson('/api/inventario')
            ->assertOk()
            ->assertJsonPath('total_en_transito', '0.00');
    }
}
