# Modelo de dominio

> Versión 0.2 · 04/12/2026 · Parte del [SRS](../01-requerimientos/srs.md), sección 7

Representación normalizada de las entidades del negocio para **PostgreSQL** mapeadas mediante **Laravel Eloquent ORM**, incorporando cabecera-detalle en pedidos (`PedidoVenta` / `ItemPedido`), el atributo `impurezas` en `Recepcion` y estados controlados.

## Catálogo de entidades

| Entidad | Atributos clave | Relación principal | Cardinalidad |
|---|---|---|---|
| **Tenant (Asociación)** | `nombre`, `ruc`, `contacto`, `precio_base`, `precio_piso`, `precio_techo` | Agrupa Usuarios, Nodos, Camiones y operaciones | `1:N` |
| **Usuario** | `nombre`, `email`, `password`, `rol` (`Jefe`, `Recolector`, `Conductor`, `Admin`) | Pertenece a un Tenant | `N:1` |
| **Territorio** | `provincia`, `canton`, `parroquia` | Catálogo compartido que clasifica Nodos | `1:N` |
| **Nodo** | `nombre`, `tipo` (`finca`, `acopio`, `bodega`, `punto_venta`), `coordenadas` | Pertenece a un Tenant y a un Territorio | `N:1` |
| **Finquero** | `nombre`, `telefono` | Posee Fincas (Nodos de tipo `finca`) | `1:N` |
| **Comprador** | `nombre`, `telefono`, `punto_entrega` | Solicita Pedidos de venta | `1:N` |
| **OrdenRecoleccion** | `qq_estimados`, `fecha_prevista`, `precio_pactado`, `estado` | Se concreta mediante una Recepción | `1:0..1` |
| **Recepcion** | `qq_reales`, `humedad`, `impurezas`, `precio_final`, `fecha_hora_real` | Se consolida y transporta en un Viaje | `N:1` |
| **Camion** | `placa`, `capacidad_qq` | Realiza Viajes de recolección o despacho | `1:N` |
| **Viaje** | `fecha`, `estado`, `peso_entregado`, `merma`, `gastos` | Transporta Recepciones y despacha Pedidos | `1:N` / `N:M` |
| **PedidoVenta** | `fecha_entrega`, `numero_factura`, `estado` (`Pendiente`, `Pagado`, `Procesando`, `Enviado`, `Cancelado`) | Cabecera transaccional del Comprador; contiene ítems | `N:1` / `1:N` |
| **ItemPedido** | `qq_solicitados`, `precio_qq`, `subtotal` | Detalle atómico asociado a un PedidoVenta | `N:1` |
| **MovimientoInventario** | `qq`, `tipo` (`entrada`, `salida`, `ajuste`, `reversa`), `motivo`, `fecha` | Modifica el stock de un Nodo o Viaje en tránsito | `N:1` |
| **MovimientoFinanciero** | `tipo` (`pago`, `cobro`, `reversa`), `monto`, `metodo`, `fecha`, `motivo` | Afecta la cuenta por pagar/cobrar de Finquero o Comprador | `N:1` |

## Máquina de estados de `PedidoVenta`

```mermaid
stateDiagram-v2
    [*] --> Pendiente : POST /api/pedidos
    Pendiente --> Pagado : Pago validado
    Pendiente --> Procesando : Preparación de stock
    Pendiente --> Cancelado : Anulación
    Pagado --> Procesando : Preparación de stock
    Pagado --> Cancelado : Anulación (Rollback)
    Procesando --> Enviado : Despacho / Entrega confirmada
    Procesando --> Cancelado : Anulación (Rollback stock)
    Enviado --> [*]
    Cancelado --> [*]
