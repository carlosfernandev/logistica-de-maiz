# Issue: Login sin rate limiting ni bloqueo por intentos fallidos

## Metadatos

- **Severidad:** Crítica (P0)
- **Estado:** Mitigado
- **Área:** Backend / Autenticación
- **Requerimiento afectado:** `RNF-002` (bloqueo tras 5 intentos fallidos en 10 minutos)

## Contexto

El endpoint de inicio de sesión acepta intentos ilimitados. No existe limitación por IP, por cuenta ni mecanismo de bloqueo temporal. Además, el grupo de middleware `api` no tiene `throttle` configurado.

## Evidencia

- `backend/routes/api.php:21` — `POST /api/login` se expone sin middleware `throttle`.
- `backend/app/Http/Controllers/AuthController.php:18-39` — valida credenciales y responde `401`, pero no registra intentos fallidos ni aplica bloqueo.
- `backend/bootstrap/app.php:25-34` — no se configura `throttleApi()` ni limitadores personalizados.
- `config/auth.php` conserva `throttle` de reset de contraseña (60 s), pero no existe control equivalente para login API.

Verificación observada:

```bash
docker compose exec -T app php artisan route:list --path=api -v
```

El grupo `api` solo muestra `SubstituteBindings`; no aparece `throttle`.

## Impacto

- Permite fuerza bruta y *credential stuffing* contra cuentas de cualquier tenant.
- Facilita enumeración indirecta por comportamiento si en el futuro cambian los mensajes/tiempos.
- Incumple `RNF-002`, que hoy no tiene implementación ni prueba asociada.

## Remediación propuesta

1. Definir un `RateLimiter` para login (clave compuesta por IP + email normalizado).
2. Aplicar `throttle` a `POST /api/login` y, como mínimo, a `POST /api/tenants`.
3. Implementar bloqueo temporal tras 5 intentos fallidos en 10 minutos (por cuenta y/o por huella de origen).
4. Registrar eventos de autenticación fallida/exitosa para auditoría.
5. Responder con mensaje genérico y código consistente (`401` o `429` según diseño), sin revelar si el correo existe.

## Criterios de aceptación

- El intento 6 dentro de la ventana configurada recibe `429` (o el código definido por el diseño) y no emite token.
- Tras la ventana de bloqueo, un intento válido vuelve a funcionar.
- Existe prueba de integración que cubre el límite/bloqueo.
- `RNF-002` queda verificable por prueba automatizada.

## Referencias

- `docs/01-requerimientos/requerimientos-no-funcionales.md` (`RNF-002`)
- `backend/routes/api.php`
- `backend/app/Http/Controllers/AuthController.php`
- `backend/bootstrap/app.php`
- `backend/app/Providers/AppServiceProvider.php`
- `backend/tests/Feature/Security/LoginRateLimitTest.php`

## Evidencia de mitigación

- `AppServiceProvider`: `RateLimiter::for('login', ...)` (20/min por IP) y `RateLimiter::for('tenant-signup', ...)` (10/hora por IP).
- `routes/api.php`: `throttle:login` en `POST /api/login` y `throttle:tenant-signup` en `POST /api/tenants`.
- `AuthController::login`: bloqueo temporal tras 5 intentos fallidos en 10 minutos (600 s) por cuenta e IP+email normalizado, respuesta `429` con cabecera `Retry-After` y mensaje genérico, limpieza de contadores en login exitoso y logging estructurado (`auth.login.failed`, `auth.login.blocked`, `auth.login.succeeded`).
- Verificación: `docker compose exec -T app php artisan test --filter=LoginRateLimitTest` → 6 pruebas OK (56 aserciones).
