# Estado Actual del Proyecto (Handoff Vivo)

- **Fase actual:** Hito 1 — `BE-01` completado; siguiente `BE-02`
- **Última actualización:** 04/12/2026
- **Documentación lista (`docs/` v0.2):**
  - Requerimientos: `docs/01-requerimientos/srs.md`, `requerimientos-funcionales.md` (39 RF), `requerimientos-no-funcionales.md` (13 RNF).
  - Modelos y Wireframes: `docs/02-modelos/modelo-de-dominio.md`, `docs/06-wireframes/WIREFRAMES.md`.
  - Arquitectura y Backlog: `docs/03-arquitectura/multitenancy.md`, `adr/adr-0001`, `adr/adr-0002`, `docs/05-gestion/backlog-mvp.md`.

## Estado de Issues del MVP
- [x] `BE-01`: Esquema inicial PostgreSQL y Multitenancy (`BelongsToTenant`) -> **COMPLETADO**
- [ ] `BE-02`: Autenticación JWT/Sanctum, CORS, Middleware Tenant y Policies -> **SIGUIENTE TAREA**
- [ ] `BE-03`: CRUD Territorios, Nodos, Finqueros y Compradores
- [ ] `FE-01`: Base React SPA, Login JWT y Layout por rol
- [ ] `BE-04`: Órdenes de recolección y Recepciones
- [ ] `BE-05`: Camiones y Viajes (con cálculo de merma)
- [ ] `BE-06`: Motor de Stock derivado (`movimientos_inventario`)
- [ ] `FE-02`: Vistas React de Catálogos, Recepción móvil (360px) y Viajes
- [ ] `BE-07`: Pedidos de venta y Máquina de estados con rollback
- [ ] `BE-08`: Cuentas por pagar/cobrar y Movimientos financieros inmutables
- [ ] `BE-09`: Job asíncrono de comprobante PDF / notificación
- [ ] `BE-10`: Pruebas de integración y aislamiento multi-tenant
- [ ] `FE-03`: Vistas React de Pedidos y Control Financiero

## Notas de continuidad para el siguiente agente
- Issues del MVP creados en GitHub (#1 a #13) desde `docs/05-gestion/backlog-mvp.md`, agrupados en los milestones `Hito 1`, `Hito 2` y `Hito 3`.
- **Backend creado:** `backend/` es Laravel 13 (API REST, sin Blade) sobre Docker Compose (`docker-compose.yml` en la raíz) con `php:8.4-cli-alpine` + `postgres:16-alpine`.
- El host **no** tiene `php`, `composer` ni `psql`: todo se ejecuta en contenedores, p. ej. `docker compose exec -T app php artisan ...` y `docker compose exec -T db psql -U maiz -d logistica_maiz ...`.
- `BE-01` implementado: migraciones `2026_12_04_000001`–`000006` (`tenants`, `territorios`, `users`+`tenant_id`/`rol`, `finqueros`, `nodos`, `compradores`), `App\Support\TenantContext` (singleton), `App\Traits\BelongsToTenant` (Global Scope + `creating`), modelos, factories y `DatabaseSeeder` con `Tenant A`/`Tenant B`.
- Verificado con `php artisan migrate:fresh --seed`: 9 migraciones OK, seed OK, 0 filtraciones entre tenants (nodos, finqueros, compradores y users), `territorios` compartido (3 filas), FKs con `cascade`/`restrict`/`null` e índices `(tenant_id, id)`.
- Siguiente tarea: `BE-02` (issue #2) — autenticación Sanctum, CORS, middleware que inyecta `TenantContext` desde el usuario autenticado y roles (`Jefe`, `Recolector`, `Conductor`, `Admin`).
