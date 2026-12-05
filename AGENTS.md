# AGENTS.md — Sistema de Gestión de Acopio y Logística de Maíz

## 1. Estado actual y alcance del repositorio

Hoy el repositorio contiene la documentación (`docs/` v0.2), el handoff de
agentes en `.agents/`, este archivo y el backend en `backend/`: **Laravel 13
como API REST** montado sobre Docker Compose con **PostgreSQL 16**. El frontend
(`frontend/`) todavía **no existe**. El estado de implementación por issue se
mantiene en `.agents/STATE.md`; consúltalo antes de trabajar. No inventes
funcionalidades ni comandos fuera de lo que fija
`docs/05-gestion/backlog-mvp.md`.

Los comandos de backend se ejecutan **dentro de los contenedores** (el host no
tiene `php`, `composer` ni `psql`), por ejemplo
`docker compose exec -T app php artisan ...` y
`docker compose exec -T db psql -U maiz -d logistica_maiz ...`.

El objetivo del MVP es un SaaS multitenant de acopio y logística de maíz con dos
aplicaciones desacopladas:

- **`backend/` (objetivo):** Laravel como **API RESTful stateless**, respuestas
  exclusivamente JSON, CORS habilitado para el cliente React, Resource
  Controllers, lógica transaccional en servicios inyectados (Service Container)
  y Laravel Queues con driver `database`. **Sin vistas Blade.**
- **`frontend/` (objetivo):** React SPA con Vite, desacoplado, que se comunica
  únicamente por HTTP/JSON con token `Authorization: Bearer`.
- **Base de datos:** PostgreSQL con migraciones versionadas deterministas e
  integridad referencial nativa.

El alcance ejecutable es el backlog oficial
`docs/05-gestion/backlog-mvp.md`: `BE-01` a `BE-10` y `FE-01` a `FE-03`. **No
agregues funcionalidades fuera de esos ítems ni de los RF/RNF que citan.**

## 2. Protocolo de inicio de sesión (obligatorio para todo agente)

Antes de proponer o escribir código:

1. Lee `.agents/STATE.md` para saber qué issue (`BE-xx` o `FE-xx`) está en curso
   y qué se hizo en la sesión anterior.
2. Lee la especificación del módulo correspondiente en `docs/` (SRS v0.2) y, si trabajas en interfaz, consulta `docs/07-ui/ui-design.md` y `docs/06-wireframes/WIREFRAMES.md`.
3. Lee el `SKILL.md` que corresponda a tu capa: `.agents/skills/laravel-api-mvp/`
   para backend o `.agents/skills/react-spa-mvp/` para frontend. No cargues la
   que no usás.
4. Para cualquier tarea que involucre estilos, CSS o componentes visuales (frontend), aplica también `.agents/skills/css-architecture/SKILL.md`.
5. Al crear o modificar formularios en Frontend o endpoints de escritura (`POST`, `PUT`, `PATCH`) en Backend, aplica obligatoriamente `.agents/skills/data-validation/SKILL.md` tomando como fuente de verdad `docs/02-modelos/modelo-de-dominio.md`.
6. Al modificar archivos en frontend/, ejecuta npm run format && npm run lint antes de finalizar
7. Al cerrar el turno o el issue, actualiza `.agents/STATE.md` (casillas de
   issues, fase actual y notas de continuidad). Si el cambio es material,
   registralo también en `docs/05-gestion/control-de-cambios.md`.

Un issue no se da por terminado sin cumplir su **criterio de aceptación**
literal del backlog.

## 3. Fuente de verdad y orden de lectura

1. `docs/03-arquitectura/adr/` — los ADR son la fuente de verdad de la
   arquitectura (`ADR-0001` API + SPA + PostgreSQL; `ADR-0002` multitenancy).
2. `docs/01-requerimientos/requerimientos-funcionales.md` y
   `requerimientos-no-funcionales.md` — el *qué* y sus criterios de verificación.
3. `docs/02-modelos/modelo-de-dominio.md` — entidades, relaciones e invariantes.
4. `docs/03-arquitectura/multitenancy.md` — aislamiento por `tenant_id`.
5. `docs/06-wireframes/WIREFRAMES.md` — `WF-01` a `WF-06` para el frontend.
6. `docs/05-gestion/backlog-mvp.md` — alcance y criterios de aceptación del MVP.

