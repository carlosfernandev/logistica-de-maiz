---
name: react-spa-mvp
description: Convenciones de arquitectura, consumo de API y sistema de diseño UI para el frontend React SPA.
---

# Skill: Desarrollo Frontend React SPA

1. **Sistema de Diseño (`docs/03-arquitectura/ui-design.md`):**
   - **Estética obligatoria:** Flat Vector & Infográfica limpia. Prohibido usar degradados complejos, sombras difusas pesadas o estilos genéricos de plantillas oscuras.
   - **Paleta de colores:** Fondo base `#F8F4EC`, tarjetas `#FFFFFF` con borde `#E2DACB`, texto principal `#23272D`, primario `#1D70B8`, acento grano/carga `#F2B705`, kraft `#B68B5E`, éxito `#5CB85C` y alerta/merma `#D9534F`.
   - **Iconos:** Usar exclusivamente `lucide-react` con trazos limpios (`strokeWidth={1.75}`).
   - **Cifras:** Aplicar `tabular-nums` en todos los valores de quintales (`qq`), porcentajes y montos financieros (`$`).
2. **Estructura y Wireframes (`docs/03-arquitectura/wireframes.md`):**
   - Implementar las vistas siguiendo fielmente `WF-01` a `WF-06`.
   - En `WF-03` (Registro de recepción en finca), garantizar diseño *mobile-first* funcional desde `360px` de ancho con inputs táctiles de al menos `44px` de alto para captura en menos de 60 segundos (`RNF-004`, `RNF-005`).
   - En `WF-05` (Pedidos de venta), renderizar la máquina de estados como un stepper horizontal con nodos numerados (`01` a `04`) y transiciones explícitas hacia `PUT /api/pedidos/{id}/estado`.
3. **Comunicación con API y Roles (`RF-003`):**
   - Centralizar las peticiones HTTP (Axios o Fetch wrapper) inyectando `Authorization: Bearer <token>` y `Accept: application/json`.
   - Interceptar errores `401` (redirigir a Login) y `403` (mostrar alerta de permiso denegado).
   - Ocultar acciones de aprobación de precio final y movimientos financieros cuando el usuario autenticado tenga rol `Recolector` o `Conductor`.
