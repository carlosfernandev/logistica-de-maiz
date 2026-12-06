# Issue UI-04: Banner de "Siguiente Paso" y validación de stock en WF-05 (Pedidos de Venta)

## Metadatos

- **Estado:** Completado
- **Área:** Frontend / Ventas y Componentes Compartidos (`shared/components/`, `features/ventas/`)
- **Depende de:** `UI-02`
- **Fuente:** `01-indicaciones.md` (§4)

## Objetivo

Implementar un banner reutilizable de **Siguiente Paso (Next-Best-Action)** en vistas de detalle y aplicarlo en `WF-05` (`OrderCard.tsx` / `PedidosPage.tsx`) con validación de stock disponible antes de despachar y enlace directo a `Caja y Saldos` tras `Enviado`.

## Tareas técnicas

1. **`frontend/src/shared/components/NextStepBanner.tsx` + `NextStepBanner.module.css` (`< 120` líneas):**
   - Componente reutilizable con variantes (`info` / `warning` / `success`), ícono `lucide-react` (`strokeWidth={1.75}`), texto claro y un único botón primario (`var(--brand-primary)`, `#1D70B8`) o enlace de acción.
2. **`frontend/src/features/ventas/services/ventasApi.ts`, `PedidosPage.tsx` y `OrderCard.tsx`:**
   - Obtener el stock disponible por nodo (`GET /api/inventario`) en `PedidosPage.tsx` y pasarlo a `OrderCard.tsx`.
   - Junto a `StatusStepper`, mostrar `NextStepBanner` con la siguiente acción lógica permitida.
   - Si el pedido está por procesarse (`Pendiente` / `Pagado`) y `cantidad_solicitada` supera el stock disponible en `nodo_origen_id`, **bloquear** el botón de despacho (`Procesando`), mostrar advertencia de faltante en `tabular-nums` y ofrecer enlace directo a **Abastecimiento** (`/acopio`) para crear una orden de recolección.
   - Al quedar en `Enviado`, mostrar de inmediato en el banner el acceso directo para registrar el cobro en **Caja y Saldos** (`/finanzas`).

## Criterios de aceptación

- `OrderCard` muestra `StatusStepper` + `NextStepBanner` con una única acción primaria destacada.
- Un pedido que supera el stock disponible bloquea el paso a `Procesando` y enlaza a `/acopio`.
- Un pedido en `Enviado` ofrece acceso directo a `/finanzas`.
- `cd frontend && npm run format && npm run lint && npm run typecheck && npm run build` pasa sin errores.
