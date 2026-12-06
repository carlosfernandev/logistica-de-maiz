# Issue: Token de sesión en `sessionStorage` sin defensas CSP

## Metadatos

- **Severidad:** Alta (P1)
- **Estado:** Mitigado
- **Área:** Frontend / Gestión de sesión + Cabeceras HTTP

## Contexto

La SPA guarda el token Bearer en `sessionStorage` y lo adjunta manualmente a cada request. No se observan cabeceras CSP ni una estrategia de endurecimiento del navegador en el repositorio.

## Evidencia

- `frontend/src/shared/api/httpClient.ts:24-45` — lee/escribe el token desde `sessionStorage` y lo envía como `Authorization: Bearer`.
- `frontend/src/app/AuthProvider.tsx:28-41` — persiste la sesión completa en `sessionStorage`.
- No se encontró configuración de CSP en `frontend/` (búsqueda por `Content-Security-Policy`/CSP sin resultados relevantes).

## Impacto

- Un XSS exitoso puede leer el token y exfiltrarlo.
- Como los tokens no expiran (ver issue 02), el impacto de robo se maximiza.
- La ausencia de CSP aumenta la superficie de ejecución de scripts no deseados.

## Remediación propuesta

1. Definir CSP estricta en el reverse proxy/hosting (mínimo `default-src 'self'`, restricciones de `script-src`, `connect-src`, `object-src`, `frame-ancestors`).
2. Agregar cabeceras de seguridad: `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Strict-Transport-Security` (en TLS).
3. Evaluar migración a cookies `HttpOnly; Secure; SameSite=Strict` + protección CSRF si el modelo de despliegue lo permite.
4. Mantener expiración corta y rotación de tokens mientras se use Bearer.
5. Revisar dependencias frontend en CI (`npm audit`/SCA).

## Criterios de aceptación

- La aplicación sirve CSP y cabeceras de seguridad verificables.
- El diseño de almacenamiento de token queda documentado con mitigaciones.
- Existe prueba/check automatizado de cabeceras en despliegue.

## Referencias

- `docs/01-requerimientos/requerimientos-no-funcionales.md` (`RNF-001`, `RNF-013`)
- `frontend/src/shared/api/httpClient.ts`
- `frontend/src/app/AuthProvider.tsx`
- `frontend/index.html`
- `frontend/vite.config.ts`
- `frontend/public/_headers`
- `backend/app/Http/Middleware/SecurityHeadersMiddleware.php`
- `backend/bootstrap/app.php`
- `backend/tests/Feature/Security/SecurityHeadersTest.php`

## Evidencia de mitigación

- **CSP y cabeceras de seguridad en backend (`SecurityHeadersMiddleware`, `bootstrap/app.php`)**: toda respuesta `/api/*` incluye `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Permissions-Policy` y `Strict-Transport-Security` bajo HTTPS.
- **CSP y cabeceras en frontend (`index.html`, `vite.config.ts`, `public/_headers`)**: CSP estricta (`default-src 'self'`, `script-src 'self'`, `object-src 'none'`, `base-uri 'self'`) en meta tag y cabeceras HTTP para dev/preview/hosting estático.
- **Mitigaciones sobre `sessionStorage` (`AuthProvider.tsx`, `httpClient.ts`)**: mientras el MVP usa Bearer stateless (según `ADR-0001`), el cliente valida `expires_at` localmente antes de enviar requests y rota automáticamente el token vía `POST /api/auth/refresh` cuando restan < 15 min. (Si en v2 se adopta mismo dominio/proxy reverso, se evaluará migrar a cookies `HttpOnly; Secure; SameSite=Strict` + CSRF).
- **Verificación**: `tests/Feature/Security/` → 31 pruebas OK (269 aserciones); `frontend` `format`, `lint`, `typecheck` y `build` OK.
