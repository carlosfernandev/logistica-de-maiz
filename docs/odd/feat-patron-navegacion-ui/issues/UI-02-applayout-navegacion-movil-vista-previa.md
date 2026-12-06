# Issue UI-02: Refactorizar AppLayout, navegación por proceso, drawer móvil y vista previa de rol

## Metadatos

- **Estado:** Completado
- **Área:** Frontend / Navegación y Layout (`shared/`)
- **Depende de:** `UI-01`
- **Fuentes:** `01-indicaciones.md` (§2), `02-comportamiento-visual-movil.md` (§1–§3)

## Objetivo

Reorganizar el menú lateral en orden cronológico de negocio, modularizar `AppLayout` (`< 120` líneas por `.module.css`), implementar el comportamiento móvil `mobile-first` (`360px`) y agregar el Selector de Vista Previa de Rol para `Jefe` y `Admin`.

## Tareas técnicas

1. **`frontend/src/shared/constants/navigation.ts`:**
   - Actualizar etiquetas y orden cronológico: `Panel de Control` (`/dashboard`), `Abastecimiento` (`/acopio`), `Logística y Acopio` (`/viajes`), `Ventas y Entregas` (`/pedidos`), `Caja y Saldos` (`/finanzas`), `Configuración` (`/catalogos`), `Administración` (`/administracion`, solo `Admin`).
   - Ocultar secciones restringidas según el rol efectivo.
2. **`RolePreviewSwitch.tsx` + `RolePreviewSwitch.module.css` (`< 120` líneas):**
   - Visible solo cuando `user.rol` real es `Jefe` o `Admin`.
   - Permite alternar entre `Vista Jefe`, `Vista Recolector` y `Vista Conductor` sin cerrar sesión ni alterar el token.
   - En escritorio (`>= 768px`) se muestra en la barra superior; en móvil (`< 768px`) dentro del cajón lateral.
3. **`TopBar.tsx` + `TopBar.module.css` (`< 120` líneas):**
   - Barra superior compacta de `56px` en móvil (`< 768px`) con botón hamburguesa (`Menu`, `>= 44×44px`), título corto / tenant truncado (`text-overflow: ellipsis`), insignia de rol activo, cierre de sesión y atajo rápido en campo para `Recolector` (`+ Recepción` -> `/acopio`) y `Conductor` (`Mi Viaje` -> `/viajes`).
4. **`AppLayout.tsx` + `AppLayout.module.css` (`< 120` líneas, `mobile-first`):**
   - Cajón deslizable de `268px` (`translateX(-100%)` -> `.sidebarOpen`), `backdrop` oscuro, cierre automático al elegir ruta, tocar `backdrop` o presionar `Escape`, y `overflow-x: hidden` en `.main`.
5. **`frontend/src/app/App.tsx`:**
   - Propagar `effectiveRole` al layout y a las páginas para que al previsualizar `Conductor` o `Recolector` no se disparen peticiones fuera de su rol.

## Criterios de aceptación

- Ningún archivo `.module.css` creado o modificado supera las 120 líneas.
- En viewport `360 × 800 px` no existe scroll horizontal, el botón hamburguesa mide `>= 44×44px` y el cajón se cierra automáticamente por clic en ruta, `backdrop` o `Escape`.
- `Jefe` y `Admin` pueden previsualizar `Vista Recolector` y `Vista Conductor` sin cerrar sesión y sin errores `403`.
- `cd frontend && npm run format && npm run lint && npm run typecheck && npm run build` pasa sin errores.
