<?php

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('login');
    }

    public function test_sixth_login_attempt_after_five_failures_returns_429_without_token(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(401)
                ->assertJsonPath('message', 'Credenciales inválidas.');
        }

        // Even with the valid password, the 6th attempt within 10 minutes must be blocked.
        $blocked = $this->postJson('/api/login', [
            'email' => strtoupper($user->email),
            'password' => 'password',
        ]);

        $blocked->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonMissingPath('token');
    }

    public function test_valid_login_succeeds_after_ten_minute_lockout_window(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Recolector']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertStatus(429);

        $this->travel(601)->seconds();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user']);
    }

    public function test_non_existent_email_follows_same_generic_401_and_429_responses(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'no-existe@maiz.test',
                'password' => 'wrong-password',
            ])->assertStatus(401)
                ->assertJsonPath('message', 'Credenciales inválidas.');
        }

        $this->postJson('/api/login', [
            'email' => 'no-existe@maiz.test',
            'password' => 'wrong-password',
        ])->assertStatus(429)
            ->assertJsonMissingPath('token');
    }

    public function test_lockout_on_one_account_does_not_block_another_account_from_same_ip(): void
    {
        $tenant = Tenant::factory()->create();
        $lockedUser = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);
        $otherUser = User::factory()->forTenant($tenant)->create(['rol' => 'Recolector']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => $lockedUser->email,
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => $lockedUser->email,
            'password' => 'password',
        ])->assertStatus(429);

        $this->postJson('/api/login', [
            'email' => $otherUser->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonStructure(['token']);
    }

    public function test_successful_login_resets_failed_attempt_counter(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->forTenant($tenant)->create(['rol' => 'Jefe']);

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        // Counter was cleared, so 4 new failures still return 401 instead of 429.
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }
    }

    public function test_login_and_tenant_signup_routes_have_throttle_middleware(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes());

        $loginRoute = $routes->first(fn ($route) => $route->uri() === 'api/login');
        $tenantsRoute = $routes->first(
            fn ($route) => $route->uri() === 'api/tenants' && in_array('POST', $route->methods(), true)
        );

        $this->assertNotNull($loginRoute);
        $this->assertNotNull($tenantsRoute);
        $this->assertContains('throttle:login', $loginRoute->gatherMiddleware());
        $this->assertContains('throttle:tenant-signup', $tenantsRoute->gatherMiddleware());
    }
}
