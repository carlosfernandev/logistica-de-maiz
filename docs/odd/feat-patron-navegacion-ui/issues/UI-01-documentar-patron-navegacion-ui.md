# Issue UI-01: Documentar patrón de navegación orientada al proceso y UI móvil

## Metadatos

- **Estado:** Completado
- **Área:** Documentación UI (`docs/07-ui/ui-design.md`)
- **Fuentes:** `docs/odd/feat-patron-navegacion-ui/01-indicaciones.md`, `02-comportamiento-visual-movil.md`

## Objetivo

Actualizar `docs/07-ui/ui-design.md` para establecer las reglas oficiales de navegación orientada al proceso, bandejas accionables, banner de siguiente paso, vista previa de rol y comportamiento visual móvil (`< 768px` / `360px`).

## Alcance

1. **Navegación Orientada al Proceso (títulos limpios, sin prefijos numéricos ni corchetes):**
   - `Panel de Control` (`Hoy` / resumen operativo)
   - `Abastecimiento` (`Órdenes y Recepciones`)
   - `Logística y Acopio` (`Viajes` y seguimiento de carga)
   - `Ventas y Entregas` (`Pedidos de Compradores`)
   - `Caja y Saldos` (`Por Pagar / Por Cobrar`)
   - `Configuración` (`Catálogos: Fincas, Clientes, Camiones`)
   - `Administración` (`Usuarios operativos`, exclusivo `Admin`)
2. **Bandejas Accionables en el Dashboard (`WF-02`):** reglas de tarjetas de tareas pendientes con acción directa.
3. **Banner de Siguiente Paso (Next-Best-Action):** regla de un único botón primario `#1D70B8` en vistas de detalle (`WF-05`).
4. **Selector de Vista Previa de Rol (`Jefe`/`Admin`):** previsualización sin cerrar sesión.
5. **Comportamiento Móvil (`< 768px` / `360px`):** barra superior `56px`, botón hamburguesa `>= 44×44px`, cajón `268px` con cierre por ruta/`backdrop`/`Escape`, vista previa de rol dentro del drawer en móvil y atajo rápido para `Recolector`/`Conductor`.

## Criterios de aceptación

- `docs/07-ui/ui-design.md` documenta los 5 puntos anteriores con terminología consistente y sin numeraciones artificiales en textos de interfaz.
- Mantiene la estructura y encabezados del documento existente.