`README.md` es el mejor índice y ya refleja el stack real (Laravel 13 API +
SPA React + PostgreSQL). `docs/index.md` **no** es confiable para arquitectura:
es un andamio anterior que apunta a `docs/README.md` (el índice real es el
`README.md` de la raíz), lista nombres/rutas de ADR antiguos (p. ej.
`0001-laravel-mvc-con-eloquent.md`), describe el diseño MVC + Eloquent superado,
dice que `casos-de-prueba/` es una carpeta aunque
`docs/04-pruebas/casos-de-prueba.md` es un archivo, y omite
`docs/06-wireframes/`.
- `ADR-0001` dice que reemplaza a `adr-0001-laravel-mvc-eloquent.md`, que no
  está en el repositorio.

## 4. Backlog y verificación

- Copiá los IDs y criterios de aceptación **literalmente** desde
  `docs/05-gestion/backlog-mvp.md`; no los renombres ni los reinterpreten.
- Los únicos comandos de verificación que el backlog fija de forma explícita son
  `php artisan migrate --seed` (`BE-01`), `php artisan queue:work --once`
  (`BE-09`) y `php artisan test` (`BE-10`). No inventes otros; ejecutalos dentro
  del contenedor con `docker compose exec -T app php artisan ...`.
- El avance vive en `.agents/STATE.md`; no lo dupliques acá.

## 5. Invariantes de arquitectura (según ADR)

- **Tenant = asociación** (no un punto de venta ni un cantón). Toda tabla
  operativa lleva `tenant_id NOT NULL`; el middleware deriva el tenant del token
  y el trait `BelongsToTenant` aplica un Global Scope de Eloquent.
- **Excepción:** `territorios` (provincia/cantón/parroquia) es un catálogo
  compartido de solo lectura, sin `tenant_id`.
- La fuga entre tenants es el riesgo principal (`RNF-001`). Nunca escribas
  consultas crudas `DB::table()` sin filtro explícito de `tenant_id`; todo
  endpoint necesita pruebas cruzadas entre tenants.
- `PedidoVenta`: `Pendiente → Pagado|Procesando|Cancelado`;
  `Pagado → Procesando|Cancelado`; `Procesando → Enviado|Cancelado`. El stock se
  descuenta al pasar a `Procesando`/`Enviado` y se restaura al cancelar.

## 6. Reglas de negocio inquebrantables

1. **Multitenancy estricto (`RNF-001`, `RNF-012`; alta de tenant `RF-001`):**
   aislamiento por `tenant_id` a nivel de fila mediante middleware de contexto
   (extraído del token JWT/Sanctum) + trait `BelongsToTenant`. Prohibido
   `DB::table()` sin filtro explícito de `tenant_id`.
2. **Gobernanza financiera (`RF-003`, `RF-022`, `PA-08`):** solo el rol `Jefe`
   confirma precios finales de recepción y registra pagos/cobros. El `Recolector`
   solo captura variables físicas (qq, humedad, impurezas, fecha/hora).
   `RF-003` sigue marcado como "pendiente de actualizar"; no cierres esa decisión
   por tu cuenta.
3. **Stock derivado (`RF-040`, `RF-041`):** el inventario nunca es una columna
   editable a mano; se calcula desde movimientos atómicos en
   `MovimientoInventario` (`entrada`, `salida`, `ajuste`, `reversa`). El modelo no
   define una entidad `Stock`. Los ajustes exigen motivo.
4. **Inmutabilidad financiera (`RF-064`):** prohibido `DELETE` sobre movimientos
   financieros; solo se permiten reversas con motivo obligatorio.
5. **Atomicidad (`RNF-012`):** toda operación que modifique más de una entidad
   (recepciones, despachos, cambios de estado de pedido, inventario, dinero) va
   dentro de `DB::transaction()`, con rollback completo ante fallo.
6. **Auditoría (`RNF-007`):** todo cambio de dinero o stock registra usuario,
   fecha y valor anterior.
