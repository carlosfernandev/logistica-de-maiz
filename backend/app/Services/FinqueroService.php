<?php

namespace App\Services;

use App\Models\Finquero;
use App\Models\Nodo;
use Illuminate\Support\Facades\DB;

class FinqueroService
{
    /**
     * Create a finquero and optionally attach existing finca nodes.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Finquero
    {
        return DB::transaction(function () use ($data): Finquero {
            $fincas = $data['fincas'] ?? null;
            unset($data['fincas']);

            $finquero = Finquero::create($data);

            if (is_array($fincas)) {
                $this->syncFincas($finquero, $fincas);
            }

            return $finquero->load('nodos');
        });
    }

    /**
     * Update a finquero and, when provided, synchronize its finca nodes.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Finquero $finquero, array $data): Finquero
    {
        return DB::transaction(function () use ($finquero, $data): Finquero {
            $hasFincas = array_key_exists('fincas', $data);
            $fincas = $data['fincas'] ?? [];
            unset($data['fincas']);

            $finquero->update($data);

            if ($hasFincas) {
                $this->syncFincas($finquero, $fincas);
            }

            return $finquero->load('nodos');
        });
    }

    /**
     * Attach the given finca nodes and detach any previously linked fincas
     * that are no longer in the list. The active tenant scope keeps this
     * operation inside the caller's tenant.
     *
     * @param  array<int|string>  $ids
     */
    private function syncFincas(Finquero $finquero, array $ids): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        $detach = Nodo::where('finquero_id', $finquero->id);

        if ($ids !== []) {
            $detach->whereNotIn('id', $ids);
        }

        $detach->update(['finquero_id' => null]);

        if ($ids !== []) {
            Nodo::whereIn('id', $ids)->update(['finquero_id' => $finquero->id]);
        }
    }
}
