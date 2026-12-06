<?php

namespace Tests\Feature\Security;

use App\Models\SecurityAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\SecurityAudit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private function asToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_login_success_failure_and_block_events_are_recorded_without_secrets(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertDatabaseHas('security_audit_logs', [
            'event' => 'auth.login.succeeded',
            'result' => 'success',
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-secret-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-secret-password',
        ])->assertStatus(429);

        $this->assertDatabaseHas('security_audit_logs', [
            'event' => 'auth.login.failed',
            'result' => 'failure',
            'severity' => 'warning',
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('security_audit_logs', [
            'event' => 'auth.login.blocked',
            'result' => 'blocked',
            'severity' => 'alert',
        ]);

        $allLogs = SecurityAuditLog::all();
        foreach ($allLogs as $log) {
            $encoded = json_encode($log->metadata);
            $this->assertStringNotContainsString('wrong-secret-password', (string) $encoded);
        }
    }

    public function test_price_band_update_and_authorization_denial_are_audited(): void
    {
        $tenant = Tenant::factory()->create([
            'precio_base' => 17.45,
            'precio_piso' => 17.45,
            'precio_techo' => 19.61,
        ]);
        $jefe = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);
        $recolector = User::factory()->forTenant($tenant)->create(['rol' => 'Recolector']);

        $jefeToken = $this->postJson('/api/login', [
            'email' => $jefe->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $recolectorToken = $this->postJson('/api/login', [
            'email' => $recolector->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->asToken($jefeToken)->putJson('/api/tenant/precios', [
            'precio_base' => 18.00,
            'precio_piso' => 17.50,
            'precio_techo' => 20.00,
        ])->assertOk();

        $priceLog = SecurityAuditLog::where('event', 'tenants.prices_updated')->firstOrFail();
        $this->assertSame($tenant->id, $priceLog->tenant_id);
        $this->assertSame($jefe->id, $priceLog->user_id);
        $this->assertSame('18.00', $priceLog->metadata['new']['precio_base']);

        $this->asToken($recolectorToken)->putJson('/api/tenant/precios', [
            'precio_base' => 19.00,
            'precio_piso' => 17.50,
            'precio_techo' => 20.00,
        ])->assertForbidden();

        $this->assertDatabaseHas('security_audit_logs', [
            'event' => 'authz.denied',
            'result' => 'denied',
            'severity' => 'warning',
            'tenant_id' => $tenant->id,
            'user_id' => $recolector->id,
        ]);
    }

    public function test_metadata_is_sanitized_and_audit_records_are_immutable(): void
    {
        SecurityAudit::record('test.redaction', 'success', [
            'password' => 'super-secret',
            'token' => 'maiz_123',
            'safe_field' => 'ok',
        ]);

        $log = SecurityAuditLog::where('event', 'test.redaction')->firstOrFail();
        $this->assertSame('[REDACTED]', $log->metadata['password']);
        $this->assertSame('[REDACTED]', $log->metadata['token']);
        $this->assertSame('ok', $log->metadata['safe_field']);

        $this->expectException(AuthorizationException::class);
        $log->delete();
    }
}
