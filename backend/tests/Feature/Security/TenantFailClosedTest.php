<?php

namespace Tests\Feature\Security;

use App\Exceptions\MissingTenantContextException;
use App\Models\Finquero;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantFailClosedTest extends TestCase
{
    use RefreshDatabase;

    public function test_querying_tenant_scoped_model_without_context_throws_exception(): void
    {
        $tenant = Tenant::factory()->create();
        Finquero::create(['tenant_id' => $tenant->id, 'nombre' => 'Finquero A']);

        $this->expectException(MissingTenantContextException::class);

        Finquero::all();
    }

    public function test_creating_tenant_scoped_model_without_context_or_tenant_id_throws_exception(): void
    {
        $this->expectException(MissingTenantContextException::class);

        Finquero::create(['nombre' => 'Sin Tenant']);
    }

    public function test_tenant_context_run_scopes_queries_to_active_tenant(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        Finquero::create(['tenant_id' => $tenantA->id, 'nombre' => 'Finquero A']);
        Finquero::create(['tenant_id' => $tenantB->id, 'nombre' => 'Finquero B']);

        $context = app(TenantContext::class);

        $resultsA = $context->run($tenantA->id, fn () => Finquero::pluck('nombre')->all());
        $this->assertSame(['Finquero A'], $resultsA);

        // Context is restored to null after run(), so querying again fails closed.
        $this->expectException(MissingTenantContextException::class);
        Finquero::count();
    }

    public function test_without_tenant_scope_allows_explicit_global_query_and_restores_fail_closed(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();
        User::factory()->forTenant($tenantA)->create(['rol' => 'Jefe']);
        User::factory()->forTenant($tenantB)->create(['rol' => 'Jefe']);

        $context = app(TenantContext::class);

        $total = $context->withoutTenantScope(fn (): int => User::count());
        $this->assertSame(2, $total);

        $this->expectException(MissingTenantContextException::class);
        User::count();
    }
}
