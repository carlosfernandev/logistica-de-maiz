<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['provincia', 'canton', 'parroquia'])]
class Territorio extends Model
{
    /**
     * The shared territorios catalog has no timestamps.
     *
     * @var bool
     */
    public $timestamps = false;

    public function nodos(): HasMany
    {
        return $this->hasMany(Nodo::class);
    }
}
