<?php

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Models\User;
use App\Support\TokenPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class TokenLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_issues_prefixed_token_with_explicit_expiration_and_role_abilities(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);

        $response = $this->postJson('/api/login', [
            'email' => $jefe->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user']);

        $plainToken = $response->json('token');
        $this->assertStringStartsWith(Config::get('sanctum.token_prefix'), explode('|', $plainToken, 2)[1] ?? $plainToken);

        $storedToken = $jefe->tokens()->firstOrFail();
        $this->assertNotNull($storedToken->expires_at);
        $this->assertSame(TokenPolicy::abilitiesForRole('Jefe'), $storedToken->abilities);
        $this->assertNotSame(['*'], $storedToken->abilities);
    }

    public function test_expired_token_is_rejected_with_401(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Recolector']);

        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk();

        $ttl = (int) Config::get('sanctum.expiration', 120);
        $this->travel($ttl + 1)->minutes();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertStatus(401);
    }

    public function test_refresh_rotates_token_and_revokes_previous_token(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);

        $oldToken = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $refreshResponse = $this->withToken($oldToken)
            ->postJson('/api/auth/refresh')
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user']);

        $newToken = $refreshResponse->json('token');
        $this->assertNotSame($oldToken, $newToken);
        $this->assertSame(1, $user->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)
            ->getJson('/api/user')
            ->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->withToken($newToken)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_logout_all_revokes_all_tokens_for_user_without_affecting_other_users(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $userA = User::factory()->forTenant($tenantA)->create(['rol' => 'Jefe']);
        $userB = User::factory()->forTenant($tenantB)->create(['rol' => 'Jefe']);

        $tokenA1 = $this->postJson('/api/login', [
            'email' => $userA->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $tokenA2 = $this->postJson('/api/login', [
            'email' => $userA->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $tokenB = $this->postJson('/api/login', [
            'email' => $userB->email,
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->assertSame(2, $userA->tokens()->count());

        $this->withToken($tokenA1)
            ->postJson('/api/logout-all')
            ->assertOk()
            ->assertJsonPath('revoked_tokens', 2);

        $this->assertSame(0, $userA->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenA1)->getJson('/api/user')->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenA2)->getJson('/api/user')->assertStatus(401);

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/user')->assertOk()->assertJsonPath('id', $userB->id);
    }
}
