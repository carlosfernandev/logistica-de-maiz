<?php

namespace App\Jobs;

use App\Models\MovimientoFinanciero;
use App\Models\NotificacionPedido;
use App\Models\PedidoVenta;
use App\Support\ComprobantePedidoHtml;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GenerarComprobantePedidoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $pedidoId,
        public int $tenantId,
        public string $tipo = 'entrega',
        public ?int $movimientoFinancieroId = null,
    ) {}

    public function handle(ComprobantePedidoHtml $plantilla): void
    {
        app(TenantContext::class)->run($this->tenantId, function () use ($plantilla): void {
            $pedido = PedidoVenta::query()->with(['comprador', 'items'])->findOrFail($this->pedidoId);
            $movimiento = $this->movimientoFinancieroId === null
                ? null
                : MovimientoFinanciero::query()->findOrFail($this->movimientoFinancieroId);

            $html = $plantilla->render($pedido, $this->tipo, $movimiento);
            $pdf = Pdf::loadHTML($html)->setPaper('a4');
            $filename = 'pedido-'.$pedido->id.'-'.$this->tipo.'-'.($this->movimientoFinancieroId ?? 'entrega').'.pdf';
            $path = 'comprobantes/'.$filename;
            Storage::disk('comprobantes')->put($path, $pdf->output());

            DB::transaction(function () use ($pedido, $path): void {
                $pedido->update(['comprobante_path' => $path]);

                $eventoClave = $this->tipo === 'pago'
                    ? 'pago-'.$this->movimientoFinancieroId
                    : 'entrega';
                NotificacionPedido::firstOrCreate(
                    [
                        'tenant_id' => $this->tenantId,
                        'pedido_venta_id' => $pedido->id,
                        'evento_clave' => $eventoClave,
                    ],
                    [
                        'tipo' => $this->tipo,
                        'mensaje' => $this->tipo === 'pago'
                            ? 'Se generó el comprobante del pago del pedido #'.$pedido->id.'.'
                            : 'Se generó el comprobante de entrega del pedido #'.$pedido->id.'.',
                        'fecha' => now(),
                    ],
                );
            });
        });
    }
}
