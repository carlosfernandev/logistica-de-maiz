<?php

namespace App\Services;

use App\Jobs\GenerarComprobantePedidoJob;
use App\Models\CuentaFinanciera;
use App\Models\Comprador;
use App\Models\ItemPedido;
use App\Models\MovimientoInventario;
use App\Models\Nodo;
use App\Models\PedidoVenta;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PedidoVentaService
{
    public function __construct(private readonly InventarioService $inventario) {}

    /** @param array<string, mixed> $data @return array{pedido: PedidoVenta, stock_disponible: string, advertencia_stock: bool} */
    public function crear(array $data, User $user): array
    {
        return DB::transaction(function () use ($data, $user): array {
            $nodo = Nodo::query()->lockForUpdate()->findOrFail($data['nodo_origen_id']);
            $stock = $this->inventario->stockDisponible($nodo->id);
            $cantidad = round(collect($data['items'])->sum(fn (array $item): float => (float) $item['qq_solicitados']), 2);

            $pedido = PedidoVenta::create([
                'tenant_id' => $user->tenant_id,
                'comprador_id' => $data['comprador_id'],
                'nodo_origen_id' => $nodo->id,
                'fecha_entrega' => $data['fecha_entrega'],
                'estado' => 'Pendiente',
                'total' => round(collect($data['items'])->sum(fn (array $item): float => (float) $item['qq_solicitados'] * (float) $item['precio_qq']), 2),
            ]);

            foreach ($data['items'] as $item) {
                $subtotal = round((float) $item['qq_solicitados'] * (float) $item['precio_qq'], 2);
                ItemPedido::create([
                    'tenant_id' => $user->tenant_id,
                    'pedido_venta_id' => $pedido->id,
                    'descripcion' => $item['descripcion'],
                    'qq_solicitados' => $item['qq_solicitados'],
                    'precio_qq' => $item['precio_qq'],
                    'subtotal' => $subtotal,
                ]);
            }

            return [
                'pedido' => $this->cargar($pedido),
                'stock_disponible' => number_format($stock, 2, '.', ''),
                'advertencia_stock' => $cantidad > $stock,
            ];
        });
    }

    public function cambiarEstado(PedidoVenta $pedido, string $nuevoEstado, ?float $cantidadRecibida, User $user): PedidoVenta
    {
        return DB::transaction(function () use ($pedido, $nuevoEstado, $cantidadRecibida, $user): PedidoVenta {
            $pedido = PedidoVenta::query()->lockForUpdate()->findOrFail($pedido->id);
            $permitidas = [
                'Pendiente' => ['Pagado', 'Procesando', 'Cancelado'],
                'Pagado' => ['Procesando', 'Cancelado'],
                'Procesando' => ['Enviado', 'Cancelado'],
                'Enviado' => [],
                'Cancelado' => [],
            ];

            if (! in_array($nuevoEstado, $permitidas[$pedido->estado] ?? [], true)) {
                throw ValidationException::withMessages(['estado' => 'La transición de estado solicitada no está permitida.']);
            }

            if ($nuevoEstado === 'Procesando') {
                Nodo::query()->lockForUpdate()->findOrFail($pedido->nodo_origen_id);
                $cantidad = (float) $pedido->items()->sum('qq_solicitados');
                $stock = $this->inventario->stockDisponible($pedido->nodo_origen_id);
                if ($cantidad > $stock) {
                    throw ValidationException::withMessages(['estado' => 'No hay stock suficiente para procesar este pedido.']);
                }
                $this->inventario->registrarSalida(
                    $pedido->nodo_origen_id,
                    $cantidad,
                    $user,
                    'Despacho del pedido #'.$pedido->id,
                    $pedido,
                );
            }

            if ($nuevoEstado === 'Cancelado') {
                $salida = MovimientoInventario::query()
                    ->where('tipo', 'salida')
                    ->where('referencia_type', $pedido->getMorphClass())
                    ->where('referencia_id', $pedido->id)
                    ->first();
                if ($salida !== null) {
                    $this->inventario->registrarReversa($salida, $user, 'Cancelación del pedido #'.$pedido->id);
                }
            }

            if ($nuevoEstado === 'Enviado') {
                $cantidadSolicitada = (float) $pedido->items()->sum('qq_solicitados');
                if ($cantidadRecibida === null || $cantidadRecibida <= 0 || $cantidadRecibida > $cantidadSolicitada) {
                    throw ValidationException::withMessages(['cantidad_recibida' => 'La cantidad recibida debe ser mayor que cero y no superar la cantidad solicitada.']);
                }
                $totalCobrar = round(((float) $pedido->total / $cantidadSolicitada) * $cantidadRecibida, 2);
                CuentaFinanciera::create([
                    'tenant_id' => $user->tenant_id,
                    'tipo' => 'por_cobrar',
                    'entidad_type' => Comprador::class,
                    'entidad_id' => $pedido->comprador_id,
                    'origen_type' => PedidoVenta::class,
                    'origen_id' => $pedido->id,
                    'monto_total' => $totalCobrar,
                    'saldo_pendiente' => $totalCobrar,
                    'estado' => 'pendiente',
                ]);
                $pedido->cantidad_recibida = $cantidadRecibida;
            }

            $pedido->estado = $nuevoEstado;
            $pedido->save();

            if ($nuevoEstado === 'Enviado') {
                GenerarComprobantePedidoJob::dispatch($pedido->id, $user->tenant_id, 'entrega');
            }

            return $this->cargar($pedido);
        });
    }

    public function registrarFactura(PedidoVenta $pedido, string $numeroFactura): PedidoVenta
    {
        return DB::transaction(function () use ($pedido, $numeroFactura): PedidoVenta {
            $pedido = PedidoVenta::query()->lockForUpdate()->findOrFail($pedido->id);
            if ($pedido->estado === 'Cancelado') {
                throw ValidationException::withMessages(['numero_factura' => 'No se puede facturar un pedido cancelado.']);
            }
            if ($pedido->numero_factura !== null) {
                throw ValidationException::withMessages(['numero_factura' => 'El número de factura de este pedido ya fue registrado.']);
            }
            $pedido->numero_factura = $numeroFactura;
            $pedido->save();

            return $this->cargar($pedido);
        });
    }

    public function cargar(PedidoVenta $pedido): PedidoVenta
    {
        return $pedido->load(['comprador', 'nodoOrigen', 'items']);
    }
}
