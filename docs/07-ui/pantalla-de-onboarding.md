# TAREA: Implementar la pantalla "Primeros pasos" (onboarding por rol) en el frontend React

## Contexto del repositorio
Repo: sistema SaaS de acopio y logística de maíz. Stack real del frontend: React 19 + Vite 6 + TypeScript, sin react-router, sin Tailwind, sin librerías de UI. Backend Laravel solo como API REST (no se toca en esta tarea).

Archivos que definen la arquitectura actual (leelos antes de escribir código):
- `frontend/src/app/App.tsx` — switch de páginas por `activePage`; usa `allowedPath` y redirige a `/dashboard` si el rol no tiene acceso.
- `frontend/src/app/router.tsx` — router propio con History API (`useRouter().navigate`). NO instalar react-router.
- `frontend/src/shared/constants/navigation.ts` — `NAVIGATION: NavigationItem[]` con `{ label, key, path, icon, roles }`; de acá salen sidebar y whitelist de rutas.
- `frontend/src/shared/types/api.types.ts` — `UserRole = 'Jefe' | 'Admin' | 'Recolector' | 'Conductor'`; `User` incluye `tenant_id`, `rol`, `tenant`.
- `frontend/src/shared/components/AppLayout.tsx`, `SidebarNav.tsx`, `TopBar.tsx` — layout y navegación.
- `frontend/src/features/dashboard/pages/DashboardPage.tsx` — centro de comando donde debe aparecer el acceso al tutorial.
- `frontend/src/shared/styles/tokens.css` — tokens de color; `docs/07-ui/ui-design.md` — lenguaje visual.
- `.agents/skills/react-spa-mvp/SKILL.md` y `.agents/skills/css-architecture/SKILL.md` — reglas obligatorias.
- `docs/02-modelos/modelo-de-dominio.md` y `docs/01-requerimientos/glosario.md` — fuente de verdad del negocio y del vocabulario.

## Objetivo
Crear una pantalla exclusiva y permanente llamada "Primeros pasos", accesible desde la navegación para los cuatro roles, que funcione como tutorial del NEGOCIO (no del software) para personas que entienden de software pero no de acopio de maíz. El contenido debe adaptarse al rol autenticado: cada usuario ve solo el recorrido de su rol.

Prohibido implementarlo en `frontend/index.html`, `public/` o como HTML estático fuera de React. Debe ser un feature React dentro de `frontend/src/features/onboarding/`.

## Reglas no negociables
1. TypeScript estricto, componentes funcionales, sin `any`, sin `dangerouslySetInnerHTML`.
2. No agregar dependencias nuevas. Iconos solo de `lucide-react` con `strokeWidth={1.75}`.
3. No modificar backend, no crear endpoints, no inventar campos de API. Todo el contenido del tutorial es local y tipado.
4. Feature-Based: crear `frontend/src/features/onboarding/` con `pages/`, `components/`, `data/`, `services/`, `types/`. Las features no se importan entre sí; solo pueden importar de `shared/`.
5. Todo componente visual lleva su `*.module.css` co-ubicado. Ningún CSS supera 120 líneas; ningún `.tsx` supera 200 líneas. Si crece, dividir.
6. CSS: consumir únicamente variables de `tokens.css` (`var(--brand-primary)`, `var(--bg-canvas)`, etc.). Prohibido hex sueltos, degradados complejos, sombras pesadas o glassmorphism.
7. Mobile-first real desde 360px, sin scroll horizontal; áreas táctiles mínimas de 44px; cifras con `tabular-nums`.
8. Mantener el idioma español del proyecto y el vocabulario del dominio sin traducir: finquero, nodo, recepción, viaje, merma, quintal (qq), cuenta por pagar/cobrar.
9. No crear IDs de requerimientos nuevos ni reutilizar IDs. Si documentás, usá la sección de UI y `UI-05` solo si el equipo mantiene esa secuencia.

## Implementación funcional

### Ruta y navegación
- Crear la ruta `/primeros-pasos` con `key: 'primeros-pasos'`.
- Agregar el ítem a `NAVIGATION` para `['Jefe', 'Admin', 'Recolector', 'Conductor']`, con icono `Compass` o `BookOpen`.
- Renderizar `<PrimerosPasosPage user={user} />` en `App.tsx` cuando `activePage === 'primeros-pasos'`.
- `allowedPath` ya funciona leyendo `NAVIGATION`; no dupliques lógica de permisos.
- Ubicación sugerida en el menú: debajo de "Panel de Control" o al final como sección de ayuda, sin romper el orden de flujo de negocio existente. No cambiar el orden de los ítems operativos.

### Entrada para usuarios nuevos
- En `DashboardPage`, mostrar una tarjeta/banner descartable "¿Primera vez con el acopio de maíz? Empezá por Primeros pasos" con enlace a la ruta. No bloquear la operación ni redirigir por la fuerza.
- Persistencia en `localStorage` (no en el backend) con clave versionada por tenant y usuario, por ejemplo `maiz:onboarding:v1:<tenant_id>:<user_id>`. Guardar paso completado, recorrido cerrado y fecha de última visita.
- La pantalla debe ofrecer "Reiniciar recorrido" que limpie solo esa clave. Nunca borrar la sesión ni el token.
- Si el usuario cambia de rol o de tenant, el estado no debe mezclarse.

