# Estado Actual del Proyecto (Handoff Vivo)

- **Fase actual:** Hito 3 — `BE-08` completado; siguiente `BE-09`
- **Última actualización:** 04/12/2026
- **Documentación lista (`docs/` v0.2):**
  - Requerimientos: `docs/01-requerimientos/srs.md`, `requerimientos-funcionales.md` (39 RF), `requerimientos-no-funcionales.md` (13 RNF).
  - Modelos y Wireframes: `docs/02-modelos/modelo-de-dominio.md`, `docs/06-wireframes/WIREFRAMES.md`.
  - Arquitectura y Backlog: `docs/03-arquitectura/multitenancy.md`, `adr/adr-0001`, `adr/adr-0002`, `docs/05-gestion/backlog-mvp.md`.

## Estado de Issues del MVP
- [x] `BE-01`: Esquema inicial PostgreSQL y Multitenancy (`BelongsToTenant`) -> **COMPLETADO**
- [x] `BE-02`: Autenticación JWT/Sanctum, CORS, Middleware Tenant y Policies -> **COMPLETADO**
- [x] `BE-03`: CRUD Territorios, Nodos, Finqueros y Compradores -> **COMPLETADO**
- [x] `BE-04`: Órdenes de recolección y Recepciones -> **COMPLETADO**
- [x] `BE-05`: Camiones y Viajes (con cálculo de merma) -> **COMPLETADO**
- [ ] `FE-01`: Base React SPA, Login JWT y Layout por rol
- [x] `BE-06`: Motor de Stock derivado (`movimientos_inventario`) -> **COMPLETADO**
- [ ] `FE-02`: Vistas React de Catálogos, Recepción móvil (360px) y Viajes
- [x] `BE-07`: Pedidos de venta y Máquina de estados con rollback -> **COMPLETADO**
- [x] `BE-08`: Cuentas por pagar/cobrar y Movimientos financieros inmutables -> **COMPLETADO**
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
- `BE-04` implementado: migraciones `2026_12_04_000007`–`000010` (`ordenes_recoleccion`, `recepciones`, `movimientos_inventario`, `cuentas_financieras`), modelos con `BelongsToTenant`, `RecepcionService` transaccional, `OrdenRecoleccionController` y `RecepcionController`, `FormRequests` acotados al tenant y `Resources` planos.
- `BE-04` flujo: `PUT /api/tenant/precios` (solo `Jefe`) configura `precio_base`/`precio_piso`/`precio_techo`; `POST /api/ordenes` (solo `Jefe`) exige una finca del tenant con `finquero`; `GET /api/ordenes` acepta `?estado=` y `?agrupar=canton` (devuelve `{grupos:[{canton, ordenes:[]}]}`); `PUT /api/ordenes/{id}/cancelar` exige `motivo` y solo aplica a órdenes `pendiente` sin recepción.
- `BE-04` recepción: `POST /api/recepciones` (`Recolector`/`Jefe`) registra `qq_reales`, `humedad`, `impurezas`, `fecha_hora_real` y `observaciones`; marca la orden `concretada`, crea el `MovimientoInventario` de `entrada` y rechaza (`422`) una segunda recepción. `PUT /api/recepciones/{id}/precio` (gate `confirm-price`, solo `Jefe`) calcula `total = qq_reales * precio_final`, genera `CuentaFinanciera` `por_pagar` al finquero y devuelve `advertencia_precio` si el precio sale de `[piso, techo]` (sin advertencia si la banda es `null`). No se permite reconfirmar precio (`422`).
- `BE-04` tablas compartidas: `movimientos_inventario` y `cuentas_financieras` se crearon en versión mínima para cumplir la transacción de recepción. `BE-06` ya construyó el motor de stock sobre `movimientos_inventario`. **`BE-08` debe extender `cuentas_financieras`; no la re cree.** `BE-05` agregó la FK `movimientos_inventario.viaje_id → viajes`.
- Verificación `BE-04`: `php artisan test` → 30 pruebas OK (253 aserciones), incluyendo `tests/Feature/BE04RecepcionTest.php` (9 pruebas); `vendor/bin/pint --test` PASS.
- `BE-05` implementado: migraciones `2026_12_04_000011`–`000014` (`camiones`, `viajes`, `recepciones.viaje_id` y la FK pendiente de `movimientos_inventario.viaje_id`), modelos `Camion` y `Viaje` con `BelongsToTenant`, `ViajeService` transaccional, `CamionController`, `ViajeController`, `FormRequests` acotados al tenant y `Resources` con campos calculados.
- `BE-05` flujo: `apiResource('camiones')` (`placa` única por tenant, `capacidad_qq`) usa el parámetro `{camion}`. `POST /api/viajes` recibe `camion_id`, `conductor_id`, `fecha` y `recepcion_ids` (una o más, del tenant y sin viaje previo); carga las recepciones en una transacción. `GET /api/viajes/{id}` devuelve `carga_total`, `capacidad_qq`, `excede_capacidad` y `exceso_qq` (exceso = `max(0, carga - capacidad)`). `PUT /api/viajes/{id}/cerrar` recibe `peso_entregado`, calcula `merma = carga_total - peso_entregado` y deja el viaje en `Cerrado`; re-cerrar o cerrar sin recepciones devuelve `422`.
- Estados de `viajes.estado`: enum `Abierto`/`Cerrado` (capitalizado, alineado al criterio literal del backlog). `viajes.gastos_total` existe con default `0`; **`RF-034` (registro de gastos) no se implementó porque no está en el alcance de `BE-05`.**
- Verificación `BE-05`: `php artisan test` → 35 pruebas OK (313 aserciones), incluyendo `tests/Feature/BE05ViajesTest.php` (5 pruebas, 60 aserciones); `vendor/bin/pint --test` PASS.
- `BE-06` implementado: `InventarioService` con métodos atómicos `registrarEntrada`, `registrarSalida`, `registrarAjuste` y `registrarReversa` (todos en `DB::transaction()`), `InventarioController`, `AjusteInventarioRequest` y `MovimientoInventarioResource`. `RecepcionService` ahora crea su entrada delegando en `InventarioService`.
- `BE-06` convención de signo: `entrada` suma `qq`, `salida` resta `qq`, y `ajuste`/`reversa` mueven un `qq` **firmado** (positivo aumenta, negativo disminuye). El stock por nodo se calcula por agregación `SUM(CASE ...)`, nunca con una columna editable.
- `BE-06` endpoints: `GET /api/inventario` devuelve `{nodos:[{nodo_id,nombre,tipo,stock_qq}], stock_total, total_en_transito}`; `total_en_transito` suma `qq_reales` de recepciones cuyo viaje está `Abierto`. `POST /api/inventario/ajustes` exige `nodo_id` del tenant, `qq` distinto de cero y `motivo` obligatorio (`422` si falta).
- Verificación `BE-06`: `php artisan test` → 40 pruebas OK (354 aserciones), incluyendo `tests/Feature/BE06InventarioTest.php` (5 pruebas, 41 aserciones); `vendor/bin/pint --test` PASS.
- `BE-07` implementado: migraciones/modelos de pedidos de venta e ítems, `PedidoVentaService` transaccional y endpoints autenticados `GET/POST /api/pedidos`, `GET /api/pedidos/{id}`, `PUT /api/pedidos/{id}/estado` y `PATCH /api/pedidos/{id}/factura`. La creación informa stock disponible y alerta si la cantidad solicitada lo supera; solo permite procesar cuando hay stock suficiente. Al procesar registra una salida; al cancelar después de procesar crea reversa; al confirmar `Enviado` registra cantidad recibida y crea cuenta por cobrar con monto proporcional al precio unitario promedio del pedido. El número de factura solo puede registrarse una vez y no se admite para pedidos cancelados.
- Autorización de pedidos: operaciones de escritura limitadas al rol `Jefe`; validación de comprador/nodo y resolución de pedidos bajo el tenant activo. Pruebas `tests/Feature/BE07PedidosTest.php` cubren creación, advertencia, transiciones, atomicidad de inventario, reversa, entrega, cuenta por cobrar, factura y aislamiento entre tenants.
- Verificación `BE-07`: `php artisan test` → 45 pruebas OK (405 aserciones), incluida `tests/Feature/BE07PedidosTest.php` (5 pruebas).
- `BE-08` implementado: se reutiliza `cuentas_financieras` creada en BE-04 y se añade la migración/modelo `MovimientoFinanciero` con referencias a cuenta y a movimiento original, método, motivo, usuario, fecha y saldos anterior/posterior para auditoría. `FinanzasService` registra pagos/cobros parciales o totales bajo bloqueo transaccional, recalcula estados de cuenta, permite una sola reversa por movimiento original y restaura saldo; el modelo lanza `403` al intentar eliminar movimientos.
- Endpoints financieros disponibles solo para `Jefe`: `POST /api/finanzas/movimientos`, `POST /api/finanzas/movimientos/{id}/reversar` y `GET /api/finanzas/saldos`. Los saldos agrupan cuentas pendientes por finquero y comprador. No se define ruta DELETE.
- Pruebas `tests/Feature/BE08FinanzasTest.php` cubren abonos y cobros, límite de saldo, autorización, reversas con motivo, inmutabilidad y aislamiento multi-tenant.
- Verificación `BE-08`: `php artisan test` → 50 pruebas OK (468 aserciones), incluida `tests/Feature/BE08FinanzasTest.php` (5 pruebas).
- Siguiente tarea: `BE-09` (issue #9) — job asíncrono de comprobante PDF / notificación.
