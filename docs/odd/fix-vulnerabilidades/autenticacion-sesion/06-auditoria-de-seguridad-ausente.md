# Issue: Auditoría de eventos de seguridad insuficiente

## Metadatos

- **Severidad:** Alta (P1)
- **Estado:** Mitigado
- **Área:** Backend / Auditoría y observabilidad

## Contexto

`RNF-007` exige auditar cambios sobre dinero y stock. El sistema cubre parcialmente esa necesidad en movimientos financieros/inventario, pero no registra eventos de seguridad y administración sensibles.

## Evidencia

Cubierto hoy (parcial):

- `backend/app/Models/MovimientoFinanciero.php` y flujo de finanzas guardan usuario, fecha y saldos.
- Los movimientos de inventario registran usuario y motivo.

No cubierto:

- Inicios de sesión exitosos/fallidos.
- Bloqueos por intentos fallidos (cuando se implemente `RNF-002`).
- Alta de tenant y alta de usuario.
- Cambios de rol/estado de usuario.
- Cambios de banda de precios del tenant (`PUT /api/tenant/precios`).
- Revocación de tokens/logout global.
- Intentos de autorización denegada (`403`) en acciones sensibles.

## Impacto

- Dificulta la investigación de incidentes y la trazabilidad de accesos.
- No permite detectar abuso (fuerza bruta, escalada, cambios no autorizados).
- Deja vacíos frente a `RNF-007` y a buenas prácticas de operación SaaS.

## Remediación propuesta

1. Definir un registro de eventos de seguridad (tabla dedicada o log estructurado) con: fecha, tenant, usuario, IP, user-agent, acción, resultado y metadata mínima.
2. Auditar eventos de autenticación, administración de usuarios, cambios de precio y acciones financieras/inventario críticas.
3. Emitir alertas operativas para patrones anómalos (fallos repetidos, cambios de rol, revocaciones masivas).
4. Asegurar retención y protección de logs (sin secretos/tokens).
5. Agregar pruebas para eventos críticos.

## Criterios de aceptación

- Los eventos de seguridad definidos quedan registrados de forma verificable.
- Los registros no exponen contraseñas ni tokens.
- Existe documentación de eventos auditados y su retención.

## Referencias

- `docs/01-requerimientos/requerimientos-no-funcionales.md` (`RNF-007`, `RNF-011`)
- `backend/database/migrations/2026_12_06_000022_create_security_audit_logs_table.php`
- `backend/app/Models/SecurityAuditLog.php`
- `backend/app/Support/SecurityAudit.php`
- `backend/config/logging.php`
- `backend/app/Http/Middleware/EnsureRole.php`
- `backend/app/Http/Controllers/AuthController.php`
- `backend/app/Http/Controllers/TenantController.php`
- `backend/app/Http/Controllers/UserController.php`
- `backend/app/Http/Controllers/PasswordController.php`
- `backend/bootstrap/app.php`
- `backend/tests/Feature/Security/SecurityAuditTest.php`

## Evidencia de mitigación

- **Registro persistente e inmutable (`security_audit_logs`, `SecurityAuditLog`)**: guarda `tenant_id`, `user_id`, `event`, `result`, `severity` (`info`/`warning`/`alert`), `ip_address`, `user_agent`, `metadata` sanitizada y `created_at`; bloquea `updating`/`deleting` en Eloquent.
- **Canal dedicado y retención (`config/logging.php`)**: canal `security` (`daily`, `storage/logs/security.log`, retención `SECURITY_LOG_RETENTION_DAYS=90` días por defecto).
- **Redacción de secretos (`SecurityAudit::sanitize`)**: redacta recursivamente claves sensibles (`password`, `token`, `secret`, `authorization`, `x-onboarding-token`) como `[REDACTED]`.
- **Eventos auditados**: `auth.login.succeeded`, `auth.login.failed`, `auth.login.blocked` (`alert`), `auth.login.inactive`, `auth.login.unverified`, `auth.token.rotated`, `auth.logout_all`, `auth.password_changed`, `auth.password_reset_requested`, `auth.password_reset`, `tenants.registered`, `tenants.email_verified`, `tenants.prices_updated` (con valores `previous`/`new`), `users.created`, `users.updated`, `users.sessions_revoked` y `authz.denied` (en `EnsureRole` y handler `403` de `bootstrap/app.php`).
- **Verificación**: `docker compose exec -T app php artisan test tests/Feature/Security/` → 34 pruebas OK (298 aserciones); `pint --test` PASS (10 archivos).
