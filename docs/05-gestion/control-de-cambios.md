# Control de cambios de la documentación

> Versión 0.2 · 04/12/2026

## Historial de versiones

| Versión | Fecha | Autor | Descripción del cambio | Archivos afectados |
|---|---|---|---|---|
| **0.1-borrador** | 03/12/2026 | Autor del proyecto | Levantamiento inicial del SRS monolítico. | `srs.md` |
| **0.1-modular** | 04/12/2026 | Equipo técnico | División en estructura modular `docs/` (`01-requerimientos` a `05-gestion`). | Todos los archivos en `docs/` |
| **0.2** | 04/12/2026 | Equipo técnico | Alineación con `U3 T4`: arquitectura API RESTful Stateless (JSON) + SPA, PostgreSQL como motor ACID, autenticación JWT/Sanctum con Middleware Tenant, cabecera-detalle en `PedidoVenta`/`ItemPedido`, máquina de estados de pedido, colas asíncronas (`Laravel Jobs`) e incorporación de `impurezas` en `Recepcion` y exclusividad del Jefe en `RF-003`. | `srs.md`, `requerimientos-funcionales.md`, `requerimientos-no-funcionales.md`, `modelo-de-dominio.md`, `c4-contexto.md`, `multitenancy.md`, `adr-0001`, `adr-0002`, `control-de-cambios.md` |
| **0.2.1** | 04/12/2026 | Equipo técnico | Creación del esqueleto backend Laravel 13 + PostgreSQL sobre Docker Compose e implementación de `BE-01`: migraciones de `tenants`, `territorios` y tablas operativas con `tenant_id`, trait `BelongsToTenant` y seeder multitenant; `README.md` y `AGENTS.md` alineados al stack real. | `README.md`, `AGENTS.md`, `backlog-mvp.md`, `control-de-cambios.md` |
| **0.2.2** | 04/12/2026 | Equipo técnico | Implementación de `BE-02`: autenticación Sanctum (tokens Bearer), `AuthController` (`login`/`logout`), `ResolveTenantMiddleware`, middleware de rol `EnsureRole`, gates de roles, alta de tenants y usuarios, migración `personal_access_tokens` y pruebas de integración `BE02AuthTest`. | `backlog-mvp.md`, `control-de-cambios.md` |
| **0.2.3** | 04/12/2026 | Equipo técnico | Implementación de `BE-03`: catálogo compartido de territorios y CRUD de nodos, finqueros y compradores con `FormRequests` acotados al tenant, `FinqueroService` transaccional, `ApiResource` sin wrapping y pruebas de aislamiento multi-tenant `BE03CatalogsTest`. | `backlog-mvp.md`, `control-de-cambios.md` |
| **0.2.4** | 04/12/2026 | Equipo técnico | Implementación de `BE-04`: migraciones y modelos de órdenes de recolección y recepciones, configuración de banda de precios por tenant, `RecepcionService` transaccional (entrada de inventario y cuenta por pagar al finquero), endpoints de órdenes agrupables por cantón, recepción física y confirmación de precio con advertencia fuera de banda, y pruebas `BE04RecepcionTest`. | `backlog-mvp.md`, `control-de-cambios.md` |
| **0.2.5** | 04/12/2026 | Equipo técnico | Implementación de `BE-05`: migraciones y modelos de `camiones` y `viajes`, vínculo `recepciones.viaje_id` y FK de `movimientos_inventario.viaje_id`, `ViajeService` transaccional, CRUD de camiones, creación y consulta de viajes con alerta de sobrepeso (`carga_total`/`exceso_qq`) y cierre con cálculo de merma, y pruebas `BE05ViajesTest`. | `backlog-mvp.md`, `control-de-cambios.md` |
