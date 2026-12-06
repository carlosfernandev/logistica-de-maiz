# Issue UI-03: Convertir DashboardPage (WF-02) en Centro de Comando Accionable

## Metadatos

- **Estado:** Completado
- **Área:** Frontend / Dashboard (`features/dashboard/`)
- **Depende de:** `UI-02`
- **Fuente:** `01-indicaciones.md` (§3)

## Objetivo

Incorporar bloques de **Tareas Pendientes Hoy** en `DashboardPage.tsx` con enlaces directos a la acción correspondiente, consumiendo exclusivamente los endpoints existentes en el backend según el rol efectivo.

## Tareas técnicas

1. **`frontend/src/features/dashboard/services/dashboardApi.ts` y `types/dashboard.types.ts`:**
   - Consultar `GET /api/ordenes` (`Jefe`, `Recolector`), `GET /api/inventario` (`Jefe`, `Admin`, `Recolector`), `GET /api/pedidos` (`Jefe`, `Admin`) y `GET /api/finanzas/saldos` (`Jefe`) únicamente cuando el rol efectivo tiene permiso.
   - Calcular métricas accionables:
     - Recepciones pendientes de confirmación de precio final (`precio_final == null`).
     - Stock disponible (`stock_total`) vs. stock comprometido en pedidos (`Pendiente` / `Pagado`).
     - Pedidos pendientes/pagados cuya `cantidad_solicitada` cabe en el stock disponible.
     - Cuentas por cobrar pendientes (`por_cobrar.compradores` con saldo > 0).
2. **`ActionableInbox.tsx` + `ActionableInbox.module.css` (`< 120` líneas):**
   - Renderizar tarjetas accionables con cifras en `tabular-nums`, íconos `lucide-react` (`strokeWidth={1.75}`) y botón/enlace directo a `Abastecimiento` (`/acopio`), `Ventas y Entregas` (`/pedidos`) o `Caja y Saldos` (`/finanzas`).
3. **`DashboardPage.tsx`:**
   - Integrar `ActionableInbox` junto a los KPIs principales sin romper la vista simplificada de `Conductor`.

## Criterios de aceptación

- El `Jefe` ve las 4 bandejas de tareas pendientes hoy (precios por confirmar, stock disponible vs. comprometido, pedidos listos para despachar y cobros pendientes) con navegación directa.
- No se disparan peticiones `403` para `Recolector`, `Conductor` ni `Admin`.
- Todos los archivos `*.module.css` nuevos/tocados tienen `< 120` líneas.
- `cd frontend && npm run format && npm run lint && npm run typecheck && npm run build` pasa sin errores.
