# AGENTS.md — Sistema de Gestión de Acopio y Logística de Maíz

## Qué es este repositorio

Repositorio **solo de documentación** para un SaaS multitenant de acopio y
logística de maíz. No hay código de aplicación, manifiestos de paquetes, build,
tests, lint ni CI: **no inventes ni ejecutes comandos de ese tipo**.

El árbol `docs/` está pensado para colocarse en la raíz de un futuro proyecto
Laravel, junto a `app/` y `tests/` (ver `docs/index.md`). El producto objetivo se
describe en `docs/03-arquitectura/`; aquí no se implementa.

## Fuente de verdad y orden de lectura

- La especificación completa vive en `docs/` (SRS v0.2). Antes de implementar un
  módulo, lee `docs/01-requerimientos/requerimientos-funcionales.md`,
  `docs/02-modelos/modelo-de-dominio.md` y `docs/03-arquitectura/multitenancy.md`.
- Los ADR son la fuente de verdad para la arquitectura. `README.md` y
  `docs/index.md` contienen contenido desactualizado; no los sigas a ciegas:
  - `README.md` es el mejor índice, pero su línea de "Stack" todavía dice
    **Laravel MVC + Eloquent**, superado por `ADR-0001` (API + SPA + PostgreSQL).
    Su tabla de estado de entrega omite `docs/06-wireframes/`.
  - `docs/index.md` es un andamio anterior: apunta a `docs/README.md` (el índice
    real es el `README.md` de la raíz), lista nombres/rutas de ADR antiguos
    (p. ej. `0001-laravel-mvc-con-eloquent.md`), describe el diseño MVC +
    Eloquent superado, dice que `casos-de-prueba/` es una carpeta aunque
    `docs/04-pruebas/casos-de-prueba.md` es un archivo, y omite
    `docs/06-wireframes/`.
  - `ADR-0001` dice que reemplaza a `adr-0001-laravel-mvc-eloquent.md`, que no
    está en el repositorio.

## Idioma y convenciones documentales

- Escribe la documentación del repositorio en **español**, con el tono formal
  existente. No traduzcas términos como *finquero*, *nodo*, *recepción*,
  *viaje*, *merma*, *cuenta por pagar/cobrar* ni *quintal (qq)*.
- IDs estables: `N-xx`, `RF-xxx`, `RNF-xxx`, `CU-xx`, `CP-xxx`, `ADR-xxxx`,
  `PA-xx`, `HU-xx`, `WF-xx`. **Nunca reutilices un ID**; lo retirado se marca
  como "retirado".
- Los requerimientos describen el *qué*, con la forma "El sistema deberá…". El
  *cómo* técnico vive solo en `docs/03-arquitectura/`.
- Prioridades MoSCoW (`MUST` / `SHOULD` / `COULD` / `WON'T`).
- Archivos en minúsculas con guiones; un caso de uso por archivo.
- Los diagramas se versionan como código (Mermaid `.mmd` en `diagramas/`);
  mantén sincronizado el `.mmd` con el bloque Mermaid incrustado en el Markdown.
- "a validar" marca datos del cliente sin confirmar; no los presentes como
  hechos.
- Los ADR son inmutables: no reescribas uno aceptado; crea otro que lo reemplace.
- Los documentos que ya llevan encabezado de versión/fecha deben mantenerlo.
  Ante un cambio material, actualiza ese encabezado, registra el cambio en
  `docs/05-gestion/control-de-cambios.md` y refresca la tabla de estado de
  `README.md` si cambia el estado de una parte.

## Stack y convenciones técnicas objetivo

- **Backend:** Laravel como **API RESTful stateless** con respuestas
  exclusivamente JSON, códigos HTTP estándar, Resource Controllers y lógica
  transaccional en servicios inyectados (Service Container).
- **Base de datos:** PostgreSQL con migraciones versionadas deterministas e
  integridad referencial nativa.
- **Autenticación:** tokens **JWT / Sanctum** en la cabecera
  `Authorization: Bearer`.
- **Multitenancy:** aislamiento estricto por `tenant_id` a nivel de fila mediante
  middleware de contexto y el trait `BelongsToTenant` (Global Scope de Eloquent).
