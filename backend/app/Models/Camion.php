<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'placa', 'capacidad_qq'])]
class Camion extends Model
{
    use BelongsToTenant;

    protected $table = 'camiones';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacidad_qq' => 'decimal:2',
        ];
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class);
    }
}