### Estructura de la pantalla
1. Encabezado: título "Primeros pasos", subtítulo con el rol y el nombre del tenant, y una frase que explique el flujo del grano en una línea.
2. Bloque "El negocio en 60 segundos": 4 conceptos con definición breve — acopio (recepción y pesaje en finca), quintal (qq, unidad de peso del maíz), merma (diferencia entre carga y peso entregado), cuenta por pagar/cobrar (deuda con finquero o del comprador).
3. Recorrido por rol: lista numerada de pasos con título, qué hace el rol, qué NO puede hacer, y enlace al módulo real (`/acopio`, `/viajes`, `/pedidos`, `/finanzas`, `/catalogos`, `/administracion`).
4. Checklist de progreso con checks persistidos y contador "2 de 5 pasos".
5. Cierre: "Ya podés operar" con botón al Panel de Control y opción de repetir el recorrido.

### Contenido por rol (fuente de verdad: RF y rutas reales)
Filtrar estrictamente por `user.rol`; nunca renderizar contenido de otro rol.

- **Jefe** (gobierna precios y dinero): configura precios base/piso/techo; crea la orden de recolección; revisa la recepción física; confirma el precio final y genera la cuenta por pagar; arma el viaje y lo cierra con merma; despacha pedidos y registra cobros. Aclarar: es el único que confirma precios y mueve dinero; los movimientos financieros no se borran, se reversan con motivo.
- **Admin** (habilita la operación): crea usuarios operativos (solo Recolector y Conductor; no puede crear Jefe ni Admin); mantiene catálogos de nodos/fincas, finqueros, compradores y camiones; gestiona conductores. Aclarar: no confirma precios ni registra pagos.
- **Recolector** (captura física en campo): abre la orden asignada; registra qq reales, humedad, impurezas, fecha/hora real y observaciones; guarda la recepción. Aclarar: no ve precios ni dinero y debe completar la captura en menos de 60 segundos desde un móvil de 360px.
- **Conductor** (traslado y entrega): consulta el viaje asignado; verifica carga acumulada contra capacidad del camión; cierra el viaje con el peso entregado y el sistema calcula la merma. Aclarar: no gestiona finanzas ni catálogos.

### Miniaturas de pantalla embebidas (permitido)
- Representá cada paso con una miniatura minimalista construida con HTML semántico + CSS Module (por ejemplo `div`, `header`, `dl`, `table`, badges y barras), como si fuera una pantalla embebida.
- Prohibido usar imágenes nuevas, capturas, iframes o HTML inyectado. Las miniaturas son decorativas: `aria-hidden="true"` y sin texto esencial únicamente dentro de ellas.
- Reutilizá el lenguaje visual real: fondo `--bg-canvas`, superficie blanca, borde `--border-subtle`, badge de acento `--brand-accent`, alerta `--status-danger`.

## Accesibilidad y UX
- Jerarquía correcta de encabezados (`h1` → `h2` → `h3`), navegación por teclado y foco visible.
- Botones con texto claro; no usar solo color para indicar progreso.
- Estado vacío si no hay guía para un rol: mensaje neutro, nunca contenido de otro rol.
- Respetar `prefers-reduced-motion` si agregás animaciones.

## Criterios de aceptación
1. `/primeros-pasos` es accesible desde el menú para Jefe, Admin, Recolector y Conductor, y solo muestra la guía del rol autenticado.
2. El tutorial explica el negocio (acopio, qq, merma, cuentas) y no solo la mecánica de la interfaz.
3. El progreso sobrevive a recargas y a un nuevo inicio de sesión del mismo usuario/tenant; "Reiniciar recorrido" lo limpia.
4. La tarjeta de entrada aparece en el dashboard, es descartable y no bloquea la operación.
5. Funciona a 360px sin scroll horizontal, con controles de 44px.
6. No hay llamadas HTTP nuevas ni cambios en backend; el contenido es local y tipado.
7. `npm run format && npm run lint && npm run typecheck && npm run build` pasan desde `frontend/`.
8. Ningún `.css` supera 120 líneas ni ningún componente 200 líneas.
9. No se modificó `index.html` para esta funcionalidad.

## Documentación y cierre
- Documentar la pantalla en `docs/07-ui/ui-design.md` (nueva subsección de onboarding por rol) sin reescribir secciones existentes.
- Actualizar `.agents/STATE.md` con lo implementado y las notas de continuidad.
- Si el cambio se considera material, registrarlo en `docs/05-gestion/control-de-cambios.md`.
- Entregar un resumen con archivos creados/modificados, decisión de persistencia y resultado de los cuatro comandos de verificación.

## Orden de trabajo sugerido
1. Leer los archivos de contexto y las skills.
2. Crear tipos y datos de contenido por rol en `features/onboarding/data/roleGuides.ts`.
3. Crear el servicio de persistencia y sus pruebas manuales de recarga.
4. Construir componentes pequeños con sus CSS Modules.
5. Integrar ruta, navegación, `App.tsx` y tarjeta del dashboard.
6. Ejecutar `format`, `lint`, `typecheck`, `build`.
7. Actualizar documentación y `STATE.md`.
