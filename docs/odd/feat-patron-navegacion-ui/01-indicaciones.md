Lee `AGENTS.md`, `docs/03-arquitectura/ui-design.md`, `docs/03-arquitectura/wireframes.md` y `.agents/skills/react-spa-mvp/SKILL.md`.

Actualiza el diseño de la interfaz del Frontend SPA (`frontend/src/`) y documenta estas reglas en `docs/03-arquitectura/ui-design.md` para que el flujo operativo sea evidente tanto para pruebas como para producción, manteniendo una interfaz limpia y sin numeraciones artificiales en los textos.

Aplica los siguientes cambios concretos:

1. **Actualizar `docs/03-arquitectura/ui-design.md`:**
   - Documenta el patrón de **Navegación Orientada al Proceso** con menú lateral ordenado cronológicamente por etapas del negocio y títulos limpios (sin prefijos numéricos ni corchetes):
     - **Panel de Control** (`Hoy` / resumen operativo)
     - **Abastecimiento** (`Órdenes y Recepciones`)
     - **Logística y Acopio** (`Viajes` y `Stock en Bodega`)
     - **Ventas y Entregas** (`Pedidos de Compradores`)
     - **Caja y Saldos** (`Por Pagar / Por Cobrar`)
     - **Configuración** (`Catálogos: Fincas, Clientes, Camiones`)
   - Documenta el patrón de **Bandejas Accionables en el Dashboard** y **Banner de Siguiente Paso (Next-Best-Action)** dentro de las vistas de detalle.

2. **Refactorizar `AppLayout` (`src/shared/components/AppLayout.tsx` y su `.module.css`):**
   - Reorganiza la navegación lateral siguiendo exactamente el orden cronológico anterior con títulos limpios e íconos de `lucide-react` (`strokeWidth={1.75}`), ocultando las secciones restringidas según el rol autenticado (`Jefe` vs `Recolector`/`Conductor`).
   - Si el usuario tiene rol `Jefe` o `Admin`, incluye en la barra superior un **Selector de Vista Previa de Rol** (`Vista Jefe`, `Vista Recolector`, `Vista Conductor`) que permita previsualizar la interfaz filtrada de cada rol sin cerrar sesión (útil para pruebas y soporte).

3. **Convertir el Dashboard (`WF-02` / `DashboardPage.tsx`) en un Centro de Comando Accionable:**
   - Además de los KPIs (`Stock Disponible`, `Por Pagar`, `Por Cobrar` en `tabular-nums`), agrega bloques de **Tareas Pendientes Hoy** con enlaces directos a la acción correspondiente:
     - Recepciones pendientes de confirmación de precio final -> botón directo a aprobar precio.
     - Resumen de stock disponible vs. stock comprometido en pedidos.
     - Pedidos pendientes con stock suficiente -> botón directo para despachar.
     - Entregas confirmadas pendientes de cobro -> botón directo a registrar cobro.

4. **Agregar Banner de "Siguiente Paso" en las vistas de detalle (especialmente en `WF-05` Pedidos de Venta):**
   - Muestra el stepper de estados (`Pendiente` -> `Pagado` -> `Procesando` -> `Enviado`) y resalta un único botón primario (`#1D70B8`) con la siguiente acción lógica permitida.
   - Si el pedido supera el stock disponible, bloquea el despacho, muestra la advertencia de faltante y ofrece un enlace directo para crear una orden de recolección.
   - Al marcar el pedido como `Enviado`/Entregado, muestra de inmediato el acceso directo para registrar el cobro en finanzas.

Respeta estrictamente `.agents/skills/css-architecture/SKILL.md` (cero CSS monolítico, solo `tokens.css` + `*.module.css` < 120 líneas), ejecuta `npm run format && npm run lint` al finalizar y actualiza `.agents/STATE.md`.
