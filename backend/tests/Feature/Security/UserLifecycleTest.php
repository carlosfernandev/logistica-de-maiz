<?php

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class UserLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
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

    public function test_admin_can_list_update_role_and_deactivate_operational_users_in_own_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $adminA = User::factory()->forTenant($tenantA)->create(['rol' => 'Admin']);
        $jefeA = User::factory()->forTenant($tenantA)->create(['rol' => 'Jefe']);
        $recolectorA = User::factory()->forTenant($tenantA)->create(['rol' => 'Recolector']);
        $conductorB = User::factory()->forTenant($tenantB)->create(['rol' => 'Conductor']);

        $adminToken = $this->tokenFor($adminA);
        $recolectorToken = $this->tokenFor($recolectorA);

        $this->asToken($adminToken)
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonMissing(['id' => $conductorB->id]);

        // Cross-tenant update returns 404.
        $this->asToken($adminToken)
            ->patchJson('/api/users/'.$conductorB->id, ['activo' => false])
            ->assertNotFound();

        // Admin cannot modify Jefe.
        $this->asToken($adminToken)
            ->patchJson('/api/users/'.$jefeA->id, ['activo' => false])
            ->assertForbidden();

        // Deactivating operational user revokes existing tokens and blocks login.
        $this->asToken($adminToken)
            ->patchJson('/api/users/'.$recolectorA->id, ['activo' => false])
            ->assertOk()
            ->assertJsonPath('user.activo', false);

        $this->assertSame(0, $recolectorA->tokens()->count());

        $this->asToken($recolectorToken)->getJson('/api/user')->assertStatus(401);

        $this->postJson('/api/login', [
            'email' => $recolectorA->email,
            'password' => 'password',
        ])->assertForbidden();

        // Reactivating allows login again.
        $this->asToken($adminToken)
            ->patchJson('/api/users/'.$recolectorA->id, ['activo' => true, 'rol' => 'Conductor'])
            ->assertOk()
            ->assertJsonPath('user.activo', true)
            ->assertJsonPath('user.rol', 'Conductor');

        $this->postJson('/api/login', [
            'email' => $recolectorA->email,
            'password' => 'password',
        ])->assertOk();
    }

    public function test_inactive_user_with_existing_token_is_blocked_on_protected_routes(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Recolector']);
        $token = $this->tokenFor($user);

        // Simulate deactivation directly in DB while a token still exists.
        $user->forceFill(['activo' => false])->save();

        $this->asToken($token)->getJson('/api/user')->assertForbidden();
    }

    public function test_admin_can_revoke_operational_user_sessions(): void
    {
        $tenant = Tenant::factory()->create();
        $admin = User::factory()->forTenant($tenant)->create(['rol' => 'Admin']);
        $conductor = User::factory()->forTenant($tenant)->create(['rol' => 'Conductor']);

        $adminToken = $this->tokenFor($admin);
        $conductorToken = $this->tokenFor($conductor);

        $this->asToken($adminToken)
            ->postJson('/api/users/'.$conductor->id.'/revoke-sessions')
            ->assertOk()
            ->assertJsonPath('revoked_tokens', 1);

        $this->asToken($conductorToken)->getJson('/api/user')->assertStatus(401);
    }

    public function test_authenticated_password_change_enforces_policy_and_revokes_all_tokens(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Recolector']);

        $token1 = $this->tokenFor($user);
        $token2 = $this->tokenFor($user);

        // Weak password (<12 chars) must fail with 422.
        $this->asToken($token1)->putJson('/api/auth/password', [
            'current_password' => 'password',
            'password' => 'short123',
            'password_confirmation' => 'short123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->asToken($token1)->putJson('/api/auth/password', [
            'current_password' => 'password',
            'password' => 'NuevaClaveSegura123',
            'password_confirmation' => 'NuevaClaveSegura123',
        ])->assertOk();

        $this->asToken($token1)->getJson('/api/user')->assertStatus(401);
        $this->asToken($token2)->getJson('/api/user')->assertStatus(401);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'NuevaClaveSegura123',
        ])->assertOk();
    }

    public function test_password_reset_flow_updates_password_and_revokes_prior_sessions(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);
        $oldToken = $this->tokenFor($user);

        $this->postJson('/api/auth/forgot-password', ['email' => 'desconocido@maiz.test'])->assertOk();
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();

        $resetToken = Password::broker()->createToken($user);

        $this->postJson('/api/auth/reset-password', [
            'token' => $resetToken,
            'email' => $user->email,
            'password' => 'ClaveRestablecida123',
            'password_confirmation' => 'ClaveRestablecida123',
        ])->assertOk();

        $this->asToken($oldToken)->getJson('/api/user')->assertStatus(401);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'ClaveRestablecida123',
        ])->assertOk();
    }
}