- **Concurrencia y colas:** toda operación multi-entidad (recepciones,
  despachos, cambios de estado, inventario, dinero) se ejecuta dentro de
  `DB::transaction()`. La generación de PDF y las notificaciones van a
  `Laravel Jobs / Queues`, sin bloquear la respuesta HTTP.

## Invariantes de arquitectura (según ADR)

- Tenant = *asociación* (no un punto de venta ni un cantón). Toda tabla operativa
  lleva `tenant_id NOT NULL`; el middleware deriva el tenant del token.
- **Excepción:** `territorios` (provincia/cantón/parroquia) es un catálogo
  compartido de solo lectura, sin `tenant_id`.
- La fuga entre tenants es el riesgo principal (`RNF-001`). Nunca escribas
  consultas crudas `DB::table()` sin filtro explícito de `tenant_id`; todo
  endpoint necesita pruebas cruzadas entre tenants.
- `PedidoVenta`: `Pendiente → Pagado|Procesando|Cancelado`;
  `Pagado → Procesando|Cancelado`; `Procesando → Enviado|Cancelado`. El stock se
  descuenta al pasar a `Procesando`/`Enviado` y se restaura al cancelar.

## Reglas de negocio críticas

1. **Roles:** según `RF-003`, `RF-022` y `PA-08`, solo el rol `Jefe` confirma
   precios finales y registra pagos/cobros. `RF-003` sigue marcado como
   "pendiente de actualizar"; no cierres esa decisión por tu cuenta.
2. **Stock:** se mantiene con movimientos atómicos en `MovimientoInventario`
   (`entrada`, `salida`, `ajuste`, `reversa`), no mediante edición directa. El
   modelo no define una entidad `Stock`. Los ajustes exigen motivo (`RF-041`).
3. **Inmutabilidad y auditoría:** prohibido borrar movimientos financieros; solo
   se permiten reversas con motivo obligatorio (`RF-064`). Todo cambio de dinero
   o stock debe registrar usuario, fecha y valor anterior (`RNF-007`).
4. **Pruebas:** todo endpoint nuevo requiere pruebas de integración (`Pest` /
   `PHPUnit`) que validen el aislamiento entre `Tenant A` y `Tenant B`
   (`RNF-001`, `RNF-010`).

## Inconsistencias abiertas (no "corregir" en silencio)

- `CU-01` hace que el **Recolector** confirme el precio final, pero `RF-022` y
  `PA-08` reservan esa confirmación al **Jefe**. `CU-01` documenta el conflicto y
  propone dividir el flujo; `RF-003` también está pendiente. Trátalo como
  abierto, no como un error tipográfico.
- La equivalencia del quintal (se asume 100 lb) y si las bandas de
  $17,45/$19,61 son valores oficiales del MAG siguen sin confirmar.

## Alcance v1 (guardrails)

Fuera de alcance: optimización automática de rutas, facturación electrónica ante
el SRI, pasarelas de pago, apps para finqueros/compradores, contabilidad
completa, anticipos a finqueros y crédito a compradores. El modo offline/PWA es
`COULD` (futuro); en v1 se registra la fecha y hora reales de captura.

## Dónde vive cada cosa

- `docs/01-requerimientos/` — SRS, glosario, necesidades, RF/RNF, casos de uso,
  preguntas abiertas.
- `docs/02-modelos/` — modelo de dominio, DFD y fuentes Mermaid.
- `docs/03-arquitectura/` — contexto C4, multitenancy, ADR inmutables.
- `docs/04-pruebas/` — matriz de trazabilidad y casos de prueba (`CP-xxx`).
- `docs/05-gestion/` — control de cambios, riesgos y supuestos.
- `docs/06-wireframes/` — wireframes ASCII de baja fidelidad (no son
  implementación).

## Mantenimiento de trazabilidad

Los totales de RF/RNF en los encabezados se mantienen a mano. Si agregas, quitas
o repriorizas un ID, actualiza esos totales, el mapeo necesidad→RF de
`docs/01-requerimientos/necesidades.md` y
`docs/04-pruebas/matriz-de-trazabilidad.md`.

## Hechos del repositorio

- Remoto: `github.com/carlosfernandev/logistica-de-maiz`; una sola rama `main`,
  sin CI ni hooks de pre-commit, y sin otros archivos de instrucciones
  (`CLAUDE.md`, `.cursorrules`, `opencode.json`).
- `.gitattributes` normaliza los archivos de texto a LF.
