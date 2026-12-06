# Issue: Global Scope de tenant fail-open cuando no hay contexto

## Metadatos

- **Severidad:** Alta (P1)
- **Estado:** Mitigado
- **Área:** Backend / Multitenancy

## Contexto

El aislamiento por tenant depende de `TenantContext`. El `Global Scope` aplicado por `BelongsToTenant` solo agrega el filtro `tenant_id` cuando el contexto tiene un ID; si el contexto es `null`, la consulta continúa sin filtro.

## Evidencia

- `backend/app/Traits/BelongsToTenant.php:14-23` — el `where tenant_id` se aplica solo dentro de `if ($tenantId !== null)`.
- `backend/app/Support/TenantContext.php` — el contexto inicia en `null` y se establece por `run()`/middleware.
- `backend/app/Http/Middleware/ResolveTenantMiddleware.php:20-31` — establece contexto en requests autenticados.
- `backend/app/Jobs/GenerarComprobantePedidoJob.php:34` — el job sí reconstituye contexto manualmente (buen patrón), lo que evidencia que fuera de HTTP hay que acordarse de hacerlo.

No se observó una fuga activa en las rutas actuales, pero el patrón es riesgoso por omisión.

## Impacto

- Un comando Artisan, job, listener, seeder o código nuevo que consulte modelos tenant-scoped sin contexto puede leer/escribir datos de todos los tenants.
- El fallo por defecto es inseguro (*fail-open*).
- Dificulta detectar fugas en revisiones de código porque la consulta “funciona”.

## Remediación propuesta

1. Cambiar a estrategia *fail-closed* para modelos operativos: si no hay tenant activo, lanzar excepción o bloquear la consulta.
2. Proveer un mecanismo explícito y auditado para consultas globales (`withoutTenantScope`/modo sistema) usado solo en casos permitidos (login, alta de tenant, tareas administrativas).
3. Cubrir con pruebas:
   - consulta de modelo tenant-scoped sin contexto => falla;
   - job/servicio con `TenantContext::run()` => funciona.
4. Documentar la regla en el skill/guía de backend.

## Criterios de aceptación

- Ninguna consulta tenant-scoped se ejecuta sin contexto salvo bypass explícito.
- Existe prueba automatizada que demuestra el comportamiento fail-closed.
- Los casos legítimos sin tenant (login/registro) usan bypass documentado.

## Referencias

- `docs/03-arquitectura/multitenancy.md`
- `docs/03-arquitectura/adr/adr-0002-multitenancy-por-asociacion.md`
- `docs/01-requerimientos/requerimientos-no-funcionales.md` (`RNF-001`, `RNF-012`)
- `backend/app/Traits/BelongsToTenant.php`
- `backend/app/Support/TenantContext.php`
- `backend/app/Exceptions/MissingTenantContextException.php`
- `backend/app/Models/PersonalAccessToken.php`
- `backend/tests/Feature/Security/TenantFailClosedTest.php`

## Evidencia de mitigación

- **Estrategia fail-closed (`BelongsToTenant`, `MissingTenantContextException`)**: cualquier lectura o creación sin `tenant_id` sobre modelos operativos sin `TenantContext` activo ni bypass explícito lanza `MissingTenantContextException`.
- **Bypass explícito (`TenantContext::withoutTenantScope`)**: implementado con contador de profundidad anidado y aplicado en `AuthController::login()`; `PersonalAccessToken::tokenable()` omite el scope `tenant` exclusivamente para resolver el usuario antes de `ResolveTenantMiddleware`.
- **Documentación y pruebas**: regla documentada en `.agents/skills/laravel-api-mvp/SKILL.md`; verificado con `tests/Feature/Security/` y suite de aislamiento (`TenantIsolationTest`, `RoleAuthorizationTest`, `AcopioVentaFlowTest`, `BE05`–`BE09` → 46 pruebas OK, 487 aserciones).
