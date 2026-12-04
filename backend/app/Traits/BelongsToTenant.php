<?php

namespace App\Traits;

use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $tenantId = app(TenantContext::class)->id();

            if ($tenantId !== null) {
                $builder->where(
                    $builder->getModel()->getTable().'.tenant_id',
                    $tenantId,
                );
            }
        });

        static::creating(function ($model): void {
            $tenantId = app(TenantContext::class)->id();

            if ($tenantId !== null && $model->tenant_id === null) {
                $model->tenant_id = $tenantId;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
