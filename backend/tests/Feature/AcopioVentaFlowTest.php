<?php

namespace Tests\Feature;

use App\Models\Comprador;
use App\Models\Finquero;
use App\Models\MovimientoFinanciero;
use App\Models\MovimientoInventario;
use App\Models\Nodo;
use App\Models\PedidoVenta;
use App\Models\Tenant;
use App\Models\Territorio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcopioVentaFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(Tenant $tenant, string $role): User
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

    private function pedido(string $token, Comprador $comprador, Nodo $nodo, string $qq): int
    {
        return $this->as($token)->postJson('/api/pedidos', [
            'comprador_id' => $comprador->id,
            'nodo_origen_id' => $nodo->id,
            'fecha_entrega' => '2026-12-12',
            'items' => [['descripcion' => 'Maíz seco', 'qq_solicitados' => $qq, 'precio_qq' => '20.00']],
        ])->assertCreated()->json('id');
    }

    public function test_acopio_trip_sale_cancellation_delivery_payment_and_reversal_flow(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant, 'Jefe');
        $recolector = $this->user($tenant, 'Recolector');
        $conductor = $this->user($tenant, 'Conductor');
        $tokenJefe = $this->token($jefe);
        $tokenRecolector = $this->token($recolector);

        $this->as($tokenJefe)->putJson('/api/tenant/precios', [
            'precio_base' => 18,
            'precio_piso' => 17,
            'precio_techo' => 20,
        ])->assertOk();

        $territorio = Territorio::create(['provincia' => 'Pichincha', 'canton' => 'Quito', 'parroquia' => 'Centro']);
        $finquero = Finquero::create(['tenant_id' => $tenant->id, 'nombre' => 'Finquero flujo']);
        $finca = Nodo::create([
            'tenant_id' => $tenant->id,
            'territorio_id' => $territorio->id,
            'finquero_id' => $finquero->id,
            'nombre' => 'Finca flujo',
            'tipo' => 'finca',
        ]);
        $ordenId = $this->as($tokenJefe)->postJson('/api/ordenes', [
            'nodo_id' => $finca->id,
            'qq_estimados' => 100,
            'fecha_prevista' => '2026-12-10',
            'precio_pactado' => 18,
        ])->assertCreated()->json('id');
        $recepcionId = $this->as($tokenRecolector)->postJson('/api/recepciones', [
            'orden_id' => $ordenId,
            'qq_reales' => 100,
            'humedad' => 13,
            'impurezas' => 1,
            'fecha_hora_real' => '2026-12-04 09:30:00',
        ])->assertCreated()->json('id');
        $this->as($tokenJefe)->putJson('/api/recepciones/'.$recepcionId.'/precio', ['precio_final' => 18])
            ->assertOk()->assertJsonPath('total', '1800.00');

        $camionId = $this->as($tokenJefe)->postJson('/api/camiones', [
            'placa' => 'PBA-7010',
            'capacidad_qq' => 120,
        ])->assertCreated()->json('id');
        $viajeId = $this->as($tokenJefe)->postJson('/api/viajes', [
            'camion_id' => $camionId,
            'conductor_id' => $conductor->id,
            'fecha' => '2026-12-04',
            'recepcion_ids' => [$recepcionId],
        ])->assertCreated()->json('id');
        $this->as($tokenJefe)->putJson('/api/viajes/'.$viajeId.'/cerrar', ['peso_entregado' => 98])
            ->assertOk()->assertJsonPath('estado', 'Cerrado')->assertJsonPath('merma', '2.00');

        $comprador = Comprador::create(['tenant_id' => $tenant->id, 'nombre' => 'Comprador flujo']);
        $pedidoCanceladoId = $this->pedido($tokenJefe, $comprador, $finca, '50.00');
        $this->as($tokenJefe)->putJson('/api/pedidos/'.$pedidoCanceladoId.'/estado', ['estado' => 'Procesando'])
            ->assertOk();
        $this->assertSame('50.00', $this->as($tokenJefe)->getJson('/api/inventario')->json('stock_total'));
        $this->as($tokenJefe)->putJson('/api/pedidos/'.$pedidoCanceladoId.'/estado', ['estado' => 'Cancelado'])
            ->assertOk()->assertJsonPath('estado', 'Cancelado');
        $this->assertSame('100.00', $this->as($tokenJefe)->getJson('/api/inventario')->json('stock_total'));

        $pedidoEntregadoId = $this->pedido($tokenJefe, $comprador, $finca, '60.00');
        $this->as($tokenJefe)->putJson('/api/pedidos/'.$pedidoEntregadoId.'/estado', ['estado' => 'Procesando'])
            ->assertOk();
        $this->assertSame('40.00', $this->as($tokenJefe)->getJson('/api/inventario')->json('stock_total'));
        $this->as($tokenJefe)->putJson('/api/pedidos/'.$pedidoEntregadoId.'/estado', [
            'estado' => 'Enviado',
            'cantidad_recibida' => '58.00',
        ])->assertOk()->assertJsonPath('cantidad_recibida', '58.00');

        $cuentaPorCobrar = app(\App\Support\TenantContext::class)->run(
            $tenant->id,
            fn () => PedidoVenta::findOrFail($pedidoEntregadoId)->cuentaPorCobrar,
        );
        $movimientoId = $this->as($tokenJefe)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuentaPorCobrar->id,
            'monto' => '500.00',
            'metodo' => 'efectivo',
        ])->assertCreated()->assertJsonPath('saldo_posterior', '660.00')->json('id');
        $this->assertSame('660.00', $this->as($tokenJefe)->getJson('/api/finanzas/saldos')->json('por_cobrar.saldo_total'));

        $this->as($tokenJefe)->postJson('/api/finanzas/movimientos/'.$movimientoId.'/reversar', [
            'motivo' => 'Pago revertido por error',
        ])->assertCreated()->assertJsonPath('tipo', 'reversa')->assertJsonPath('saldo_posterior', '1160.00');

        $this->assertSame('1160.00', $this->as($tokenJefe)->getJson('/api/finanzas/saldos')->json('por_cobrar.saldo_total'));
        app(\App\Support\TenantContext::class)->run($tenant->id, function () use ($pedidoCanceladoId, $viajeId, $cuentaPorCobrar): void {
            $salidaCancelada = MovimientoInventario::where('tipo', 'salida')
                ->where('referencia_type', PedidoVenta::class)
                ->where('referencia_id', $pedidoCanceladoId)
                ->firstOrFail();
            $this->assertDatabaseHas('movimientos_inventario', [
                'tipo' => 'reversa',
                'referencia_type' => MovimientoInventario::class,
                'referencia_id' => $salidaCancelada->id,
                'qq' => '50.00',
            ]);
            $this->assertDatabaseHas('viajes', ['id' => $viajeId, 'merma' => '2.00']);
            $this->assertSame(2, MovimientoFinanciero::where('cuenta_id', $cuentaPorCobrar->id)->count());
        });
    }
}
