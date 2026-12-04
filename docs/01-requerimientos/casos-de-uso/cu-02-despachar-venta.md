# CU-02: Despachar una venta a un comprador

> Versión 0.1 (borrador) · 03/12/2026 · Parte del [SRS](../srs.md), sección 6

## Especificación

| Campo | Contenido |
|---|---|
| **ID** | CU-02 |
| **Actor primario** | Jefe |
| **Actores secundarios** | Conductor, Comprador |
| **RF relacionados** | `RF-040`, `RF-050`, `RF-051`, `RF-052`, `RF-053`, `RF-054`, `RF-055`, `RF-061`, `RF-062` |
| **RNF relacionados** | `RNF-001`, `RNF-007` |
| **Precondición** | Existe un pedido de venta en estado *pendiente* (`RF-050`) y el tenant cuenta con stock disponible en nodo o en tránsito. |
| **Postcondición** | Pedido de venta marcado como *entregado*; stock descontado según lo despachado; cuenta por cobrar generada por la cantidad efectivamente recibida por el comprador. |

## Flujo básico

1. El jefe abre el pedido de venta pendiente.
2. Asigna un camión y un conductor para el despacho.
3. El sistema muestra el stock disponible frente a la cantidad solicitada en el pedido (`RF-051`).
4. El jefe confirma la salida del despacho.
5. El sistema descuenta la cantidad despachada del stock (`RF-052`) y cambia el estado del pedido a *en tránsito*.
6. Al llegar al punto de entrega, el conductor (o el jefe) registra la entrega confirmada indicando la cantidad recibida por el comprador (`RF-053`).
7. El sistema marca el pedido como *entregado* y genera la cuenta por cobrar al comprador (`RF-061`).

## Flujos alternativos

- **A1 — Despacho en múltiples viajes:** Si la capacidad del camión o el stock disponible no cubren el total en un solo envío, el pedido se despacha en varios viajes acumulando las entregas (`RF-054`).
- **A2 — Cobro inmediato en la entrega:** Dado que los compradores pagan al entregar (`PA-05`), el jefe registra el ingreso en efectivo o transferencia inmediatamente después de confirmar la entrega (`RF-062`), junto con el número de factura emitida (`RF-055`).

## Excepciones

- **E1 — Stock insuficiente:** Si la cantidad del pedido supera el stock disponible, el sistema emite una advertencia (`RF-051`) y solicita confirmación explícita del jefe antes de continuar.
- **E2 — Diferencia entre cantidad despachada y recibida:** Si el comprador recibe menos quintales de los despachados, el sistema calcula la cuenta por cobrar sobre la cantidad realmente recibida y registra la diferencia como merma de transporte (`RF-033`).