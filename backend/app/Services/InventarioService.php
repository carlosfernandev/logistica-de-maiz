<?php

namespace App\Services;

use App\Models\MovimientoInventario;
use App\Models\Nodo;
use App\Models\Recepcion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    /** Return ledger-derived stock for one node. */
    public function stockDisponible(int $nodoId): float
    {
        return round((float) MovimientoInventario::query()
            ->where('nodo_id', $nodoId)
            ->selectRaw("COALESCE(SUM(CASE
                WHEN tipo = 'entrada' THEN qq
                WHEN tipo = 'salida' THEN -qq
                WHEN tipo IN ('ajuste', 'reversa') THEN qq
                ELSE 0 END), 0) as stock")
            ->value('stock'),  2);
    }

    /**
     * Register a stock entry atomically.
     */
    public function registrarEntrada(
        int $nodoId,
        float $qq,
        User $user,
        ?string $motivo = null,
        ?Model $referencia = null,
        ?int $viajeId = null,
    ): MovimientoInventario {
        return $this->registrar('entrada', $this->magnitud($qq), $nodoId, $user, $motivo, $referencia, $viajeId);
    }

    /**
     * Register a stock exit atomically.
     */
    public function registrarSalida(
        int $nodoId,
        float $qq,
        User $user,
        ?string $motivo = null,
        ?Model $referencia = null,
        ?int $viajeId = null,
    ): MovimientoInventario {
        return $this->registrar('salida', $this->magnitud($qq), $nodoId, $user, $motivo, $referencia, $viajeId);
    }

    /**
     * Register a signed stock adjustment atomically. A positive qq increases
     * the stock and a negative qq decreases it.
     */
    public function registrarAjuste(
        int $nodoId,
        float $qq,
        User $user,
        string $motivo,
    ): MovimientoInventario {
        if ($qq === 0.0) {
            throw ValidationException::withMessages([
                'qq' => 'La cantidad del ajuste no puede ser cero.',
            ]);
        }

        return $this->registrar('ajuste', $qq, $nodoId, $user, $motivo);
    }

    /**
     * Register the reverse of a previous movement, restoring its stock effect.
     */
    public function registrarReversa(
        MovimientoInventario $movimiento,
        User $user,
        ?string $motivo = null,
    ): MovimientoInventario {
        return DB::transaction(function () use ($movimiento, $user, $motivo): MovimientoInventario {
            $alreadyReversed = MovimientoInventario::query()
                ->where('tipo', 'reversa')
                ->where('referencia_type', MovimientoInventario::class)
                ->where('referencia_id', $movimiento->id)
                ->exists();

            if ($alreadyReversed) {
                throw ValidationException::withMessages([
                    'referencia_id' => 'El movimiento ya fue revertido.',
                ]);
            }

            $delta = -$this->efecto($movimiento);

            return MovimientoInventario::create([
                'tenant_id' => $user->tenant_id,
                'nodo_id' => $movimiento->nodo_id,
                'viaje_id' => $movimiento->viaje_id,
                'tipo' => 'reversa',
                'qq' => $delta,
                'motivo' => $motivo ?? 'Reversa del movimiento #'.$movimiento->id,
                'referencia_type' => MovimientoInventario::class,
                'referencia_id' => $movimiento->id,
                'user_id' => $user->id,
            ]);
        });
    }

    /**
     * Derive the stock per node from the movement ledger.
     *
     * @return array<int, array{nodo_id: int, nombre: string, tipo: string, stock_qq: string}>
     */
    public function stockPorNodo(): array
    {
        $movimientos = MovimientoInventario::query()
            ->selectRaw(
                "nodo_id, COALESCE(SUM(CASE
                    WHEN tipo = 'entrada' THEN qq
                    WHEN tipo = 'salida' THEN -qq
                    WHEN tipo = 'ajuste' THEN qq
                    WHEN tipo = 'reversa' THEN qq
                    ELSE 0 END), 0) as stock",
            )
            ->groupBy('nodo_id')
            ->get();

        $stocks = $movimientos->mapWithKeys(
            fn (MovimientoInventario $row): array => [(int) $row->nodo_id => (float) $row->stock],
        );

        return Nodo::query()
            ->orderBy('nombre')
            ->get()
            ->map(fn (Nodo $nodo): array => [
                'nodo_id' => $nodo->id,
                'nombre' => $nodo->nombre,
                'tipo' => $nodo->tipo,
                'stock_qq' => number_format($stocks[$nodo->id] ?? 0.0, 2, '.', ''),
            ])
            ->all();
    }

    /**
     * Sum of the quantities loaded into trips that are still open.
     */
    public function totalEnTransito(): float
    {
        return round((float) Recepcion::query()
            ->whereHas('viaje', fn ($query) => $query->where('estado', 'Abierto'))
            ->sum('qq_reales'), 2);
    }

    /**
     * Create the movement inside a transaction.
     */
    private function registrar(
        string $tipo,
        float $qq,
        int $nodoId,
        User $user,
        ?string $motivo,
        ?Model $referencia = null,
        ?int $viajeId = null,
    ): MovimientoInventario {
        return DB::transaction(function () use ($tipo, $qq, $nodoId, $user, $motivo, $referencia, $viajeId): MovimientoInventario {
            return MovimientoInventario::create([
                'tenant_id' => $user->tenant_id,
                'nodo_id' => $nodoId,
                'viaje_id' => $viajeId,
                'tipo' => $tipo,
                'qq' => $qq,
                'motivo' => $motivo,
                'referencia_type' => $referencia?->getMorphClass(),
                'referencia_id' => $referencia?->getKey(),
                'user_id' => $user->id,
            ]);
        });
    }

    /**
     * Signed stock effect of a movement.
     */
    private function efecto(MovimientoInventario $movimiento): float
    {
        $qq = (float) $movimiento->qq;

        return $movimiento->tipo === 'salida' ? -$qq : $qq;
    }

    /**
     * Ensure a magnitude is strictly positive.
     */
    private function magnitud(float $qq): float
    {
        if ($qq <= 0) {
            throw ValidationException::withMessages([
                'qq' => 'La cantidad debe ser mayor que cero.',
            ]);
        }

        return $qq;
    }
}
