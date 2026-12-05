<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class BE02AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Tenant $tenant, string $rol): User
    {
        return User::factory()->forTenant($tenant)->create([
            'rol' => $rol,
        ]);
    }

    private function login(User $user): string
    {
        return $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()->json('token');
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
    }

    public function test_login_returns_token_user_role_and_tenant(): void
    {
        $tenant = Tenant::factory()->create(['nombre' => 'Tenant Acopio']);
        $jefe = $this->makeUser($tenant, 'Jefe');

        $this->postJson('/api/login', [
            'email' => strtoupper($jefe->email),
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.rol', 'Jefe')
            ->assertJsonPath('user.tenant_id', $tenant->id)
            ->assertJsonPath('user.tenant.id', $tenant->id)
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'tenant_id', 'name', 'email', 'rol', 'tenant' => ['id', 'nombre']],
            ]);
    }

    public function test_login_with_invalid_credentials_returns_401(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');

        $this->postJson('/api/login', [
            'email' => $jefe->email,
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_valid_token_resolves_the_caller_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $recolector = $this->makeUser($tenant, 'Recolector');
        $token = $this->login($recolector);

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $recolector->id)
            ->assertJsonPath('tenant_id', $tenant->id);
    }

    public function test_recolector_cannot_create_users(): void
    {
        $tenant = Tenant::factory()->create();
        $recolector = $this->makeUser($tenant, 'Recolector');
        $token = $this->login($recolector);

        $this->withToken($token)
            ->postJson('/api/users', [
                'name' => 'Nuevo Usuario',
                'email' => 'nuevo@maiz.test',
                'password' => 'password123',
                'rol' => 'Recolector',
            ])
            ->assertStatus(403);
    }

    public function test_only_admin_creates_users_inside_own_tenant_even_if_body_claims_another(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        $jefe = $this->makeUser($tenantA, 'Jefe');
        $admin = $this->makeUser($tenantA, 'Admin');
        $jefeToken = $this->login($jefe);
        $adminToken = $this->login($admin);

        $payload = [
            'name' => 'Recolector A',
            'email' => 'recolector.a@maiz.test',
            'password' => 'password123',
            'rol' => 'Conductor',
            // Attempt to smuggle another tenant; it must be ignored.
            'tenant_id' => $tenantB->id,
        ];

        $this->withToken($jefeToken)
            ->postJson('/api/users', $payload)
            ->assertStatus(403);

        $this->withToken($adminToken)
            ->postJson('/api/users', $payload)
            ->assertCreated()
            ->assertJsonPath('user.rol', 'Conductor')
            ->assertJsonPath('user.tenant_id', $tenantA->id);

        $created = User::where('email', 'recolector.a@maiz.test')->firstOrFail();
        $this->assertSame($tenantA->id, $created->tenant_id);

        $this->assertDatabaseMissing('users', [
            'email' => 'recolector.a@maiz.test',
            'tenant_id' => $tenantB->id,
        ]);
    }

    public function test_tenant_signup_creates_tenant_and_first_jefe(): void
    {
        $response = $this->postJson('/api/tenants', [
            'nombre' => 'Asociación Nueva',
            'ruc' => '1790000000099',
            'contacto' => 'Presidente',
            'precio_base' => 17.45,
            'precio_piso' => 17.45,
            'precio_techo' => 19.61,
            'admin' => [
                'name' => 'Jefe Inicial',
                'email' => 'jefe.inicial@maiz.test',
                'password' => 'password123',
            ],
        ])->assertCreated()
            ->assertJsonPath('tenant.nombre', 'Asociación Nueva')
            ->assertJsonPath('user.rol', 'Jefe');

        $tenant = Tenant::where('ruc', '1790000000099')->firstOrFail();

        $this->assertDatabaseHas('users', [
            'email' => 'jefe.inicial@maiz.test',
            'rol' => 'Jefe',
            'tenant_id' => $tenant->id,
        ]);

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $token = $this->login($jefe);

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        // Each real HTTP request builds a fresh guard; simulated requests in a
        // test share the cached user, so reset it before asserting revocation.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/user')->assertStatus(401);
    }

    public function test_role_gates_match_the_business_rules(): void
    {
        $tenant = Tenant::factory()->create();
        $jefe = $this->makeUser($tenant, 'Jefe');
        $recolector = $this->makeUser($tenant, 'Recolector');
        $admin = $this->makeUser($tenant, 'Admin');

        $this->assertTrue(Gate::forUser($jefe)->allows('confirm-price'));
        $this->assertTrue(Gate::forUser($jefe)->allows('manage-finances'));
        $this->assertTrue(Gate::forUser($jefe)->allows('manage-users'));

        $this->assertFalse(Gate::forUser($recolector)->allows('confirm-price'));
        $this->assertFalse(Gate::forUser($recolector)->allows('manage-finances'));
        $this->assertFalse(Gate::forUser($recolector)->allows('manage-users'));

        $this->assertFalse(Gate::forUser($admin)->allows('confirm-price'));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-users'));
    }
}
