---
name: react-spa-mvp
description: Convenciones de arquitectura, consumo de API y sistema de diseño UI para el frontend React SPA.
---

# Skill: Desarrollo Frontend React SPA

1. **Sistema de Diseño (`docs/07-ui/ui-design.md`):**
   - **Estética obligatoria:** Flat Vector & Infográfica limpia. Prohibido usar degradados complejos, sombras difusas pesadas o estilos genéricos de plantillas oscuras.
   - **Paleta de colores:** Fondo base `#F8F4EC`, tarjetas `#FFFFFF` con borde `#E2DACB`, texto principal `#23272D`, primario `#1D70B8`, acento grano/carga `#F2B705`, kraft `#B68B5E`, éxito `#5CB85C` y alerta/merma `#D9534F`.
   - **Iconos:** Usar exclusivamente `lucide-react` con trazos limpios (`strokeWidth={1.75}`).
   - **Cifras:** Aplicar `tabular-nums` en todos los valores de quintales (`qq`), porcentajes y montos financieros (`$`).
2. **Estructura y Wireframes (`docs/06-wireframes/WIREFRAMES.md`):**
   - Implementar las vistas siguiendo fielmente `WF-01` a `WF-06`.
   - En `WF-03` (Registro de recepción en finca), garantizar diseño *mobile-first* funcional desde `360px` de ancho con inputs táctiles de al menos `44px` de alto para captura en menos de 60 segundos (`RNF-004`, `RNF-005`).
   - En `WF-05` (Pedidos de venta), renderizar la máquina de estados como un stepper horizontal con nodos numerados (`01` a `04`) y transiciones explícitas hacia `PUT /api/pedidos/{id}/estado`.
3. **Comunicación con API y Roles (`RF-003`):**
   - Centralizar las peticiones HTTP (Axios o Fetch wrapper) inyectando `Authorization: Bearer <token>` y `Accept: application/json`.
   - Interceptar errores `401` (redirigir a Login) y `403` (mostrar alerta de permiso denegado).
   - Ocultar acciones de aprobación de precio final y movimientos financieros cuando el usuario autenticado tenga rol `Recolector` o `Conductor`.

## Arquitectura de Carpetas (Feature-Based · Obligatorio)
- **Prohibido** crear componentes gigantes (> 200 líneas) o meter lógica HTTP dentro de archivos `.tsx`.
- Respetar estrictamente la estructura en `frontend/src/`:
  - `app/`: `router.tsx`, `AuthProvider.tsx` (manejo de token Bearer, `tenant_id` y `rol`).
  - `shared/api/httpClient.ts`: Única instancia de cliente HTTP con interceptores `401` y `403`.
  - `shared/components/`: Componentes transversales del sistema de diseño (`AppLayout`, `KpiCard`, `StatusStepper`, `CapacityBar`).
  - `shared/utils/formatters.ts`: Funciones puras para formatear moneda (`$`), peso (`qq`) y fechas.
  - `features/<modulo>/`: Organizar cada dominio (`auth`, `dashboard`, `catalogos`, `recoleccion`, `viajes`, `ventas`, `finanzas`) con sus subcarpetas `pages/`, `components/`, `services/` y `types/`.
- **Regla de importación:** Las features pueden importar desde `shared/`, pero **nunca** entre sí.
