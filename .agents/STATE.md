# Estado Actual del Proyecto (Handoff Vivo)

- **Fase actual:** Hito 1 — `BE-03` completado; siguiente `BE-04`
- **Última actualización:** 04/12/2026
- **Documentación lista (`docs/` v0.2):**
  - Requerimientos: `docs/01-requerimientos/srs.md`, `requerimientos-funcionales.md` (39 RF), `requerimientos-no-funcionales.md` (13 RNF).
  - Modelos y Wireframes: `docs/02-modelos/modelo-de-dominio.md`, `docs/06-wireframes/WIREFRAMES.md`.
  - Arquitectura y Backlog: `docs/03-arquitectura/multitenancy.md`, `adr/adr-0001`, `adr/adr-0002`, `docs/05-gestion/backlog-mvp.md`.

## Estado de Issues del MVP
- [x] `BE-01`: Esquema inicial PostgreSQL y Multitenancy (`BelongsToTenant`) -> **COMPLETADO**
- [x] `BE-02`: Autenticación JWT/Sanctum, CORS, Middleware Tenant y Policies -> **COMPLETADO**
- [x] `BE-03`: CRUD Territorios, Nodos, Finqueros y Compradores -> **COMPLETADO**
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
- `BE-02` implementado con **Sanctum personal access tokens** (no se agregó librería JWT): `POST /api/login` (token + usuario + rol + tenant), `POST /api/logout` (revoca token), `POST /api/tenants` (alta pública de tenant + primer `Jefe` en una transacción) y `POST /api/users` (protegido por `role:Jefe,Admin`, `tenant_id` siempre del token).
- Middleware `tenant` (`ResolveTenantMiddleware`) deriva el tenant del usuario autenticado y lo expone en `TenantContext` con limpieza por petición; middleware `role` (`EnsureRole`) aplica `403` por rol. Gates en `AppServiceProvider`: `confirm-price` y `manage-finances` (solo `Jefe`), `manage-users` (`Jefe`/`Admin`).
- Se publicó la migración `2026_12_04_191940_create_personal_access_tokens_table.php` (faltaba; Sanctum la requiere para emitir tokens). `phpunit.xml` apunta a PostgreSQL (`logistica_maiz_test`, host `db`) y se agregó `tests/Feature/BE02AuthTest.php` (9 pruebas, 46 aserciones).
- Verificación `BE-02`: `php artisan test` → 11 pruebas OK (48 aserciones); CORS preflight `204` con `Access-Control-Allow-Origin` de Vite; `GET /api/user` sin token → `401`; `Recolector` en `POST /api/users` → `403`; alta de tenant → `201` y aislamiento por `tenant_id` confirmado.
- `BE-03` implementado: `GET /api/territorios` (catálogo compartido, filtros `provincia`/`canton`/`parroquia`) y `apiResource` de `nodos`, `finqueros` y `compradores`. `NodoController` filtra por `tipo`, `territorio_id`, `finquero_id`, `provincia`, `canton` y `parroquia`. `FinqueroService` asocia/sincroniza fincas (`nodos` de tipo `finca`) dentro de `DB::transaction()`.
- Aislamiento en `BE-03`: como el *route-model binding* implícito corre antes del middleware `tenant`, los controladores reciben `int $id` y resuelven con `findOrFail()` ya con el Global Scope activo; un ID de otro tenant devuelve `404`. `apiResource('compradores')` se corrigió con `->parameters(['compradores' => 'comprador'])`.
- `BE-03` validaciones: `NodoRequest` acota `unique` de `nombre` y `exists` de `finquero_id` al `tenant_id` activo y prohíbe `finquero_id` salvo `tipo=finca`; `FinqueroRequest` valida que las fincas sean `nodos` del tenant y de tipo `finca`.
- Serialización: `JsonResource::withoutWrapping()` en `AppServiceProvider` deja las respuestas JSON planas (sin clave `data`) para requests y colecciones.
- Verificación `BE-03`: `php artisan test` → 21 pruebas OK (158 aserciones), incluyendo `tests/Feature/BE03CatalogsTest.php` (10 pruebas); `vendor/bin/pint --test` PASS.
- Siguiente tarea: `BE-04` (issue #4) — órdenes de recolección y recepciones.
