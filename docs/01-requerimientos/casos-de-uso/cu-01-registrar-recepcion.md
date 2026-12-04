# CU-01: Registrar recepción de maíz en finca

> Versión 0.1 (borrador) · 03/12/2026 · Parte del [SRS](../srs.md), sección 6

## Especificación

| Campo | Contenido |
|---|---|
| **ID** | CU-01 |
| **Actor primario** | Recolector (ver nota de consistencia sobre el rol *Jefe*) |
| **Actor secundario** | Finquero |
| **RF relacionados** | `RF-020`, `RF-021`, `RF-022`, `RF-025`, `RF-026`, `RF-040`, `RF-060`, `RF-062` |
| **RNF relacionados** | `RNF-001`, `RNF-003`, `RNF-004`, `RNF-007` |
| **Precondición** | Existe una orden de recolección en estado *pendiente* para la finca y el usuario tiene sesión iniciada en su tenant. |
| **Postcondición** | Recepción registrada con peso, humedad e impurezas reales; stock incrementado en el nodo/viaje correspondiente; cuenta por pagar generada (pendiente de confirmación de precio final por el Jefe si aplica). |

## Flujo básico (texto vigente del SRS original)

1. El recolector abre la orden de recolección pendiente.
2. Pesa el maíz en la finca y mide los porcentajes de humedad e impurezas.
3. Ingresa la cantidad real en quintales (qq), la humedad (%) y las impurezas (%).
4. Confirma el precio por qq (por defecto toma el precio pactado en la orden, si existe).
5. El sistema calcula el total a pagar (`cantidad × precio`).
6. El recolector confirma el registro de la recepción.
7. El sistema guarda la recepción, crea la cuenta por pagar al finquero y suma la cantidad al stock.

## Flujos alternativos

- **A1 — El precio difiere del pactado:** Se ingresa el nuevo precio junto con un motivo justificativo. Si queda fuera del rango piso/techo (`RF-025`), el sistema muestra una advertencia (`RF-026`).
- **A2 — El finquero cobra en el acto:** Si el pago se realiza en efectivo o transferencia en ese momento, se registra el movimiento financiero asociado (`RF-062`).
- **A3 — Sin conexión a internet en la finca:** El recolector registra la recepción con la fecha y hora reales de captura (`RF-021`) una vez que recupere conectividad (o mediante almacenamiento local cuando se implemente `RNF-003`).

## Excepciones

- **E1 — Cantidad inválida:** Si la cantidad en qq es menor o igual a cero, el sistema rechaza el registro y muestra un mensaje de validación.
- **E2 — Orden cancelada:** Si la orden de recolección fue cancelada previamente (`RF-023`), el sistema impide registrar la recepción.
- **E3 — Falla de sincronización (futuro `RNF-003`):** Si falla el envío al recuperar señal, los datos se conservan localmente sin pérdida y se reintenta la sincronización.

## Nota de consistencia detectada

> **Inconsistencia entre `CU-01` (paso 4) y `RF-022` / `PA-08`:**
> - En el flujo básico original de `CU-01` (pasos 4 y 5), el **Recolector** confirma el precio por qq y dispara el cálculo del total a pagar en finca.
> - Sin embargo, `RF-022` establece que es el **Jefe** quien confirma el precio final por qq de una recepción, y en la validación (`PA-08`) el cliente confirmó que *«el jefe es el único que debe negociar la toma de decisiones, no puede haber un reemplazo»*.
> - **Propuesta de ajuste para v0.2:** Dividir el cierre económico en dos pasos o restringir los pasos 4–5 y el flujo alternativo A2 exclusivamente al rol **Jefe**. De este modo, el Recolector registra únicamente las variables físicas (`RF-021`: cantidad en qq, humedad, impurezas y fecha/hora real), dejando la recepción en estado *pendiente de valoración* hasta que el Jefe confirme el precio final (`RF-022`) y genere la cuenta por pagar definitiva (`RF-060`).