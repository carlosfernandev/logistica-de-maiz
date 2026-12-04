<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'territorio_id', 'finquero_id', 'nombre', 'tipo', 'coordenadas'])]
class Nodo extends Model
{
    use BelongsToTenant;

    public function territorio(): BelongsTo
    {
        return $this->belongsTo(Territorio::class);
    }

    public function finquero(): BelongsTo
    {
        return $this->belongsTo(Finquero::class);
    }
}
