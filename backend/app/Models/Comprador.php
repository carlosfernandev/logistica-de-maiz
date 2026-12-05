<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tenant_id', 'nombre', 'telefono', 'punto_entrega'])]
class Comprador extends Model
{
    use BelongsToTenant;

    /**
     * Eloquent would otherwise pluralize to the English "compradors".
     *
     * @var string
     */
    protected $table = 'compradores';

    protected function telefono(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => $value === null
            ? null
            : preg_replace('/[\s-]+/', '', $value));
    }
}
