<?php

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\VerifyTenantEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TenantOnboardingControlsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPayload(string $ruc = '1790012345001', string $email = 'jefe.nuevo@maiz.test'): array
    {
        return [
            'nombre' => 'Asociación Maíz Seguro',
            'ruc' => $ruc,
            'contacto' => 'Presidencia',
            'precio_base' => 17.45,
            'precio_piso' => 17.45,
            'precio_techo' => 19.61,
            'admin' => [
                'name' => 'Jefe Nuevo',
                'email' => $email,
                'password' => 'password123',
            ],
        ];
    }

    public function test_tenant_signup_does_not_issue_token_and_requires_email_verification(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/tenants', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('verification_required', true)
            ->assertJsonMissingPath('token');

        $userId = $response->json('user.id');
        $jefe = User::withoutGlobalScope('tenant')->findOrFail($userId);
        $this->assertNull($jefe->email_verified_at);

        // Login must be rejected before email verification.
        $this->postJson('/api/login', [
            'email' => 'jefe.nuevo@maiz.test',
            'password' => 'password123',
        ])->assertForbidden();

        $verificationUrl = null;
        Notification::assertSentTo($jefe, VerifyTenantEmailNotification::class, function (VerifyTenantEmailNotification $notification) use (&$verificationUrl): bool {
            $verificationUrl = $notification->verificationUrl;

            return true;
        });

        $this->assertNotNull($verificationUrl);

        // Tampered signature must fail.
        $this->getJson($verificationUrl.'tampered')->assertForbidden();

        // Valid signed link verifies email and unlocks login.
        $this->getJson($verificationUrl)->assertOk();

        $this->postJson('/api/login', [
            'email' => 'jefe.nuevo@maiz.test',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user']);
    }

    public function test_onboarding_invite_token_is_enforced_when_configured(): void
    {
        Notification::fake();
        Config::set('services.onboarding.invite_token', 'secret-invite-token');

        $this->postJson('/api/tenants', $this->validPayload('1790012346001', 'sin.token@maiz.test'))
            ->assertForbidden();

        $this->withHeader('X-Onboarding-Token', 'wrong-token')
            ->postJson('/api/tenants', $this->validPayload('1790012346001', 'mal.token@maiz.test'))
            ->assertForbidden();

        $this->withHeader('X-Onboarding-Token', 'secret-invite-token')
            ->postJson('/api/tenants', $this->validPayload('1790012346001', 'con.token@maiz.test'))
            ->assertCreated();
    }

    public function test_duplicate_ruc_or_email_returns_generic_conflict_without_enumeration(): void
    {
        Notification::fake();

        $existingTenant = Tenant::factory()->create(['ruc' => '1790012347001']);
        User::factory()->forTenant($existingTenant)->create([
            'email' => 'existente@maiz.test',
            'rol' => 'Jefe',
        ]);

        // Duplicate RUC only.
        $this->postJson('/api/tenants', $this->validPayload('1790012347001', 'otro@maiz.test'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['registro'])
            ->assertJsonMissingValidationErrors(['ruc', 'admin.email']);

        // Duplicate email only.
        $this->postJson('/api/tenants', $this->validPayload('1790012348001', 'existente@maiz.test'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['registro'])
            ->assertJsonMissingValidationErrors(['ruc', 'admin.email']);
    }

    public function test_tenant_signup_rate_limit_blocks_after_five_requests_per_hour(): void
    {
        Notification::fake();

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/tenants', $this->validPayload("179001234{$i}001", "jefe{$i}@maiz.test"))
                ->assertCreated();
        }

        $this->postJson('/api/tenants', $this->validPayload('1790012349001', 'jefe6@maiz.test'))
            ->assertStatus(429);
    }
}
