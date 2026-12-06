# Issue: Ciclo de vida de usuarios incompleto (sin desactivación, reset ni revocación)

## Metadatos

- **Severidad:** Alta (P1)
- **Estado:** Mitigado
- **Área:** Backend / Gestión de usuarios y sesiones + Frontend Admin

## Contexto

El sistema permite crear usuarios y autenticarlos, pero no contempla operaciones básicas de administración del ciclo de vida: cambio de contraseña, restablecimiento, desactivación, reactivación, listado o revocación de sesiones.

## Evidencia

- `backend/routes/api.php:28-31` — solo existen `POST /api/users` y `GET /api/conductores`.
- `backend/app/Http/Controllers/UserController.php` — no hay acciones de actualización, baja, bloqueo ni revocación.
- `backend/database/migrations/0001_01_01_000000_create_users_table.php` — no existe campo de estado (`activo`/`deshabilitado`).
- Existe `password_reset_tokens` en migración, pero no hay endpoints/controladores de restablecimiento.
- `backend/app/Http/Controllers/AuthController.php:46` — el logout revoca solo el token actual.

## Impacto

- Un usuario que deja la organización no puede deshabilitarse por API.
- No hay respuesta operativa ante compromiso de cuenta (forzar cambio de contraseña y cerrar sesiones).
- La administración delegada en `Admin` no tiene controles de continuidad operativa.
- Aumenta el riesgo de acceso persistente no deseado.

## Remediación propuesta

1. Agregar estado de usuario (`activo`/`inactivo`) y validar en autenticación.
2. Implementar endpoints administrativos para listar, actualizar rol/estado y desactivar usuarios del tenant.
3. Implementar cambio de contraseña autenticado y flujo de restablecimiento controlado.
4. Al desactivar usuario o cambiar contraseña, revocar todos los tokens Sanctum del usuario.
5. Registrar auditoría de altas, bajas, cambios de rol y revocaciones.
6. Definir política de contraseñas más robusta (longitud mínima recomendada >= 12, validación contra contraseñas comprometidas cuando aplique).

## Criterios de aceptación

- Un usuario inactivo no puede iniciar sesión ni usar tokens previamente emitidos.
- Un administrador autorizado puede desactivar/reactivar usuarios de su tenant.
- El cambio/reset de contraseña invalida sesiones previas.
- Existen pruebas de integración para desactivación y revocación.

## Referencias

- `docs/01-requerimientos/requerimientos-funcionales.md` (`RF-002`, `RF-003`)
- `docs/01-requerimientos/requerimientos-no-funcionales.md` (`RNF-001`, `RNF-007`)
- `backend/routes/api.php`
- `backend/app/Http/Controllers/UserController.php`
- `backend/app/Http/Controllers/PasswordController.php`
- `backend/tests/Feature/Security/UserLifecycleTest.php`
- `frontend/src/features/administracion/pages/AdministracionPage.tsx`

## Evidencia de mitigación

- **Estado de usuario (`activo`)**: migración `2026_12_06_000021_add_activo_to_users_table.php`; `AuthController::login()` y `ResolveTenantMiddleware` bloquean (`403`) cuentas inactivas incluso si conservan un token previo.
- **CRUD administrativo (`UserController`, `UpdateUserRequest`, `role:Admin`)**: `GET /api/users`, `POST /api/users`, `PATCH /api/users/{user}` y `POST /api/users/{user}/revoke-sessions` acotados a roles operativos (`Recolector`, `Conductor`) dentro del tenant; desactivar o cambiar rol revoca automáticamente todos los tokens del usuario y registra auditoría (`users.created`, `users.updated`, `users.sessions_revoked`).
- **Contraseñas (`PasswordController`, `PUT /api/auth/password`, `POST /api/auth/forgot-password`, `POST /api/auth/reset-password`)**: política `Password::min(12)->letters()->numbers()`, revocación global de tokens tras cambio/restablecimiento y respuesta genérica anti-enumeración en `forgot-password`.
- **Frontend (`AdministracionPage`)**: sección `Administración` (`/administracion`) en el sidebar para `Admin` con alta, cambio de rol operativo, activación/desactivación y revocación de sesiones.
- **Verificación**: `tests/Feature/Security/` → 30 pruebas OK (258 aserciones); `pint --test` PASS (13 archivos); `frontend` `format`, `lint`, `typecheck` y `build` OK.
