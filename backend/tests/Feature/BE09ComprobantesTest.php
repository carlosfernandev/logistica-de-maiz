<?php

namespace Tests\Feature;

use App\Models\Comprador;
use App\Models\Nodo;
use App\Models\PedidoVenta;
use App\Models\Territorio;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BE09ComprobantesTest extends TestCase
{
    use RefreshDatabase;

    private function user(Tenant $tenant): User
    {
        return User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);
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

    public function test_delivery_enqueues_job_worker_generates_pdf_and_endpoint_downloads_it(): void
    {
        config(['queue.default' => 'database']);
        Storage::fake('comprobantes');

        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        $comprador = Comprador::create(['tenant_id' => $tenant->id, 'nombre' => 'Comprador PDF']);
        $territorio = Territorio::create(['provincia' => 'Pichincha', 'canton' => 'Quito', 'parroquia' => 'Centro']);
        $nodo = Nodo::create(['tenant_id' => $tenant->id, 'territorio_id' => $territorio->id, 'nombre' => 'Bodega PDF', 'tipo' => 'bodega']);
        app(InventarioService::class)->registrarEntrada($nodo->id, 75, $jefe, 'Stock para comprobante');
        $token = $this->token($jefe);

        $pedidoId = $this->as($token)->postJson('/api/pedidos', [
            'comprador_id' => $comprador->id,
            'nodo_origen_id' => $nodo->id,
            'fecha_entrega' => '2026-12-10',
            'items' => [['descripcion' => 'Maíz seco', 'qq_solicitados' => '50.00', 'precio_qq' => '20.00']],
        ])->assertCreated()->json('id');

        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Procesando'])->assertOk();
        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', [
            'estado' => 'Enviado',
            'cantidad_recibida' => '48.00',
        ])->assertOk()->assertJsonPath('comprobante_disponible', false);

        $this->assertDatabaseCount('jobs', 1);
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 1]);

        $pedido = app(\App\Support\TenantContext::class)->run(
            $tenant->id,
            fn () => PedidoVenta::findOrFail($pedidoId),
        );
        $this->assertNotNull($pedido->comprobante_path);
        Storage::disk('comprobantes')->assertExists($pedido->comprobante_path);
        $this->assertStringStartsWith('%PDF-', Storage::disk('comprobantes')->get($pedido->comprobante_path));
        $this->assertDatabaseHas('notificaciones_pedido', [
            'tenant_id' => $tenant->id,
            'pedido_venta_id' => $pedidoId,
            'tipo' => 'entrega',
        ]);

        $this->as($token)->get('/api/pedidos/'.$pedidoId.'/comprobante')
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $tenantB = Tenant::factory()->create();
        $tokenB = $this->token($this->user($tenantB));
        $this->as($tokenB)->getJson('/api/pedidos/'.$pedidoId.'/comprobante')->assertNotFound();
    }

    public function test_payment_on_order_receivable_enqueues_payment_receipt_job(): void
    {
        config(['queue.default' => 'database']);
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        $comprador = Comprador::create(['tenant_id' => $tenant->id, 'nombre' => 'Comprador pago']);
        $territorio = Territorio::create(['provincia' => 'Pichincha', 'canton' => 'Quito', 'parroquia' => 'Centro']);
        $nodo = Nodo::create(['tenant_id' => $tenant->id, 'territorio_id' => $territorio->id, 'nombre' => 'Bodega pago', 'tipo' => 'bodega']);
        app(InventarioService::class)->registrarEntrada($nodo->id, 25, $jefe, 'Stock para venta');
        $token = $this->token($jefe);

        $pedidoId = $this->as($token)->postJson('/api/pedidos', [
            'comprador_id' => $comprador->id,
            'nodo_origen_id' => $nodo->id,
            'fecha_entrega' => '2026-12-10',
            'items' => [['descripcion' => 'Maíz seco', 'qq_solicitados' => '20.00', 'precio_qq' => '25.00']],
        ])->assertCreated()->json('id');
        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', ['estado' => 'Procesando'])->assertOk();
        $this->as($token)->putJson('/api/pedidos/'.$pedidoId.'/estado', [
            'estado' => 'Enviado',
            'cantidad_recibida' => '20.00',
        ])->assertOk();

        $cuenta = app(\App\Support\TenantContext::class)->run(
            $tenant->id,
            fn () => PedidoVenta::findOrFail($pedidoId)->cuentaPorCobrar,
        );
        $movimientoId = $this->as($token)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuenta->id,
            'monto' => '100.00',
            'metodo' => 'transferencia',
        ])->assertCreated()->json('id');

        $this->assertDatabaseCount('jobs', 2);
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 1]);
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 1]);
        $this->assertDatabaseHas('notificaciones_pedido', [
            'tenant_id' => $tenant->id,
            'pedido_venta_id' => $pedidoId,
            'evento_clave' => 'pago-'.$movimientoId,
            'tipo' => 'pago',
        ]);
    }
}
