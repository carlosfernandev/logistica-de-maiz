<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    /**
     * Resolve the token owner before ResolveTenantMiddleware sets TenantContext.
     */
    public function tokenable(): MorphTo
    {
        return parent::tokenable()->withoutGlobalScope('tenant');
    }
}
