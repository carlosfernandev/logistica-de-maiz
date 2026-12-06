# Issue: Escalada de privilegios — Admin puede crear usuarios con rol Jefe

## Metadatos

- **Severidad:** Crítica (P0)
- **Estado:** Mitigado
- **Área:** Backend / Autorización y gobernanza de roles

## Contexto

El endpoint de creación de usuarios permite al rol `Admin` asignar cualquier rol válido, incluido `Jefe`, y definir la contraseña inicial. Esto permite que un `Admin` cree una cuenta `Jefe` bajo su control y obtenga capacidades financieras reservadas.

## Evidencia

- `backend/routes/api.php:28-29` — `POST /api/users` protegido por `role:Admin`.
- `backend/app/Http/Requests/StoreUserRequest.php:12-26` — autoriza rol `Admin` y acepta `rol` en `['Jefe', 'Recolector', 'Conductor', 'Admin']`.
- `backend/app/Http/Controllers/UserController.php:28-40` — crea el usuario con los datos validados y fuerza `tenant_id` del caller.
- `backend/app/Providers/AppServiceProvider.php:28-30` — gates financieros (`confirm-price`, `manage-finances`) reservados a `Jefe`.
- `backend/routes/api.php:52-53` — confirmación de precio usa `can:confirm-price`.

## Impacto

- Escalada de privilegios horizontal/vertical dentro del tenant.
- Permite eludir la separación de deberes: el `Admin` puede ejecutar o habilitar acciones financieras de `Jefe`.
- Contradice la regla de negocio de gobernanza (`RF-003`, `RF-022`, `PA-08`) y la política definida en `AGENTS.md`.

## Remediación propuesta

1. Restringir la creación de usuarios por `Admin` a roles operativos (`Recolector`, `Conductor`) o al conjunto definido por política.
2. Impedir que `Admin` cree otros `Admin` o `Jefe` salvo flujo explícito de propietario/alta controlada.
3. Separar “administración técnica” de “autoridad financiera”.
4. Usar invitación con activación por el propio usuario (la contraseña no debe ser conocida por el creador).
5. Agregar auditoría de creación/cambio de rol y prueba negativa de escalada.

## Criterios de aceptación

- Un `Admin` recibe `403`/`422` (según diseño) al intentar crear `Jefe` o `Admin`.
- Solo el flujo autorizado puede crear/asignar `Jefe`.
- Existen pruebas de integración que intentan la escalada y la bloquean.
- La matriz de roles documenta claramente quién puede crear cada rol.

## Referencias

- `docs/01-requerimientos/requerimientos-funcionales.md` (`RF-002`, `RF-003`, `RF-022`)
- `AGENTS.md` (regla de gobernanza financiera)
- `backend/app/Http/Requests/StoreUserRequest.php`
- `backend/app/Http/Controllers/UserController.php`
- `backend/tests/Feature/Security/PrivilegeEscalationTest.php`

## Evidencia de mitigación

- **Matriz de creación de roles**:
  - `POST /api/tenants` (registro público de asociación): crea exclusivamente el primer `Jefe` del nuevo tenant.
  - `POST /api/users` (solo `Admin` vía `role:Admin` + `StoreUserRequest`): restringido únicamente a roles operativos `['Recolector', 'Conductor']`; cualquier intento de crear `Jefe` o `Admin` devuelve `422` (validación) y `UserController::store` aplica defensa en profundidad (`403` si el rol no es operativo) + auditoría (`users.created`).
- **Verificación**: `docker compose exec -T app php artisan test tests/Feature/Security/` → 17 pruebas OK (181 aserciones); `pint --test` PASS.
