<?php

namespace App\Services;

use App\Models\CuentaFinanciera;
use App\Models\Finquero;
use App\Models\MovimientoInventario;
use App\Models\OrdenRecoleccion;
use App\Models\Recepcion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecepcionService
{
    /**
     * Register the physical reception and its inventory entry atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function registrar(OrdenRecoleccion $orden, array $data, User $user): Recepcion
    {
        return DB::transaction(function () use ($orden, $data, $user): Recepcion {
            if ($orden->estado !== 'pendiente') {
                throw ValidationException::withMessages([
                    'orden_id' => 'Solo se puede registrar una recepción para una orden pendiente.',
                ]);
            }

            if ($orden->recepcion()->exists()) {
                throw ValidationException::withMessages([
                    'orden_id' => 'La orden ya tiene una recepción registrada.',
                ]);
            }

            $recepcion = Recepcion::create([
                'tenant_id' => $user->tenant_id,
                'orden_recoleccion_id' => $orden->id,
                'nodo_id' => $orden->nodo_id,
                'qq_reales' => $data['qq_reales'],
                'humedad' => $data['humedad'],
                'impurezas' => $data['impurezas'],
                'fecha_hora_real' => $data['fecha_hora_real'],
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            $orden->update(['estado' => 'concretada']);

            MovimientoInventario::create([
                'tenant_id' => $user->tenant_id,
                'nodo_id' => $orden->nodo_id,
                'tipo' => 'entrada',
                'qq' => $recepcion->qq_reales,
                'motivo' => 'Recepción en finca',
                'referencia_type' => Recepcion::class,
                'referencia_id' => $recepcion->id,
                'user_id' => $user->id,
            ]);

            return $recepcion->load(['orden.nodo.territorio', 'nodo.territorio']);
        });
    }

    /**
     * Confirm the final price, calculate the payable total and generate the
     * finquero account payable in the same transaction.
     *
     * @return array{recepcion: Recepcion, advertencia_precio: bool, cuenta: CuentaFinanciera}
     */
    public function confirmarPrecio(Recepcion $recepcion, float $precioFinal, User $user): array
    {
        return DB::transaction(function () use ($recepcion, $precioFinal, $user): array {
            if ($recepcion->precio_final !== null) {
                throw ValidationException::withMessages([
                    'precio_final' => 'El precio final de esta recepción ya fue confirmado.',
                ]);
            }

            $total = round((float) $recepcion->qq_reales * $precioFinal, 2);

            $recepcion->update([
                'precio_final' => $precioFinal,
                'total' => $total,
            ]);

            $tenant = $user->tenant;

            $advertencia = $tenant !== null
                && $tenant->precio_piso !== null
                && $tenant->precio_techo !== null
                && (
                    $precioFinal < (float) $tenant->precio_piso
                    || $precioFinal > (float) $tenant->precio_techo
                );

            $finqueroId = $recepcion->orden?->nodo?->finquero_id;

            if ($finqueroId === null) {
                throw ValidationException::withMessages([
                    'precio_final' => 'La finca de la recepción no tiene un finquero asociado.',
                ]);
            }

            $cuenta = CuentaFinanciera::create([
                'tenant_id' => $user->tenant_id,
                'tipo' => 'por_pagar',
                'entidad_type' => Finquero::class,
                'entidad_id' => $finqueroId,
                'origen_type' => Recepcion::class,
                'origen_id' => $recepcion->id,
                'monto_total' => $total,
                'saldo_pendiente' => $total,
                'estado' => 'pendiente',
            ]);

            return [
                'recepcion' => $recepcion->load(['orden.nodo.territorio', 'nodo.territorio']),
                'advertencia_precio' => $advertencia,
                'cuenta' => $cuenta,
            ];
        });
    }
}
