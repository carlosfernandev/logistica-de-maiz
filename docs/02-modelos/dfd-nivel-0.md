# Diagrama de flujo de datos (DFD) — Nivel 0

> Versión 0.1 (borrador) · 03/12/2026 · Parte del [SRS](../01-requerimientos/srs.md), sección 7

El DFD de nivel 0 (diagrama de contexto) representa al **Sistema de Gestión de Acopio y Logística de Maíz** como un único proceso central («caja negra») e identifica las entidades externas que interactúan con él y los flujos de información que entran y salen.

Los procesos internos (recolección, consolidación en viajes, control de inventario, ventas y liquidación financiera) y los almacenes de datos se detallarán en el DFD de nivel 1 durante la fase de diseño.

## Diagrama DFD Nivel 0

Ver código fuente en [`diagramas/dfd-nivel-0.mmd`](diagramas/dfd-nivel-0.mmd).

```mermaid
flowchart LR
    subgraph Operacion["Personal de la Asociación (Usuarios del sistema)"]
        Jefe["Jefe / Administrador"]
        Campo["Recolector / Conductor"]
    end

    Sistema(("0.0\nSistema de Acopio\ny Logística de Maíz"))

    subgraph Externos["Actores externos (Sin acceso en v1)"]
        Finquero["Finquero\n(Productor)"]
        Comprador["Comprador\n(Cliente)"]
    end

    %% Flujos Jefe / Admin
    Jefe -- "Configuración (tenant, precios piso/techo),\nórdenes de recolección, pedidos de venta,\nconfirmación de precios, pagos/cobros y facturas" --> Sistema
    Sistema -- "Stock disponible, alertas de capacidad/precio,\nsaldos por pagar/cobrar y reportes" --> Jefe

    %% Flujos Campo
    Campo -- "Recepciones (qq, humedad, impurezas),\nconfirmación de carga y entrega, gastos de viaje" --> Sistema
    Sistema -- "Órdenes pendientes por cantón,\nhoja de viaje asignada" --> Campo

    %% Relación indirecta con externos (a través del personal)
    Finquero -. "Entrega maíz y recibe pago\n(vía Recolector / Jefe)" .-> Campo
    Comprador -. "Recibe maíz, entrega factura\ny realiza pago (vía Conductor / Jefe)" .-> Jefe
