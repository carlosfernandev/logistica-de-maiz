# Documentación: Sistema de Gestión de Acopio y Logística de Maíz

Servicio de pedidos y logística **multitenant** para asociaciones que recogen maíz en fincas, lo consolidan en camiones y lo venden a compradores. El primer tenant es una asociación de obreros de Santo Domingo de los Tsáchilas (Ecuador).

**Stack:** Laravel 13 como API REST stateless (JSON, Sanctum) + React SPA con Vite + PostgreSQL 16, sobre Docker Compose.
**Versión de la documentación:** 0.2 · 04/12/2026

## Ejecución local

- Inicia la API y PostgreSQL desde la raíz con `docker compose up -d --build`.
- En `frontend/`, instala dependencias con `npm install` y copia `.env.example` a `.env.local`.
- Inicia Vite con `npm run dev` desde `frontend/` y abre `http://localhost:5173`.
- El origen `http://localhost:5173` ya está configurado como `FRONTEND_URL` predeterminado del backend para CORS.

## Cómo leer esta documentación

Lee en orden: primero el qué (requerimientos), luego el modelo, después el cómo (arquitectura) y al final las pruebas.

| Carpeta | Contenido | Pregunta que responde |
|---|---|---|
| [`01-requerimientos/`](docs/01-requerimientos/) | SRS, glosario, necesidades, RF, RNF, casos de uso, preguntas abiertas | ¿Qué necesita el cliente y qué debe hacer el sistema? |
| [`02-modelos/`](docs/02-modelos/) | Modelo de dominio, DFD, fuentes de diagramas | ¿Qué entidades y flujos de datos existen? |
| [`03-arquitectura/`](docs/03-arquitectura/) | C4, multitenancy, ADR | ¿Cómo se construye y por qué así? |
| [`04-pruebas/`](docs/04-pruebas/) | Matriz de trazabilidad, casos de prueba | ¿Cómo se comprueba que se cumplió? |
| [`05-gestion/`](docs/05-gestion/) | Control de cambios, riesgos y supuestos | ¿Cómo se gobiernan los cambios? |
| [`06-wireframes/`](docs/06-wireframes/) | Wireframes ASCII de baja fidelidad (`WF-01` a `WF-06`) | ¿Cómo se ve cada pantalla? |
| [`07-ui/`](docs/07-ui/) | Sistema de diseño e identidad visual | ¿Cómo se ve y se siente la interfaz? |

## Convenciones

- **IDs estables:** `N-xx` necesidades, `RF-xxx` funcionales, `RNF-xxx` no funcionales, `CU-xx` casos de uso, `CP-xxx` casos de prueba, `ADR-xxxx` decisiones. Un ID nunca se reutiliza: lo retirado se marca como «retirado».
- **Redacción:** los requerimientos usan «El sistema deberá…» y describen el qué, nunca el cómo. Las decisiones técnicas viven solo en `03-arquitectura/`.
- **Prioridad:** MoSCoW (MUST / SHOULD / COULD / WON'T).
- **Archivos:** minúsculas con guiones; un caso de uso por archivo.
- **Diagramas:** se guardan como código (Mermaid/PlantUML) en `02-modelos/diagramas/`.
- **Estado de un dato:** lo marcado como «a validar» no está confirmado por el cliente.

## Estado de la documentación

La documentación se está generando por partes a partir del SRS original (documento en claude.ai: https://claude.ai/artifact/NbBNepwDG7jjCCHqgtejA6).

| Parte | Archivos | Estado |
|---|---|---|
| 1 | `README.md`, `01-requerimientos/srs.md`, `glosario.md`, `necesidades.md` | ✅ Entregada |
| 2 | `requerimientos-funcionales.md`, `requerimientos-no-funcionales.md` | ✅ Entregada |
| 3 | `preguntas-abiertas.md`, `casos-de-uso/` (`cu-01`, `cu-02`, `historias-de-usuario`) | ✅ Entregada |
| 4 | `02-modelos/` (`modelo-de-dominio.md`, `dfd-nivel-0.md`, `diagramas/*.mmd`) | ✅ Entregada |
| 5 | `03-arquitectura/` (`c4-contexto.md`, `multitenancy.md`, `adr/adr-0001`, `adr/adr-0002`) | ✅ Entregada |
| 6 | `04-pruebas/` (`matriz-de-trazabilidad.md`, `casos-de-prueba.md`), `05-gestion/` (`riesgos-y-supuestos.md`, `control-de-cambios.md`) | ✅ Entregada |
| 7 | `06-wireframes/` (`WIREFRAMES.md`, `WF-01` a `WF-06`), `05-gestion/backlog-mvp.md` | ✅ Entregada |
| 8 | `07-ui/` (`ui-design.md`, `ui-identity.jpeg`) | ✅ Entregada |
