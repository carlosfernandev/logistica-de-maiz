<?php

namespace Tests\Feature;

use App\Models\Comprador;
use App\Models\MovimientoInventario;
use App\Models\Nodo;
use App\Models\PedidoVenta;
use App\Models\Tenant;
use App\Models\Territorio;
use App\Models\User;
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BE07PedidosTest extends TestCase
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

    /** @return array{Comprador, Nodo} */
    private function datos(Tenant $tenant): array
    {
        $comprador = Comprador::create(['tenant_id' => $tenant->id, 'nombre' => 'Comprador '.uniqid()]);
        $territorio = Territorio::create(['provincia' => 'Pichincha', 'canton' => 'Quito', 'parroquia' => 'Centro']);
        $nodo = Nodo::create(['tenant_id' => $tenant->id, 'territorio_id' => $territorio->id, 'nombre' => 'Bodega '.uniqid(), 'tipo' => 'bodega']);
        return [$comprador, $nodo];
    }

    private function payload(Comprador $comprador, Nodo $nodo, string $qq = '50.00'): array
    {
        return [
            'comprador_id' => $comprador->id,
            'nodo_origen_id' => $nodo->id,
            'fecha_entrega' => '2026-12-10',
            'items' => [['descripcion' => 'Maíz seco', 'qq_solicitados' => $qq, 'precio_qq' => '20.00']],
        ];
    }

    public function test_create_warns_when_stock_is_short_and_creates_header_and_details(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        [$comprador, $nodo] = $this->datos($tenant);

        $response = $this->as($this->token($jefe))
            ->postJson('/api/pedidos', $this->payload($comprador, $nodo))
            ->assertCreated()
            ->assertJsonPath('estado', 'Pendiente')
            ->assertJsonPath('total', '1000.00')
            ->assertJsonPath('cantidad_solicitada', '50.00')
            ->assertJsonPath('stock_disponible', '0.00')
            ->assertJsonPath('advertencia_stock', true)
            ->assertJsonCount(1, 'items');

        $this->assertDatabaseHas('pedidos_venta', ['id' => $response->json('id'), 'tenant_id' => $tenant->id]);
        $this->assertDatabaseHas('items_pedido', ['pedido_venta_id' => $response->json('id'), 'subtotal' => '1000.00']);
    }

    public function test_processing_deducts_stock_and_cancellation_reverses_it_atomically(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        [$comprador, $nodo] = $this->datos($tenant);
        app(InventarioService::class)->registrarEntrada($nodo->id, 100, $jefe, 'Ingreso inicial');
        $token = $this->token($jefe);
        $pedidoId = $this->as($token)->postJson('/api/pedidos', $this->payload($comprador, $nodo))->assertCreated()->json('id');

        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Procesando'])
            ->assertOk()->assertJsonPath('estado', 'Procesando');
        $this->assertSame('50.00', $this->as($token)->getJson('/api/inventario')->json('stock_total'));

        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Cancelado'])
            ->assertOk()->assertJsonPath('estado', 'Cancelado');
        $this->assertSame('100.00', $this->as($token)->getJson('/api/inventario')->json('stock_total'));
        $this->assertDatabaseHas('movimientos_inventario', ['tipo' => 'reversa', 'qq' => '50.00']);
    }

    public function test_rejects_invalid_transitions_and_insufficient_stock_without_partial_changes(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        [$comprador, $nodo] = $this->datos($tenant);
        $token = $this->token($jefe);
        $pedidoId = $this->as($token)->postJson('/api/pedidos', $this->payload($comprador, $nodo))->assertCreated()->json('id');

        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Enviado', 'cantidad_recibida' => 50])
            ->assertStatus(422)->assertJsonValidationErrors('estado');
        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Procesando'])
            ->assertStatus(422)->assertJsonValidationErrors('estado');
        app(\App\Support\TenantContext::class)->run($tenant->id, function () use ($pedidoId): void {
            $this->assertSame(0, MovimientoInventario::where('tipo', 'salida')->count());
            $this->assertSame('Pendiente', PedidoVenta::findOrFail($pedidoId)->estado);
        });
    }

    public function test_delivery_records_received_quantity_and_generates_receivable_and_invoice_is_available(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        [$comprador, $nodo] = $this->datos($tenant);
        app(InventarioService::class)->registrarEntrada($nodo->id, 100, $jefe, 'Ingreso inicial');
        $token = $this->token($jefe);
        $pedidoId = $this->as($token)->postJson('/api/pedidos', $this->payload($comprador, $nodo))->assertCreated()->json('id');
        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Procesando'])->assertOk();
        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Enviado', 'cantidad_recibida' => 48])
            ->assertOk()->assertJsonPath('estado', 'Enviado')->assertJsonPath('cantidad_recibida', '48.00');
        $this->assertDatabaseHas('cuentas_financieras', [
            'tenant_id' => $tenant->id,
            'tipo' => 'por_cobrar',
            'entidad_id' => $comprador->id,
            'origen_id' => $pedidoId,
            'monto_total' => '960.00',
            'saldo_pendiente' => '960.00',
        ]);

        $this->as($token)->patchJson('/api/pedidos/'.$pedidoId.'/factura', ['numero_factura' => '001-001-123'])
            ->assertOk()->assertJsonPath('numero_factura', '001-001-123');
        $this->as($token)->patchJson('/api/pedidos/'.$pedidoId.'/factura', ['numero_factura' => '001-001-456'])
            ->assertStatus(422)->assertJsonValidationErrors('numero_factura');
    }

    public function test_orders_and_foreign_keys_are_isolated_between_tenants(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $jefeA = $this->user($tenantA);
        $jefeB = $this->user($tenantB);
        [$compradorA, $nodoA] = $this->datos($tenantA);
        [$compradorB, $nodoB] = $this->datos($tenantB);
        $tokenA = $this->token($jefeA);
        $tokenB = $this->token($jefeB);
        $pedidoId = $this->as($tokenA)->postJson('/api/pedidos', $this->payload($compradorA, $nodoA))->assertCreated()->json('id');

        $this->as($tokenB)->getJson('/api/pedidos/'.$pedidoId)->assertNotFound();
        $this->as($tokenB)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Cancelado'])->assertNotFound();
        $this->as($tokenB)->patchJson('/api/pedidos/'.$pedidoId.'/factura', ['numero_factura' => 'intruso'])->assertNotFound();
        $this->as($tokenB)->postJson('/api/pedidos', $this->payload($compradorA, $nodoB))
            ->assertStatus(422)->assertJsonValidationErrors('comprador_id');
        $this->assertSame(1, PedidoVenta::withoutGlobalScopes()->count());
    }
}
