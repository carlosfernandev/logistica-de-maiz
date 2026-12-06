<?php

namespace Tests\Feature;

use App\Models\Camion;
use App\Models\Comprador;
use App\Models\CuentaFinanciera;
use App\Models\Finquero;
use App\Models\ItemPedido;
use App\Models\MovimientoFinanciero;
use App\Models\Nodo;
use App\Models\OrdenRecoleccion;
use App\Models\PedidoVenta;
use App\Models\Recepcion;
use App\Models\Tenant;
use App\Models\Territorio;
use App\Models\User;
use App\Models\Viaje;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function user(Tenant $tenant, string $role = 'Jefe'): User
    {
        return User::factory()->forTenant($tenant)->create(['rol' => $role]);
    }

    private function token(User $user): string
    {
        return $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->json('token');
    }

    private function as(string $token): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withToken($token);
    }

    public function test_tenant_b_cannot_read_or_change_tenant_a_operational_records(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $jefeA = $this->user($tenantA);
        $jefeB = $this->user($tenantB);
        $conductorA = $this->user($tenantA, 'Conductor');
        $territorio = Territorio::create(['provincia' => 'Pichincha', 'canton' => 'Quito', 'parroquia' => 'Centro']);
        $finqueroA = Finquero::create(['tenant_id' => $tenantA->id, 'nombre' => 'Finquero A']);
        $fincaA = Nodo::create([
            'tenant_id' => $tenantA->id,
            'territorio_id' => $territorio->id,
            'finquero_id' => $finqueroA->id,
            'nombre' => 'Finca A',
            'tipo' => 'finca',
        ]);
        $ordenA = OrdenRecoleccion::create([
            'tenant_id' => $tenantA->id,
            'nodo_id' => $fincaA->id,
            'qq_estimados' => 100,
            'fecha_prevista' => '2026-12-10',
            'estado' => 'concretada',
        ]);
        $recepcionA = Recepcion::create([
            'tenant_id' => $tenantA->id,
            'orden_recoleccion_id' => $ordenA->id,
            'nodo_id' => $fincaA->id,
            'qq_reales' => 100,
            'humedad' => 13,
            'impurezas' => 1,
            'fecha_hora_real' => '2026-12-04 10:00:00',
        ]);
        $camionA = Camion::create(['tenant_id' => $tenantA->id, 'placa' => 'PBA-1000', 'capacidad_qq' => 150]);
        $viajeA = Viaje::create([
            'tenant_id' => $tenantA->id,
            'camion_id' => $camionA->id,
            'conductor_id' => $conductorA->id,
            'fecha' => '2026-12-04',
            'estado' => 'Abierto',
            'gastos_total' => 0,
        ]);
        $recepcionA->update(['viaje_id' => $viajeA->id]);
        $compradorA = Comprador::create(['tenant_id' => $tenantA->id, 'nombre' => 'Comprador A']);
        $pedidoA = PedidoVenta::create([
            'tenant_id' => $tenantA->id,
            'comprador_id' => $compradorA->id,
            'nodo_origen_id' => $fincaA->id,
            'fecha_entrega' => '2026-12-12',
            'estado' => 'Pendiente',
            'total' => 100,
        ]);
        ItemPedido::create([
            'tenant_id' => $tenantA->id,
            'pedido_venta_id' => $pedidoA->id,
            'descripcion' => 'Maíz',
            'qq_solicitados' => 5,
            'precio_qq' => 20,
            'subtotal' => 100,
        ]);
        $cuentaA = CuentaFinanciera::create([
            'tenant_id' => $tenantA->id,
            'tipo' => 'por_pagar',
            'entidad_type' => Finquero::class,
            'entidad_id' => $finqueroA->id,
            'origen_type' => Recepcion::class,
            'origen_id' => $recepcionA->id,
            'monto_total' => 500,
            'saldo_pendiente' => 500,
            'estado' => 'pendiente',
        ]);

        $tokenA = $this->token($jefeA);
        $tokenB = $this->token($jefeB);
        $movimientoA = $this->as($tokenA)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuentaA->id,
            'monto' => 100,
            'metodo' => 'efectivo',
        ])->assertCreated()->json('id');

        $this->as($tokenB)->getJson('/api/ordenes/'.$ordenA->id)->assertNotFound();
        $this->as($tokenB)->putJson('/api/ordenes/'.$ordenA->id.'/cancelar', ['motivo' => 'Intrusión'])->assertNotFound();
        $this->as($tokenB)->putJson('/api/recepciones/'.$recepcionA->id.'/precio', ['precio_final' => 18])->assertNotFound();
        $this->as($tokenB)->getJson('/api/viajes/'.$viajeA->id)->assertNotFound();
        $this->as($tokenB)->putJson('/api/viajes/'.$viajeA->id.'/cerrar', ['peso_entregado' => 90])->assertNotFound();
        $this->as($tokenB)->getJson('/api/pedidos/'.$pedidoA->id)->assertNotFound();
        $this->as($tokenB)->putJson('/api/pedidos/'.$pedidoA->id.'/estado', ['estado' => 'Cancelado'])->assertNotFound();
        $this->as($tokenB)->patchJson('/api/pedidos/'.$pedidoA->id.'/factura', ['numero_factura' => 'intrusa'])->assertNotFound();
        $this->as($tokenB)->getJson('/api/pedidos/'.$pedidoA->id.'/comprobante')->assertNotFound();

        $this->as($tokenB)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuentaA->id,
            'monto' => 10,
            'metodo' => 'efectivo',
        ])->assertStatus(422)->assertJsonValidationErrors('cuenta_id');
        $this->as($tokenB)->postJson('/api/finanzas/movimientos/'.$movimientoA.'/reversar', ['motivo' => 'Intrusión'])->assertNotFound();
        $this->as($tokenB)->getJson('/api/finanzas/saldos')
            ->assertOk()->assertJsonPath('por_pagar.saldo_total', '0.00')->assertJsonCount(0, 'por_pagar.finqueros');

        $this->assertDatabaseHas('cuentas_financieras', ['id' => $cuentaA->id, 'saldo_pendiente' => '400.00']);
        $this->assertDatabaseHas('movimientos_financieros', ['id' => $movimientoA, 'tenant_id' => $tenantA->id]);
        app(\App\Support\TenantContext::class)->withoutTenantScope(function () use ($tenantA, $tenantB): void {
            $this->assertSame(0, Viaje::where('tenant_id', $tenantB->id)->count());
            $this->assertSame(0, PedidoVenta::where('tenant_id', $tenantB->id)->count());
            $this->assertCount(1, MovimientoFinanciero::where('tenant_id', $tenantA->id)->get());
        });
    }
}
