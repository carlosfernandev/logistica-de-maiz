# Sistema de Gestión de Acopio y Logística de Maíz

> https://github.com/carlosfernandev/logistica-de-maiz

Plataforma SaaS **multitenant** para asociaciones y comercializadoras que compran maíz en fincas, consolidan cargas en camiones y venden a compradores balanceadores. El aislamiento de datos se aplica por asociación (**tenant**) a nivel de fila en PostgreSQL y token Bearer.

**Stack:** Laravel 13 API REST stateless (Sanctum, JSON) + React 19 SPA con Vite + PostgreSQL 16 sobre Docker Compose.  
**Versión de la documentación:** 0.2 · 04/12/2026

## ¿En qué consiste el sistema?

El sistema cubre el ciclo operativo completo de acopio y comercialización:

1. **Abastecimiento en finca:** emisión de órdenes de recolección (`Jefe`) y registro móvil de recepciones físicas (`qq` reales, humedad, impurezas, fecha/hora) por `Recolector`, con confirmación posterior de precio final y banda de precios por `Jefe`.
2. **Logística y viajes:** consolidación de recepciones en camiones, alerta de sobrepeso frente a la capacidad del vehículo y cierre de viaje con cálculo automático de merma.
3. **Inventario derivado:** el stock por nodo (`finca`, `acopio`, `bodega`, `punto_venta`) no se edita manualmente; se calcula desde movimientos atómicos (`entrada`, `salida`, `ajuste`, `reversa`).
4. **Ventas y entregas:** pedidos con máquina de estados (`Pendiente` → `Pagado` → `Procesando` → `Enviado` / `Cancelado`), descuento/reversa atómica de stock y generación asíncrona de comprobantes PDF en cola `database`.
5. **Caja y saldos:** cuentas por pagar a finqueros y cuentas por cobrar a compradores, abonos parciales/totales e inmutabilidad financiera (solo reversas con motivo obligatorio).
6. **Gobernanza por rol y seguridad:** separación entre `Jefe` (precios, ventas, finanzas), `Admin` (catálogos y gestión de usuarios operativos), `Recolector` (recepciones) y `Conductor` (consulta y cierre de viajes), con rate limiting en login, expiración/rotación de tokens Sanctum, cabeceras CSP y auditoría de eventos de seguridad.

## Levantamiento local

> El host no necesita tener `php`, `composer` ni `psql` instalados: los comandos de backend se ejecutan dentro del contenedor `app`.

### 1. Backend y PostgreSQL (Docker Compose)

Desde la raíz del repositorio:

```bash
# Construir e iniciar API (puerto 8000) y PostgreSQL (puerto host 5433)
docker compose up -d --build

# Ejecutar migraciones y cargar datos iniciales (Tenant A y Tenant B)
docker compose exec -T app php artisan migrate --seed
```

Comandos útiles de verificación en backend:

```bash
# Ejecutar suite de pruebas (ej. pruebas de seguridad)
docker compose exec -T app php artisan test
docker compose exec -T app php artisan test tests/Feature/Security/

# Procesar un trabajo de la cola (comprobantes PDF)
docker compose exec -T app php artisan queue:work --once
```

### 2. Frontend SPA (React + Vite)

Desde la carpeta `frontend/`:

```bash
cd frontend
cp .env.example .env.local
npm install
npm run dev
```

Abre `http://localhost:5173`. El origen `http://localhost:5173` ya está configurado como `FRONTEND_URL` predeterminado en el backend para CORS, y en la pantalla de login podés desplegar **Credenciales de prueba** (`Tenant A`, contraseña `password`) para probar cada rol (`Jefe`, `Admin`, `Recolector`, `Conductor`).

Comandos de calidad en `frontend/`:

```bash
npm run format
npm run lint
npm run typecheck
npm run build
```

## Cómo leer la documentación (`docs/`)

Orden de lectura recomendado para entender el dominio y las decisiones técnicas:

1. **Decisiones de arquitectura:** [`docs/03-arquitectura/adr/`](docs/03-arquitectura/adr/) (`ADR-0001` API + SPA + PostgreSQL y `ADR-0002` multitenancy por asociación).
2. **Requerimientos:** [`docs/01-requerimientos/requerimientos-funcionales.md`](docs/01-requerimientos/requerimientos-funcionales.md) y [`requerimientos-no-funcionales.md`](docs/01-requerimientos/requerimientos-no-funcionales.md) (el *qué* y sus criterios de verificación).
3. **Modelo de datos:** [`docs/02-modelos/modelo-de-dominio.md`](docs/02-modelos/modelo-de-dominio.md) (entidades, relaciones e invariantes).
4. **Arquitectura técnica:** [`docs/03-arquitectura/multitenancy.md`](docs/03-arquitectura/multitenancy.md) y [`c4-contexto.md`](docs/03-arquitectura/c4-contexto.md).
5. **Interfaz y experiencia:** [`docs/06-wireframes/WIREFRAMES.md`](docs/06-wireframes/WIREFRAMES.md) (`WF-01` a `WF-06`) y [`docs/07-ui/ui-design.md`](docs/07-ui/ui-design.md).
6. **Gestión y pruebas:** [`docs/05-gestion/backlog-mvp.md`](docs/05-gestion/backlog-mvp.md) y [`docs/04-pruebas/matriz-de-trazabilidad.md`](docs/04-pruebas/matriz-de-trazabilidad.md).

| Carpeta | Contenido | Pregunta que responde |
|---|---|---|
| [`01-requerimientos/`](docs/01-requerimientos/) | SRS, glosario, necesidades, RF, RNF, casos de uso, preguntas abiertas | ¿Qué necesita el cliente y qué debe hacer el sistema? |
| [`02-modelos/`](docs/02-modelos/) | Modelo de dominio, DFD, fuentes de diagramas | ¿Qué entidades y flujos de datos existen? |
| [`03-arquitectura/`](docs/03-arquitectura/) | C4, multitenancy, ADR inmutables | ¿Cómo se construye y por qué así? |
| [`04-pruebas/`](docs/04-pruebas/) | Matriz de trazabilidad, casos de prueba | ¿Cómo se comprueba que se cumplió? |
| [`05-gestion/`](docs/05-gestion/) | Backlog MVP, control de cambios, riesgos y supuestos | ¿Cómo se gobierna el alcance y los cambios? |
| [`06-wireframes/`](docs/06-wireframes/) | Wireframes ASCII de baja fidelidad (`WF-01` a `WF-06`) | ¿Cómo se estructura cada pantalla? |
| [`07-ui/`](docs/07-ui/) | Sistema de diseño, navegación por proceso e identidad visual | ¿Cómo se ve y se comporta la interfaz? |

## Convenciones

- **IDs estables:** `N-xx` necesidades, `RF-xxx` funcionales, `RNF-xxx` no funcionales, `CU-xx` casos de uso, `CP-xxx` casos de prueba, `ADR-xxxx` decisiones. Un ID nunca se reutiliza: lo retirado se marca como «retirado».
- **Redacción:** los requerimientos usan «El sistema deberá…» y describen el qué, nunca el cómo. Las decisiones técnicas viven solo en `03-arquitectura/`.
- **Prioridad:** MoSCoW (`MUST` / `SHOULD` / `COULD` / `WON'T`).
- **Archivos:** minúsculas con guiones; un caso de uso por archivo.
- **Diagramas:** se guardan como código (Mermaid) en `02-modelos/diagramas/`.
- **Estado de un dato:** lo marcado como «a validar» no está confirmado por el cliente.

## Estado de la documentación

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
