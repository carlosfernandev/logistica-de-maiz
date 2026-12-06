# Issue: Registro público de tenant sin controles antiabuso ni verificación

## Metadatos

- **Severidad:** Alta (P1)
- **Estado:** Mitigado
- **Área:** Backend / Registro de tenant (superficie pública)

## Contexto

`POST /api/tenants` es un endpoint público que crea un tenant y un usuario `Jefe` y devuelve un token válido inmediatamente. No aplica controles de abuso ni verificación de identidad.

## Evidencia

- `backend/routes/api.php:22` — ruta pública, fuera del grupo autenticado.
- `backend/app/Http/Controllers/TenantController.php:18-30` — crea tenant/Jefe y emite token en la misma respuesta.
- `backend/app/Http/Requests/StoreTenantRequest.php` — valida formato, pero no hay CAPTCHA, verificación de correo, invitación ni throttling específico.
- `backend/app/Services/TenantRegistrationService.php:20-38` — registra tenant y primer usuario `Jefe` en transacción.

## Impacto

- Permite creación masiva automatizada de tenants (abuso de recursos/base de datos).
- Facilita enumeración por validaciones únicas (`email`, `ruc`) si se observan respuestas de validación.
- Entrega acceso privilegiado (`Jefe`) sin prueba de control del correo o del negocio.
- Amplía la superficie de ataque antes de que exista un modelo comercial/onboarding.

## Remediación propuesta

1. Aplicar rate limiting estricto por IP y huella de dispositivo a `POST /api/tenants`.
2. Incorporar verificación de correo antes de activar el tenant/usuario administrador.
3. Agregar control antiabuso (CAPTCHA o prueba equivalente) según el contexto de despliegue.
4. Evaluar flujo de invitación/onboarding administrado en lugar de autoaprovisionamiento inmediato.
5. Usar respuestas/estrategias que reduzcan enumeración de correos y RUC.
6. Registrar auditoría del alta de tenant (origen, timestamp, resultado).

## Criterios de aceptación

- El endpoint de alta de tenant tiene límite de frecuencia y pruebas.
- No se emite acceso operativo sin verificación definida.
- Existe trazabilidad de altas de tenant.
- La documentación de seguridad/onboarding describe el flujo elegido.

## Referencias

- `docs/01-requerimientos/requerimientos-funcionales.md` (`RF-001`)
- `docs/03-arquitectura/adr/adr-0002-multitenancy-por-asociacion.md`
- `backend/app/Http/Controllers/TenantController.php`
- `backend/app/Http/Requests/StoreTenantRequest.php`
- `backend/app/Notifications/VerifyTenantEmailNotification.php`
- `backend/config/services.php`
- `backend/tests/Feature/Security/TenantOnboardingControlsTest.php`

## Evidencia de mitigación

- **Sin acceso operativo inmediato**: `POST /api/tenants` crea el tenant y al primer `Jefe` con `email_verified_at = null`, **sin emitir token**, y envía `VerifyTenantEmailNotification` con URL firmada (`URL::temporarySignedRoute`, TTL 24h) hacia `GET /api/tenants/verify-email/{user}/{hash}`. `AuthController::login()` bloquea (`403`) cuentas sin correo verificado.
- **Antiabuso y anti-enumeración**: `throttle:tenant-signup` endurecido a 5 req/hora por IP (`AppServiceProvider`), soporte opcional de token de invitación `X-Onboarding-Token` (`TENANT_SIGNUP_INVITE_TOKEN` en `config/services.php`), y error genérico único en `StoreTenantRequest` ante colisión de RUC o correo (`registro`).
- **Trazabilidad**: logs `tenants.registered`, `tenants.email_verified`, `tenants.registration.conflict`, `tenants.registration.rejected_invite_token` y `auth.login.unverified`.
- **Verificación**: `docker compose exec -T app php artisan test tests/Feature/Security/` → 25 pruebas OK (220 aserciones); `pint --test` PASS (8 archivos).
