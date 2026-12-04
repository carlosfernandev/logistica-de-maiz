<?php

namespace App\Support;

use App\Models\MovimientoFinanciero;
use App\Models\PedidoVenta;

class ComprobantePedidoHtml
{
    public function render(PedidoVenta $pedido, string $tipo, ?MovimientoFinanciero $movimiento = null): string
    {
        $titulo = $tipo === 'pago' ? 'Comprobante de pago' : 'Comprobante de entrega';
        $items = $pedido->items->map(function ($item): string {
            return '<tr><td>'.$this->escape($item->descripcion).'</td>'
                .'<td class="number">'.$this->escape($item->qq_solicitados).' qq</td>'
                .'<td class="number">$ '.$this->escape($item->precio_qq).'</td>'
                .'<td class="number">$ '.$this->escape($item->subtotal).'</td></tr>';
        })->implode('');

        $detalleEvento = $tipo === 'pago' && $movimiento !== null
            ? '<h2>Pago registrado</h2><p>Monto: $ '.$this->escape($movimiento->monto)
                .' · Método: '.$this->escape($movimiento->metodo)
                .' · Fecha: '.$this->escape($movimiento->fecha?->format('Y-m-d H:i'))
                .' · Saldo restante: $ '.$this->escape($movimiento->saldo_posterior).'</p>'
            : '<h2>Entrega confirmada</h2><p>Cantidad recibida: '.$this->escape($pedido->cantidad_recibida).' qq</p>';

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
            .'body{font-family:DejaVu Sans,sans-serif;color:#202a2d;font-size:12px}h1{color:#174c3c;font-size:22px}'
            .'h2{font-size:15px;color:#174c3c;margin:24px 0 8px}.meta{margin:18px 0;color:#526065}'
            .'table{width:100%;border-collapse:collapse;margin-top:18px}th{background:#eef3ef;color:#174c3c;text-align:left}'
            .'th,td{padding:9px;border-bottom:1px solid #dce4df}.number{text-align:right}.total{text-align:right;font-weight:bold;margin-top:16px}'
            .'</style></head><body><h1>'.$titulo.'</h1><div class="meta">Pedido #'.$pedido->id
            .' · Fecha de entrega: '.$this->escape($pedido->fecha_entrega?->format('Y-m-d'))
            .' · Estado: '.$this->escape($pedido->estado).'</div><p>Comprador: '.$this->escape($pedido->comprador?->nombre)
            .' · Factura externa: '.$this->escape($pedido->numero_factura ?? 'No registrada').'</p>'
            .$detalleEvento.'<table><thead><tr><th>Descripción</th><th class="number">Cantidad</th>'
            .'<th class="number">Precio por qq</th><th class="number">Subtotal</th></tr></thead><tbody>'.$items
            .'</tbody></table><p class="total">Total del pedido: $ '.$this->escape($pedido->total).'</p>'
            .'</body></html>';
    }

    private function escape(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
