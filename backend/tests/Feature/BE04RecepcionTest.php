<?php

namespace Tests\Feature;

use App\Models\CuentaFinanciera;
use App\Models\Finquero;
use App\Models\Nodo;
use App\Models\OrdenRecoleccion;
use App\Models\Recepcion;
use App\Models\Tenant;
use App\Models\Territorio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BE04RecepcionTest extends TestCase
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

    private function makeTerritorio(string $provincia, string $canton, string $parroquia): Territorio
    {
        return Territorio::create([
            'provincia' => $provincia,
            'canton' => $canton,
            'parroquia' => $parroquia,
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

    private function makeNodo(Tenant $tenant, Territorio $territorio, array $attributes = []): Nodo
    {
        return Nodo::create(array_merge([
            'tenant_id' => $tenant->id,
            'territorio_id' => $territorio->id,
            'nombre' => 'Nodo '.uniqid(),
            'tipo' => 'acopio',
        ], $attributes));
    }

    private function makeFinca(Tenant $tenant, Territorio $territorio, Finquero $finquero): Nodo
    {
        return $this->makeNodo($tenant, $territorio, [
            'nombre' => 'Finca '.uniqid(),
            'tipo' => 'finca',
            'finquero_id' => $finquero->id,
        ]);
    }

    private function makeOrden(Tenant $tenant, Nodo $finca, array $attributes = []): OrdenRecoleccion
    {
        return OrdenRecoleccion::create(array_merge([
            'tenant_id' => $tenant->id,
            'nodo_id' => $finca->id,
            'qq_estimados' => 60,
            'fecha_prevista' => '2026-12-10',
            'precio_pactado' => 17.45,
            'estado' => 'pendiente',
        ], $attributes));
    }

    private function makeRecepcion(Tenant $tenant, OrdenRecoleccion $orden, array $attributes = []): Recepcion
    {
        return Recepcion::create(array_merge([
            'tenant_id' => $tenant->id,
            'orden_recoleccion_id' => $orden->id,
            'nodo_id' => $orden->nodo_id,
            'qq_reales' => 40,
            'humedad' => 13,
            'impurezas' => 1,
            'fecha_hora_real' => now(),
        ], $attributes));
    }

    private function configurePrices(Tenant $tenant): void
    {
        $tenant->update([
            'precio_base' => 17.45,
            'precio_piso' => 17.45,
            'precio_techo' => 19.61,
        ]);
    }

    public function test_price_band_update_requires_jefe_and_validates_range(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $recolector = $this->makeUser($tenant, 'Recolector');

        $tokenRecolector = $this->login($recolector);
        $tokenJefe = $this->login($jefe);

        $this->requestAs($tokenRecolector)
            ->putJson('/api/tenant/precios', [
                'precio_base' => 17.45,
                'precio_piso' => 17.45,
                'precio_techo' => 19.61,
            ])
            ->assertStatus(403);

        $this->requestAs($tokenJefe)
            ->putJson('/api/tenant/precios', [
                'precio_base' => 17.45,
                'precio_piso' => 17.45,
                'precio_techo' => 19.61,
            ])
            ->assertOk()
            ->assertJsonPath('precio_piso', '17.45')
            ->assertJsonPath('precio_techo', '19.61');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'precio_piso' => '17.45',
            'precio_techo' => '19.61',
        ]);

        $this->requestAs($tokenJefe)
            ->putJson('/api/tenant/precios', [
                'precio_base' => 17.45,
                'precio_piso' => 20,
                'precio_techo' => 19,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('precio_techo');
    }

    public function test_jefe_creates_order_for_finca_with_finquero(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $recolector = $this->makeUser($tenant, 'Recolector');
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $finquero = $this->makeFinquero($tenant);
        $finca = $this->makeFinca($tenant, $territorio, $finquero);

        $tokenJefe = $this->login($jefe);
        $tokenRecolector = $this->login($recolector);

        $payload = [
            'nodo_id' => $finca->id,
            'qq_estimados' => 60,
            'fecha_prevista' => '2026-12-10',
            'precio_pactado' => 17.45,
        ];

        $this->requestAs($tokenRecolector)
            ->postJson('/api/ordenes', $payload)
            ->assertStatus(403);

        $this->requestAs($tokenJefe)
            ->postJson('/api/ordenes', $payload)
            ->assertCreated()
            ->assertJsonPath('estado', 'pendiente')
            ->assertJsonPath('nodo.id', $finca->id)
            ->assertJsonPath('nodo.finquero.id', $finquero->id)
            ->assertJsonPath('qq_estimados', '60.00')
            ->assertJsonPath('fecha_prevista', '2026-12-10');

        $acopio = $this->makeNodo($tenant, $territorio, ['tipo' => 'acopio']);

        $this->requestAs($tokenJefe)
            ->postJson('/api/ordenes', array_merge($payload, ['nodo_id' => $acopio->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nodo_id');

        $fincaSinFinquero = $this->makeNodo($tenant, $territorio, ['tipo' => 'finca']);

        $this->requestAs($tokenJefe)
            ->postJson('/api/ordenes', array_merge($payload, ['nodo_id' => $fincaSinFinquero->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('nodo_id');
    }

    public function test_orders_can_be_grouped_by_canton(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $finquero = $this->makeFinquero($tenant);
        $quito = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $manta = $this->makeTerritorio('Manabi', 'Manta', 'Tarqui');

        $this->makeOrden($tenant, $this->makeFinca($tenant, $quito, $finquero));
        $this->makeOrden($tenant, $this->makeFinca($tenant, $manta, $finquero));

        $token = $this->login($jefe);

        $this->requestAs($token)->getJson('/api/ordenes')->assertOk()->assertJsonCount(2);

        $response = $this->requestAs($token)
            ->getJson('/api/ordenes?agrupar=canton')
            ->assertOk()
            ->assertJsonCount(2, 'grupos');

        $cantones = collect($response->json('grupos'))->pluck('canton')->sort()->values()->all();

        $this->assertSame(['Manta', 'Quito'], $cantones);
    }

    public function test_cancel_order_requires_reason_and_no_reception(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $finquero = $this->makeFinquero($tenant);
        $finca = $this->makeFinca($tenant, $territorio, $finquero);

        $orden = $this->makeOrden($tenant, $finca);
        $token = $this->login($jefe);

        $this->requestAs($token)
            ->putJson('/api/ordenes/'.$orden->id.'/cancelar', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('motivo');

        $this->requestAs($token)
            ->putJson('/api/ordenes/'.$orden->id.'/cancelar', ['motivo' => 'El finquero canceló'])
            ->assertOk()
            ->assertJsonPath('estado', 'cancelada')
            ->assertJsonPath('motivo_cancelacion', 'El finquero canceló');

        $conRecepcion = $this->makeOrden($tenant, $finca, ['estado' => 'concretada']);
        $this->makeRecepcion($tenant, $conRecepcion);

        $this->requestAs($token)
            ->putJson('/api/ordenes/'.$conRecepcion->id.'/cancelar', ['motivo' => 'Intento'])
            ->assertStatus(422);
    }

    public function test_recolector_registers_reception_and_inventory_entry(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $recolector = $this->makeUser($tenant, 'Recolector');
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $finquero = $this->makeFinquero($tenant);
        $finca = $this->makeFinca($tenant, $territorio, $finquero);
        $orden = $this->makeOrden($tenant, $finca);

        $token = $this->login($recolector);

        $recepcionId = $this->requestAs($token)
            ->postJson('/api/recepciones', [
                'orden_id' => $orden->id,
                'qq_reales' => 40,
                'humedad' => 13,
                'impurezas' => 1,
                'fecha_hora_real' => '2026-12-04 09:42:00',
                'observaciones' => 'Grano limpio',
            ])
            ->assertCreated()
            ->assertJsonPath('qq_reales', '40.00')
            ->assertJsonPath('humedad', '13.00')
            ->assertJsonPath('impurezas', '1.00')
            ->assertJsonPath('precio_final', null)
            ->assertJsonPath('total', null)
            ->json('id');

        $this->assertDatabaseHas('recepciones', [
            'id' => $recepcionId,
            'tenant_id' => $tenant->id,
            'orden_recoleccion_id' => $orden->id,
            'nodo_id' => $finca->id,
            'qq_reales' => '40.00',
        ]);

        $this->assertDatabaseHas('movimientos_inventario', [
            'tenant_id' => $tenant->id,
            'nodo_id' => $finca->id,
            'tipo' => 'entrada',
            'qq' => '40.00',
            'user_id' => $recolector->id,
            'referencia_type' => Recepcion::class,
            'referencia_id' => $recepcionId,
        ]);

        $this->assertSame('concretada', $orden->fresh()->estado);

        $this->requestAs($token)
            ->postJson('/api/recepciones', [
                'orden_id' => $orden->id,
                'qq_reales' => 10,
                'humedad' => 13,
                'impurezas' => 1,
                'fecha_hora_real' => '2026-12-04 10:00:00',
            ])
            ->assertStatus(422);

        $this->requestAs($this->login($jefe))
            ->getJson('/api/ordenes/'.$orden->id)
            ->assertOk()
            ->assertJsonPath('recepcion.id', $recepcionId);
    }

    public function test_reception_validates_physical_values(): void
    {
        $tenant = Tenant::factory()->create();
        $recolector = $this->makeUser($tenant, 'Recolector');
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $finquero = $this->makeFinquero($tenant);
        $finca = $this->makeFinca($tenant, $territorio, $finquero);
        $orden = $this->makeOrden($tenant, $finca);

        $token = $this->login($recolector);

        $base = [
            'orden_id' => $orden->id,
            'qq_reales' => 40,
            'humedad' => 13,
            'impurezas' => 1,
            'fecha_hora_real' => '2026-12-04 09:42:00',
        ];

        $this->requestAs($token)
            ->postJson('/api/recepciones', array_merge($base, ['qq_reales' => 0]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('qq_reales');

        $this->requestAs($token)
            ->postJson('/api/recepciones', array_merge($base, ['humedad' => 101]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('humedad');

        $this->requestAs($token)
            ->postJson('/api/recepciones', array_merge($base, ['impurezas' => -1]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('impurezas');

        $this->requestAs($token)
            ->postJson('/api/recepciones', array_merge($base, ['fecha_hora_real' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('fecha_hora_real');
    }

    public function test_jefe_confirms_price_calculates_total_and_creates_payable(): void
    {
        $tenant = Tenant::factory()->create();
        $this->configurePrices($tenant);
        $jefe = $this->makeUser($tenant, 'Jefe');
        $recolector = $this->makeUser($tenant, 'Recolector');
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $finquero = $this->makeFinquero($tenant);
        $finca = $this->makeFinca($tenant, $territorio, $finquero);
        $orden = $this->makeOrden($tenant, $finca, ['estado' => 'concretada']);
        $recepcion = $this->makeRecepcion($tenant, $orden);

        $tokenJefe = $this->login($jefe);
        $tokenRecolector = $this->login($recolector);

        $this->requestAs($tokenRecolector)
            ->putJson('/api/recepciones/'.$recepcion->id.'/precio', ['precio_final' => 18])
            ->assertStatus(403);

        $cuentaId = $this->requestAs($tokenJefe)
            ->putJson('/api/recepciones/'.$recepcion->id.'/precio', ['precio_final' => 18])
            ->assertOk()
            ->assertJsonPath('precio_final', '18.00')
            ->assertJsonPath('total', '720.00')
            ->assertJsonPath('advertencia_precio', false)
            ->json('cuenta_por_pagar_id');

        $this->assertDatabaseHas('recepciones', [
            'id' => $recepcion->id,
            'precio_final' => '18.00',
            'total' => '720.00',
        ]);

        $this->assertDatabaseHas('cuentas_financieras', [
            'id' => $cuentaId,
            'tenant_id' => $tenant->id,
            'tipo' => 'por_pagar',
            'entidad_type' => Finquero::class,
            'entidad_id' => $finquero->id,
            'origen_type' => Recepcion::class,
            'origen_id' => $recepcion->id,
            'monto_total' => '720.00',
            'saldo_pendiente' => '720.00',
            'estado' => 'pendiente',
        ]);

        $this->assertSame(1, CuentaFinanciera::count());

        $this->requestAs($tokenJefe)
            ->putJson('/api/recepciones/'.$recepcion->id.'/precio', ['precio_final' => 19])
            ->assertStatus(422);

        $this->assertSame(1, CuentaFinanciera::count());
    }

    public function test_price_out_of_band_returns_warning(): void
    {
        $tenant = Tenant::factory()->create();
        $this->configurePrices($tenant);
        $jefe = $this->makeUser($tenant, 'Jefe');
        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $finquero = $this->makeFinquero($tenant);
        $finca = $this->makeFinca($tenant, $territorio, $finquero);
        $orden = $this->makeOrden($tenant, $finca, ['estado' => 'concretada']);
        $recepcion = $this->makeRecepcion($tenant, $orden);

        $token = $this->login($jefe);

        $this->requestAs($token)
            ->putJson('/api/recepciones/'.$recepcion->id.'/precio', ['precio_final' => 20])
            ->assertOk()
            ->assertJsonPath('confirmada', false)
            ->assertJsonPath('advertencia_precio', true);

        $this->assertDatabaseHas('recepciones', [
            'id' => $recepcion->id,
            'precio_final' => null,
            'total' => null,
        ]);
        $this->assertSame(0, CuentaFinanciera::count());

        $this->requestAs($token)
            ->putJson('/api/recepciones/'.$recepcion->id.'/precio', [
                'precio_final' => 20,
                'confirmar_fuera_banda' => true,
            ])
            ->assertOk()
            ->assertJsonPath('confirmada', true)
            ->assertJsonPath('total', '800.00')
            ->assertJsonPath('advertencia_precio', true);

        $this->assertDatabaseHas('recepciones', [
            'id' => $recepcion->id,
            'precio_final' => '20.00',
            'total' => '800.00',
        ]);
        $this->assertSame(1, CuentaFinanciera::count());
    }

    public function test_orders_and_receptions_are_isolated_between_tenants(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $this->configurePrices($tenantA);
        $this->configurePrices($tenantB);

        $territorio = $this->makeTerritorio('Pichincha', 'Quito', 'La Magdalena');
        $finqueroA = $this->makeFinquero($tenantA);
        $fincaA = $this->makeFinca($tenantA, $territorio, $finqueroA);
        $ordenA = $this->makeOrden($tenantA, $fincaA, ['estado' => 'concretada']);
        $recepcionA = $this->makeRecepcion($tenantA, $ordenA);

        $jefeB = $this->makeUser($tenantB, 'Jefe');
        $tokenB = $this->login($jefeB);

        $this->requestAs($tokenB)->getJson('/api/ordenes')->assertOk()->assertJsonCount(0);
        $this->requestAs($tokenB)->getJson('/api/ordenes/'.$ordenA->id)->assertNotFound();
        $this->requestAs($tokenB)
            ->putJson('/api/ordenes/'.$ordenA->id.'/cancelar', ['motivo' => 'Intruso'])
            ->assertNotFound();
        $this->requestAs($tokenB)
            ->putJson('/api/recepciones/'.$recepcionA->id.'/precio', ['precio_final' => 18])
            ->assertNotFound();

        $this->requestAs($tokenB)
            ->postJson('/api/recepciones', [
                'orden_id' => $ordenA->id,
                'qq_reales' => 40,
                'humedad' => 13,
                'impurezas' => 1,
                'fecha_hora_real' => '2026-12-04 09:42:00',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('orden_id');

        $this->assertSame(1, OrdenRecoleccion::count());
        $this->assertSame(1, Recepcion::count());
        $this->assertSame(0, CuentaFinanciera::count());
    }
}
