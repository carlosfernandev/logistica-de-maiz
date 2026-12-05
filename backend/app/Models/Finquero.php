<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'nombre', 'telefono'])]
class Finquero extends Model
{
    use BelongsToTenant;

    protected function telefono(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => $value === null
            ? null
            : preg_replace('/[\s-]+/', '', $value));
    }

    public function nodos(): HasMany
    {
        return $this->hasMany(Nodo::class);
    }
}
