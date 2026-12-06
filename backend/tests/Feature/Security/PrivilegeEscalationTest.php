<?php

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivilegeEscalationTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(Tenant $tenant, string $role): string
    {
        $user = User::factory()->forTenant($tenant)->create(['rol' => $role]);

        return $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');
    }

    private function asToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_admin_cannot_create_jefe_or_admin_user(): void
    {
        $tenant = Tenant::factory()->create();
        $adminToken = $this->tokenFor($tenant, 'Admin');

        foreach (['Jefe', 'Admin'] as $privilegedRole) {
            $email = strtolower($privilegedRole).'.escalado@maiz.test';

            $this->asToken($adminToken)->postJson('/api/users', [
                'name' => 'Usuario Escalado',
                'email' => $email,
                'password' => 'password123',
                'rol' => $privilegedRole,
            ])->assertStatus(422)
                ->assertJsonValidationErrors(['rol']);

            $this->assertDatabaseMissing('users', ['email' => $email]);
        }
    }

    public function test_admin_can_create_operational_roles_inside_own_tenant_only(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $adminToken = $this->tokenFor($tenantA, 'Admin');

        foreach (['Recolector', 'Conductor'] as $operationalRole) {
            $email = strtolower($operationalRole).'.nuevo@maiz.test';

            $this->asToken($adminToken)->postJson('/api/users', [
                'name' => 'Operativo Nuevo',
                'email' => $email,
                'password' => 'password123',
                'rol' => $operationalRole,
                'tenant_id' => $tenantB->id,
            ])->assertCreated()
                ->assertJsonPath('user.rol', $operationalRole)
                ->assertJsonPath('user.tenant_id', $tenantA->id);

            $this->assertDatabaseHas('users', [
                'email' => $email,
                'tenant_id' => $tenantA->id,
                'rol' => $operationalRole,
            ]);
        }
    }

    public function test_non_admin_roles_receive_403_on_user_creation(): void
    {
        $tenant = Tenant::factory()->create();

        foreach (['Jefe', 'Recolector', 'Conductor'] as $role) {
            $token = $this->tokenFor($tenant, $role);

            $this->asToken($token)->postJson('/api/users', [
                'name' => 'No Autorizado',
                'email' => strtolower($role).'.blocked@maiz.test',
                'password' => 'password123',
                'rol' => 'Conductor',
            ])->assertForbidden();
        }
    }
}
