<?php

namespace App\Services;

use App\Models\Recepcion;
use App\Models\User;
use App\Models\Viaje;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ViajeService
{
    /**
     * Create the trip and load the given receptions into it atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function crear(array $data, User $user): Viaje
    {
        return DB::transaction(function () use ($data, $user): Viaje {
            $viaje = Viaje::create([
                'tenant_id' => $user->tenant_id,
                'camion_id' => $data['camion_id'],
                'conductor_id' => $data['conductor_id'] ?? null,
                'fecha' => $data['fecha'],
                'estado' => 'Abierto',
                'gastos_total' => 0,
            ]);

            Recepcion::query()
                ->whereIn('id', $data['recepcion_ids'])
                ->update(['viaje_id' => $viaje->id]);

            return $viaje->load([
                'camion',
                'conductor',
                'recepciones.nodo.territorio',
            ]);
        });
    }

    /**
     * Close the trip with the delivered weight and compute the physical loss
     * against the sum of loaded receptions.
     */
    public function cerrar(Viaje $viaje, float $pesoEntregado): Viaje
    {
        return DB::transaction(function () use ($viaje, $pesoEntregado): Viaje {
            if ($viaje->estado !== 'Abierto') {
                throw ValidationException::withMessages([
                    'viaje' => 'Solo se puede cerrar un viaje abierto.',
                ]);
            }

            $recepciones = $viaje->recepciones()->count();

            if ($recepciones === 0) {
                throw ValidationException::withMessages([
                    'viaje' => 'El viaje no tiene recepciones cargadas.',
                ]);
            }

            $cargaTotal = (float) $viaje->recepciones()->sum('qq_reales');
            $merma = round($cargaTotal - $pesoEntregado, 2);

            $viaje->update([
                'estado' => 'Cerrado',
                'peso_entregado' => $pesoEntregado,
                'merma' => $merma,
            ]);

            return $viaje->load([
                'camion',
                'conductor',
                'recepciones.nodo.territorio',
            ]);
        });
    }
}
