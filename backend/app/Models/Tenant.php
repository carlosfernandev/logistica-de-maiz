<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'ruc', 'contacto', 'precio_base', 'precio_piso', 'precio_techo'])]
class Tenant extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio_base' => 'decimal:2',
            'precio_piso' => 'decimal:2',
            'precio_techo' => 'decimal:2',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function finqueros(): HasMany
    {
        return $this->hasMany(Finquero::class);
    }

    public function nodos(): HasMany
    {
        return $this->hasMany(Nodo::class);
    }

    public function compradores(): HasMany
    {
        return $this->hasMany(Comprador::class);
    }
}
