<?php

namespace Tests\Feature;

use App\Models\Comprador;
use App\Models\CuentaFinanciera;
use App\Models\Finquero;
use App\Models\MovimientoFinanciero;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BE08FinanzasTest extends TestCase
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

    private function finquero(Tenant $tenant, string $name = 'Finquero'): Finquero
    {
        return Finquero::create(['tenant_id' => $tenant->id, 'nombre' => $name.' '.uniqid()]);
    }

    private function cuenta(Tenant $tenant, string $tipo, Finquero|Comprador $entidad, string $monto): CuentaFinanciera
    {
        return CuentaFinanciera::create([
            'tenant_id' => $tenant->id,
            'tipo' => $tipo,
            'entidad_type' => $entidad::class,
            'entidad_id' => $entidad->id,
            'origen_type' => 'OrigenPrueba',
            'origen_id' => 1,
            'monto_total' => $monto,
            'saldo_pendiente' => $monto,
            'estado' => 'pendiente',
        ]);
    }

    public function test_jefe_records_partial_and_full_payments_and_cobros_with_audit_balances(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        $finquero = $this->finquero($tenant);
        $comprador = Comprador::create(['tenant_id' => $tenant->id, 'nombre' => 'Comprador '.uniqid()]);
        $porPagar = $this->cuenta($tenant, 'por_pagar', $finquero, '500.00');
        $porCobrar = $this->cuenta($tenant, 'por_cobrar', $comprador, '700.00');
        $token = $this->token($jefe);

        $pagoId = $this->as($token)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $porPagar->id,
            'monto' => '200.00',
            'metodo' => 'efectivo',
        ])->assertCreated()
            ->assertJsonPath('tipo', 'pago')
            ->assertJsonPath('saldo_anterior', '500.00')
            ->assertJsonPath('saldo_posterior', '300.00')
            ->assertJsonPath('user_id', $jefe->id)
            ->json('id');

        $this->assertDatabaseHas('cuentas_financieras', ['id' => $porPagar->id, 'saldo_pendiente' => '300.00', 'estado' => 'parcial']);
        $this->as($token)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $porCobrar->id,
            'monto' => '700.00',
            'metodo' => 'transferencia',
        ])->assertCreated()->assertJsonPath('tipo', 'cobro')->assertJsonPath('saldo_posterior', '0.00');

        $this->assertDatabaseHas('movimientos_financieros', [
            'id' => $pagoId,
            'metodo' => 'efectivo',
            'user_id' => $jefe->id,
        ]);
        $this->assertDatabaseHas('cuentas_financieras', ['id' => $porCobrar->id, 'saldo_pendiente' => '0.00', 'estado' => 'pagada']);
    }

    public function test_rejects_overpayment_invalid_method_and_wrong_role_without_mutation(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        $recolector = $this->user($tenant, 'Recolector');
        $finquero = $this->finquero($tenant);
        $cuenta = $this->cuenta($tenant, 'por_pagar', $finquero, '500.00');
        $token = $this->token($jefe);

        $this->as($token)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuenta->id,
            'monto' => '500.01',
            'metodo' => 'efectivo',
        ])->assertStatus(422)->assertJsonValidationErrors('monto');
        $this->as($token)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuenta->id,
            'monto' => '10.00',
            'metodo' => 'cheque',
        ])->assertStatus(422)->assertJsonValidationErrors('metodo');

        $this->as($this->token($recolector))->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuenta->id,
            'monto' => '10.00',
            'metodo' => 'efectivo',
        ])->assertForbidden();

        app(\App\Support\TenantContext::class)->run($tenant->id, function () use ($cuenta): void {
            $this->assertSame('500.00', $cuenta->fresh()->saldo_pendiente);
            $this->assertSame(0, MovimientoFinanciero::count());
        });
    }

    public function test_reversal_requires_reason_restores_balance_and_cannot_be_repeated_or_deleted(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        $finquero = $this->finquero($tenant);
        $cuenta = $this->cuenta($tenant, 'por_pagar', $finquero, '500.00');
        $token = $this->token($jefe);
        $movimientoId = $this->as($token)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuenta->id,
            'monto' => '200.00',
            'metodo' => 'transferencia',
        ])->assertCreated()->json('id');

        $this->as($token)->postJson('/api/finanzas/movimientos/'.$movimientoId.'/reversar', [])
            ->assertStatus(422)->assertJsonValidationErrors('motivo');
        $reversaId = $this->as($token)->postJson('/api/finanzas/movimientos/'.$movimientoId.'/reversar', ['motivo' => 'Pago duplicado'])
            ->assertCreated()
            ->assertJsonPath('tipo', 'reversa')
            ->assertJsonPath('movimiento_origen_id', $movimientoId)
            ->assertJsonPath('motivo', 'Pago duplicado')
            ->assertJsonPath('saldo_anterior', '300.00')
            ->assertJsonPath('saldo_posterior', '500.00')
            ->json('id');

        $this->assertDatabaseHas('cuentas_financieras', ['id' => $cuenta->id, 'saldo_pendiente' => '500.00', 'estado' => 'pendiente']);
        $this->as($token)->postJson('/api/finanzas/movimientos/'.$movimientoId.'/reversar', ['motivo' => 'Segundo intento'])
            ->assertStatus(422)->assertJsonValidationErrors('movimiento_id');

        try {
            app(\App\Support\TenantContext::class)->run(
                $tenant->id,
                fn () => MovimientoFinanciero::findOrFail($reversaId)->delete(),
            );
            $this->fail('Se esperaba que el modelo impidiera eliminar el movimiento financiero.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('movimientos_financieros', ['id' => $reversaId]);
        }
        $this->as($token)->deleteJson('/api/finanzas/movimientos/'.$movimientoId)->assertNotFound();
    }

    public function test_balances_sum_multiple_accounts_by_finquero_and_comprador(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->user($tenant);
        $finquero = $this->finquero($tenant, 'Finquero Saldo');
        $comprador = Comprador::create(['tenant_id' => $tenant->id, 'nombre' => 'Comprador Saldo']);
        $cuenta300 = $this->cuenta($tenant, 'por_pagar', $finquero, '300.00');
        $this->cuenta($tenant, 'por_pagar', $finquero, '200.00');
        $this->cuenta($tenant, 'por_cobrar', $comprador, '125.50');
        $this->as($this->token($jefe))->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuenta300->id,
            'monto' => '200.00',
            'metodo' => 'efectivo',
        ])->assertCreated()->assertJsonPath('saldo_posterior', '100.00');

        $this->as($this->token($jefe))->getJson('/api/finanzas/saldos')
            ->assertOk()
            ->assertJsonPath('por_pagar.saldo_total', '300.00')
            ->assertJsonPath('por_pagar.finqueros.0.nombre', $finquero->nombre)
            ->assertJsonPath('por_pagar.finqueros.0.saldo_pendiente', '300.00')
            ->assertJsonCount(2, 'por_pagar.finqueros.0.cuentas')
            ->assertJsonPath('por_pagar.finqueros.0.cuentas.0.saldo_pendiente', '100.00')
            ->assertJsonPath('por_cobrar.saldo_total', '125.50')
            ->assertJsonPath('por_cobrar.compradores.0.saldo_pendiente', '125.50');
    }

    public function test_financial_records_are_tenant_scoped(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $jefeA = $this->user($tenantA);
        $jefeB = $this->user($tenantB);
        $finqueroA = $this->finquero($tenantA);
        $finqueroB = $this->finquero($tenantB);
        $cuentaA = $this->cuenta($tenantA, 'por_pagar', $finqueroA, '100.00');
        $cuentaB = $this->cuenta($tenantB, 'por_pagar', $finqueroB, '50.00');
        $tokenA = $this->token($jefeA);
        $tokenB = $this->token($jefeB);
        $movimientoId = $this->as($tokenA)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuentaA->id,
            'monto' => '20.00',
            'metodo' => 'efectivo',
        ])->assertCreated()->json('id');

        $this->as($tokenB)->postJson('/api/finanzas/movimientos', [
            'cuenta_id' => $cuentaA->id,
            'monto' => '10.00',
            'metodo' => 'efectivo',
        ])->assertStatus(422)->assertJsonValidationErrors('cuenta_id');
        $this->as($tokenB)->postJson('/api/finanzas/movimientos/'.$movimientoId.'/reversar', ['motivo' => 'Intrusión'])->assertNotFound();
        $this->as($tokenB)->getJson('/api/finanzas/saldos')
            ->assertOk()->assertJsonPath('por_pagar.saldo_total', '50.00');
        $this->assertSame('80.00', $cuentaA->fresh()->saldo_pendiente);
        $this->assertSame('50.00', $cuentaB->fresh()->saldo_pendiente);
    }
}
