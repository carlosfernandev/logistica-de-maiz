<?php

namespace App\Services;

use App\Models\CuentaFinanciera;
use App\Models\Finquero;
use App\Models\OrdenRecoleccion;
use App\Models\Recepcion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecepcionService
{
    public function __construct(private readonly InventarioService $inventario) {}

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

            $this->inventario->registrarEntrada(
                $orden->nodo_id,
                (float) $recepcion->qq_reales,
                $user,
                'Recepción en finca',
                $recepcion,
            );

            return $recepcion->load(['orden.nodo.territorio', 'nodo.territorio']);
        });
    }

    /**
     * Confirm the final price, calculate the payable total and generate the
     * finquero account payable in the same transaction.
     *
     * @return array{recepcion: Recepcion, advertencia_precio: bool, confirmada: bool, cuenta: CuentaFinanciera|null}
     */
    public function confirmarPrecio(Recepcion $recepcion, float $precioFinal, User $user, bool $confirmarFueraBanda = false): array
    {
        return DB::transaction(function () use ($recepcion, $precioFinal, $user, $confirmarFueraBanda): array {
            if ($recepcion->precio_final !== null) {
                throw ValidationException::withMessages([
                    'precio_final' => 'El precio final de esta recepción ya fue confirmado.',
                ]);
            }

            $tenant = $user->tenant;
            $advertencia = $tenant !== null
                && $tenant->precio_piso !== null
                && $tenant->precio_techo !== null
                && (
                    $precioFinal < (float) $tenant->precio_piso
                    || $precioFinal > (float) $tenant->precio_techo
                );

            if ($advertencia && ! $confirmarFueraBanda) {
                return [
                    'recepcion' => $recepcion->load(['orden.nodo.territorio', 'nodo.territorio']),
                    'advertencia_precio' => true,
                    'confirmada' => false,
                    'cuenta' => null,
                ];
            }

            $total = round((float) $recepcion->qq_reales * $precioFinal, 2);

            $recepcion->update([
                'precio_final' => $precioFinal,
                'total' => $total,
            ]);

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
                'confirmada' => true,
                'cuenta' => $cuenta,
            ];
        });
    }
}
