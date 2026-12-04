<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['tenant_id', 'nodo_id', 'viaje_id', 'tipo', 'qq', 'motivo', 'referencia_type', 'referencia_id', 'user_id'])]
class MovimientoInventario extends Model
{
    use BelongsToTenant;

    protected $table = 'movimientos_inventario';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qq' => 'decimal:2',
        ];
    }

    public function nodo(): BelongsTo
    {
        return $this->belongsTo(Nodo::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referencia(): MorphTo
    {
        return $this->morphTo();
    }
}