7. **Pruebas (`RNF-001`, `RNF-010`):** todo endpoint nuevo requiere pruebas de
   integración (`Pest` / `PHPUnit`) que validen el aislamiento entre `Tenant A` y
   `Tenant B`.

## 7. Inconsistencias abiertas (no "corregir" en silencio)

- `CU-01` hace que el **Recolector** confirme el precio final, pero `RF-022` y
  `PA-08` reservan esa confirmación al **Jefe**. `CU-01` documenta el conflicto y
  propone dividir el flujo; `RF-003` también está pendiente. Trátalo como
  abierto, no como un error tipográfico.
- La equivalencia del quintal (se asume 100 lb) y si las bandas de
  $17,45/$19,61 son valores oficiales del MAG siguen sin confirmar.

## 8. Idioma y convenciones documentales

- Escribí la documentación del repositorio en **español**, con el tono formal
  existente. No traduzcas términos como *finquero*, *nodo*, *recepción*,
  *viaje*, *merma*, *cuenta por pagar/cobrar* ni *quintal (qq)*.
- IDs estables: `N-xx`, `RF-xxx`, `RNF-xxx`, `CU-xx`, `CP-xxx`, `ADR-xxxx`,
  `PA-xx`, `HU-xx`, `WF-xx`, `BE-xx`, `FE-xx`. **Nunca reutilices un ID**; lo
  retirado se marca como "retirado".
- Los requerimientos describen el *qué*, con la forma "El sistema deberá…". El
  *cómo* técnico vive solo en `docs/03-arquitectura/`.
- Prioridades MoSCoW (`MUST` / `SHOULD` / `COULD` / `WON'T`).
- Archivos en minúsculas con guiones; un caso de uso por archivo.
- Los diagramas se versionan como código (Mermaid `.mmd` en `diagramas/`);
  mantené sincronizado el `.mmd` con el bloque Mermaid incrustado en el Markdown.
- "a validar" marca datos del cliente sin confirmar; no los presentes como
  hechos.
- Los ADR son inmutables: no reescribas uno aceptado; crea otro que lo reemplace.
- Los documentos que ya llevan encabezado de versión/fecha deben mantenerlo.

## 9. Alcance v1 (guardrails)

Fuera de alcance: optimización automática de rutas, facturación electrónica ante
el SRI, pasarelas de pago, apps nativas para finqueros/compradores, contabilidad
completa, anticipos a finqueros, crédito a compradores y configuración de
infraestructura productiva (Redis, orquestación Docker compleja). El modo
offline/PWA es `COULD` (futuro); en v1 se registra la fecha y hora reales de
captura.

## 10. Dónde vive cada cosa

- `docs/01-requerimientos/` — SRS, glosario, necesidades, RF/RNF, casos de uso,
  preguntas abiertas.
- `docs/02-modelos/` — modelo de dominio, DFD y fuentes Mermaid.
- `docs/03-arquitectura/` — contexto C4, multitenancy, ADR inmutables.
- `docs/04-pruebas/` — matriz de trazabilidad y casos de prueba (`CP-xxx`).
- `docs/05-gestion/` — control de cambios, riesgos, supuestos y backlog MVP.
- `docs/06-wireframes/` — wireframes ASCII de baja fidelidad (`WF-xx`); no son
  implementación.

## 11. Mantenimiento de trazabilidad

Los totales de RF/RNF en los encabezados se mantienen a mano. Si agregás, quitás
o repriorizás un ID, actualizá esos totales, el mapeo necesidad→RF de
`docs/01-requerimientos/necesidades.md` y
`docs/04-pruebas/matriz-de-trazabilidad.md`.

## 12. Hechos del repositorio

- Remoto: `github.com/carlosfernandev/logistica-de-maiz`; rama `main`, sin CI ni
  hooks de pre-commit.
- `.agents/` contiene el handoff (`STATE.md`), la configuración de instrucciones
  (`opencode.json`), las skills `laravel-api-mvp` y `react-spa-mvp`, y los
  archivos `GEMINI.md` y `.windsurfrules.md`.
- `.gitattributes` normaliza los archivos de texto a LF.
