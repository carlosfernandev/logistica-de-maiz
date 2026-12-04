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

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_recolector_cannot_confirm_reception_price_or_register_financial_payment(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);
        $recolector = User::factory()->forTenant($tenant)->create(['rol' => 'Recolector']);
        $finquero = Finquero::create(['tenant_id' => $tenant->id, 'nombre' => 'Finquero de prueba']);
        $territorio = Territorio::create(['provincia' => 'Pichincha', 'canton' => 'Quito', 'parroquia' => 'Centro']);
        $finca = Nodo::create([
            'tenant_id' => $tenant->id,
            'territorio_id' => $territorio->id,
            'finquero_id' => $finquero->id,
            'nombre' => 'Finca de prueba',
            'tipo' => 'finca',
        ]);
        $orden = OrdenRecoleccion::create([
            'tenant_id' => $tenant->id,
            'nodo_id' => $finca->id,
            'qq_estimados' => 25,
            'fecha_prevista' => '2026-12-10',
            'estado' => 'concretada',
        ]);
        $recepcion = Recepcion::create([
            'tenant_id' => $tenant->id,
            'orden_recoleccion_id' => $orden->id,
            'nodo_id' => $finca->id,
            'qq_reales' => 25,
            'humedad' => 13,
            'impurezas' => 1,
            'fecha_hora_real' => '2026-12-04 10:00:00',
        ]);
        $cuenta = CuentaFinanciera::create([
            'tenant_id' => $tenant->id,
            'tipo' => 'por_pagar',
            'entidad_type' => Finquero::class,
            'entidad_id' => $finquero->id,
            'origen_type' => Recepcion::class,
            'origen_id' => $recepcion->id,
            'monto_total' => 500,
            'saldo_pendiente' => 500,
            'estado' => 'pendiente',
        ]);
        $tokenJefe = $this->token($jefe);
        $tokenRecolector = $this->token($recolector);

        $this->as($tokenRecolector)
            ->putJson('/api/recepciones/'.$recepcion->id.'/precio', ['precio_final' => 18])
            ->assertForbidden();
        $this->as($tokenRecolector)
            ->postJson('/api/finanzas/movimientos', [
                'cuenta_id' => $cuenta->id,
                'monto' => 200,
                'metodo' => 'efectivo',
            ])
            ->assertForbidden();

        $this->as($tokenJefe)
            ->putJson('/api/recepciones/'.$recepcion->id.'/precio', ['precio_final' => 18])
            ->assertOk();
        $this->as($tokenJefe)
            ->postJson('/api/finanzas/movimientos', [
                'cuenta_id' => $cuenta->id,
                'monto' => 200,
                'metodo' => 'efectivo',
            ])
            ->assertCreated();
    }
}
