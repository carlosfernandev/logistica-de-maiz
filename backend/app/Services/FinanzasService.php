<?php

namespace App\Services;

use App\Jobs\GenerarComprobantePedidoJob;
use App\Models\Comprador;
use App\Models\CuentaFinanciera;
use App\Models\Finquero;
use App\Models\MovimientoFinanciero;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinanzasService
{
    /** @param array{cuenta_id: int, monto: numeric-string|float|int, metodo: string} $data */
    public function registrarMovimiento(array $data, User $user): MovimientoFinanciero
    {
        return DB::transaction(function () use ($data, $user): MovimientoFinanciero {
            $cuenta = CuentaFinanciera::query()->lockForUpdate()->findOrFail($data['cuenta_id']);
            if ($cuenta->estado === 'anulada' || (float) $cuenta->saldo_pendiente <= 0) {
                throw ValidationException::withMessages(['cuenta_id' => 'La cuenta no tiene saldo pendiente disponible.']);
            }

            $monto = round((float) $data['monto'], 2);
            $saldoAnterior = round((float) $cuenta->saldo_pendiente, 2);
            if ($monto > $saldoAnterior) {
                throw ValidationException::withMessages(['monto' => 'El monto supera el saldo pendiente de la cuenta.']);
            }

            $tipo = $cuenta->tipo === 'por_pagar' ? 'pago' : 'cobro';
            $saldoPosterior = round($saldoAnterior - $monto, 2);
            $cuenta->saldo_pendiente = number_format($saldoPosterior, 2, '.', '');
            $cuenta->estado = $saldoPosterior === 0.0 ? 'pagada' : 'parcial';
            $cuenta->save();

            $movimiento = MovimientoFinanciero::create([
                'tenant_id' => $user->tenant_id,
                'cuenta_id' => $cuenta->id,
                'tipo' => $tipo,
                'monto' => number_format($monto, 2, '.', ''),
                'metodo' => $data['metodo'],
                'user_id' => $user->id,
                'fecha' => now(),
                'saldo_anterior' => number_format($saldoAnterior, 2, '.', ''),
                'saldo_posterior' => number_format($saldoPosterior, 2, '.', ''),
            ]);

            if ($cuenta->tipo === 'por_cobrar' && $cuenta->origen_type === \App\Models\PedidoVenta::class) {
                GenerarComprobantePedidoJob::dispatch($cuenta->origen_id, $user->tenant_id, 'pago', $movimiento->id);
            }

            return $movimiento;
        });
    }

    public function reversar(int $movimientoId, string $motivo, User $user): MovimientoFinanciero
    {
        return DB::transaction(function () use ($movimientoId, $motivo, $user): MovimientoFinanciero {
            $original = MovimientoFinanciero::query()->lockForUpdate()->findOrFail($movimientoId);
            if ($original->tipo === 'reversa') {
                throw ValidationException::withMessages(['movimiento_id' => 'Una reversa no se puede revertir.']);
            }
            if (MovimientoFinanciero::query()->where('movimiento_origen_id', $original->id)->exists()) {
                throw ValidationException::withMessages(['movimiento_id' => 'El movimiento ya fue revertido.']);
            }

            $cuenta = CuentaFinanciera::query()->lockForUpdate()->findOrFail($original->cuenta_id);
            $saldoAnterior = round((float) $cuenta->saldo_pendiente, 2);
            $monto = round((float) $original->monto, 2);
            $saldoPosterior = round($saldoAnterior + $monto, 2);
            if ($saldoPosterior > (float) $cuenta->monto_total) {
                throw ValidationException::withMessages(['movimiento_id' => 'La reversa excedería el monto total de la cuenta.']);
            }

            $cuenta->saldo_pendiente = number_format($saldoPosterior, 2, '.', '');
            $cuenta->estado = $saldoPosterior === (float) $cuenta->monto_total ? 'pendiente' : 'parcial';
            $cuenta->save();

            return MovimientoFinanciero::create([
                'tenant_id' => $user->tenant_id,
                'cuenta_id' => $cuenta->id,
                'tipo' => 'reversa',
                'monto' => number_format($monto, 2, '.', ''),
                'metodo' => $original->metodo,
                'motivo' => $motivo,
                'user_id' => $user->id,
                'fecha' => now(),
                'saldo_anterior' => number_format($saldoAnterior, 2, '.', ''),
                'saldo_posterior' => number_format($saldoPosterior, 2, '.', ''),
                'movimiento_origen_id' => $original->id,
            ]);
        });
    }

    /** @return array{por_pagar: array{saldo_total: string, finqueros: array<int, array<string, mixed>>}, por_cobrar: array{saldo_total: string, compradores: array<int, array<string, mixed>>}} */
    public function saldos(): array
    {
        $accounts = CuentaFinanciera::query()
            ->with('entidad')
            ->where('saldo_pendiente', '>', 0)
            ->orderBy('id')
            ->get();

        $payables = $this->agruparSaldos($accounts->where('tipo', 'por_pagar'), Finquero::class);
        $receivables = $this->agruparSaldos($accounts->where('tipo', 'por_cobrar'), Comprador::class);

        return [
            'por_pagar' => [
                'saldo_total' => $this->totalSaldos($payables),
                'finqueros' => $payables,
            ],
            'por_cobrar' => [
                'saldo_total' => $this->totalSaldos($receivables),
                'compradores' => $receivables,
            ],
        ];
    }

    /** @param iterable<CuentaFinanciera> $accounts @return array<int, array<string, mixed>> */
    private function agruparSaldos(iterable $accounts, string $entidadType): array
    {
        $grupos = [];
        foreach ($accounts as $cuenta) {
            if ($cuenta->entidad_type !== $entidadType || $cuenta->entidad === null) {
                continue;
            }
            $key = (string) $cuenta->entidad_id;
            if (! isset($grupos[$key])) {
                $grupos[$key] = [
                    'entidad_id' => (int) $cuenta->entidad_id,
                    'nombre' => $cuenta->entidad->nombre,
                    'saldo_pendiente' => 0.0,
                    'cuentas' => [],
                ];
            }
            $grupos[$key]['saldo_pendiente'] += (float) $cuenta->saldo_pendiente;
            $grupos[$key]['cuentas'][] = [
                'id' => $cuenta->id,
                'origen_type' => class_basename($cuenta->origen_type),
                'origen_id' => $cuenta->origen_id,
                'monto_total' => $cuenta->monto_total,
                'saldo_pendiente' => $cuenta->saldo_pendiente,
                'estado' => $cuenta->estado,
            ];
        }

        return array_values(array_map(function (array $grupo): array {
            $grupo['saldo_pendiente'] = number_format(round($grupo['saldo_pendiente'], 2), 2, '.', '');
            return $grupo;
        }, $grupos));
    }

    /** @param array<int, array<string, mixed>> $grupos */
    private function totalSaldos(array $grupos): string
    {
        return number_format(round(array_sum(array_map(fn (array $grupo): float => (float) $grupo['saldo_pendiente'], $grupos)), 2), 2, '.', '');
    }
}
