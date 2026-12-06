<?php

namespace App\Traits;

use App\Exceptions\MissingTenantContextException;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $context = app(TenantContext::class);
            $tenantId = $context->id();

            if ($tenantId !== null) {
                $builder->where(
                    $builder->getModel()->getTable().'.tenant_id',
                    $tenantId,
                );

                return;
            }

            if ($context->isBypassed()) {
                return;
            }

            throw MissingTenantContextException::forModel($builder->getModel()::class);
        });

        static::creating(function ($model): void {
            $context = app(TenantContext::class);
            $tenantId = $context->id();

            if ($tenantId !== null && $model->tenant_id === null) {
                $model->tenant_id = $tenantId;

                return;
            }

            if ($model->tenant_id === null && ! $context->isBypassed()) {
                throw MissingTenantContextException::forModel($model::class);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
