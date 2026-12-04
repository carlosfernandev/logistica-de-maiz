<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tenant_id',
    'camion_id',
    'conductor_id',
    'fecha',
    'estado',
    'peso_entregado',
    'merma',
    'gastos_total',
])]
class Viaje extends Model
{
    use BelongsToTenant;

    protected $table = 'viajes';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'peso_entregado' => 'decimal:2',
            'merma' => 'decimal:2',
            'gastos_total' => 'decimal:2',
        ];
    }

    public function camion(): BelongsTo
    {
        return $this->belongsTo(Camion::class);
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'conductor_id');
    }

    public function recepciones(): HasMany
    {
        return $this->hasMany(Recepcion::class);
    }
}
