# Issue: Tokens Sanctum sin expiración, refresh ni revocación global

## Metadatos

- **Severidad:** Crítica (P0)
- **Estado:** Mitigado
- **Área:** Backend / Autenticación y sesión

## Contexto

El backend emite tokens personales de Sanctum sin expiración explícita y sin mecanismo de rotación. El cierre de sesión revoca solo el token actual. No existe configuración publicada de Sanctum en el proyecto.

## Evidencia

- `backend/app/Http/Controllers/AuthController.php:32` — `createToken('api')` sin expiración ni *abilities*.
- `backend/app/Http/Controllers/AuthController.php:46` — `logout` elimina únicamente `$request->user()->currentAccessToken()`.
- `backend/config/` — no existe `sanctum.php`; se usa el valor por defecto del proveedor (`expiration => null`).
- `frontend/src/shared/api/httpClient.ts:26-31` y `frontend/src/app/AuthProvider.tsx:39-41` — el token se persiste en `sessionStorage` y se reutiliza hasta logout/401.

## Impacto

- Un token robado o filtrado mantiene acceso indefinido.
- No hay forma de forzar cierre de sesión en todos los dispositivos.
- No hay rotación de credenciales de sesión ni separación por capacidades (*abilities*).
- Aumenta el impacto de un XSS, fuga de logs o robo de dispositivo.

## Remediación propuesta

1. Publicar `config/sanctum.php` y definir `expiration` corta (por ejemplo 60–120 minutos, según política).
2. Emitir tokens con expiración explícita y *abilities* mínimas por rol/flujo.
3. Implementar rotación de token (endpoint de refresh o reemisión controlada) con revocación del token anterior.
4. Agregar revocación global por usuario (`$user->tokens()->delete()`) para cambio de contraseña, desactivación o incidente.
5. Evaluar `SANCTUM_TOKEN_PREFIX` para facilitar detección de secretos.
6. Documentar la política de sesión (TTL, refresh, logout global).

## Criterios de aceptación

- Los tokens nuevos tienen expiración efectiva y son rechazados al vencer.
- Existe flujo de renovación/rotación documentado y probado.
- Un usuario puede cerrar sesión en todos los dispositivos.
- Las pruebas de autenticación cubren expiración y revocación.

## Referencias

- `docs/01-requerimientos/requerimientos-no-funcionales.md` (`RNF-001`, `RNF-013`)
- `backend/config/sanctum.php`
- `backend/app/Support/TokenPolicy.php`
- `backend/app/Http/Controllers/AuthController.php`
- `backend/app/Http/Controllers/TenantController.php`
- `backend/routes/api.php`
- `backend/tests/Feature/Security/TokenLifecycleTest.php`

## Evidencia de mitigación

- **Política de sesión (`config/sanctum.php`, `TokenPolicy`)**: expiración por defecto de 120 minutos (`SANCTUM_TOKEN_EXPIRATION`), prefijo `maiz_` (`SANCTUM_TOKEN_PREFIX`) y *abilities* mínimas por rol (`Jefe`, `Admin`, `Recolector`, `Conductor`) con `expires_at` explícito en `login`, `tenants` y `refresh`.
- **Rotación y revocación (`AuthController`, `routes/api.php`)**: `POST /api/auth/refresh` revoca el token actual y emite uno nuevo dentro de `DB::transaction()`; `POST /api/logout-all` revoca todos los tokens del usuario autenticado; ambos eventos se registran en logs (`auth.token.rotated`, `auth.logout_all`).
- **Verificación**: `docker compose exec -T app php artisan test tests/Feature/Security/` → 10 pruebas OK (90 aserciones); `pint --test` PASS.
