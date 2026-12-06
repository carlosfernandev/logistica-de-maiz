# Índice — Corrección de vulnerabilidades (MVP)

## Propósito

Este índice ordena los issues de `docs/odd/fix-vulnerabilidades/` para que el trabajo se ejecute de forma segura, incremental y verificable. Cada issue es independiente en su archivo, pero el orden de abajo reduce riesgo de regresión y evita rehacer cambios.

## Regla de trabajo

- Leer primero `AGENTS.md`, `.agents/STATE.md` y el issue objetivo antes de tocar código.
- Trabajar **un issue por vez**; no mezclar remediaciones sin prueba asociada.
- Todo endpoint nuevo o modificado debe mantener aislamiento por `tenant_id` (`RNF-001`) y respuestas JSON consistentes (`RNF-013`).
- No cerrar un issue sin evidencia de verificación (prueba automatizada o comando reproducible).

## Orden recomendado

| Orden | Prioridad | Issue | Objetivo | Depende de |
|---:|:---:|---|---|---|
| 1 | P0 | [`autenticacion-sesion/01-login-sin-rate-limit-ni-bloqueo.md`](autenticacion-sesion/01-login-sin-rate-limit-ni-bloqueo.md) | Frenar fuerza bruta y cumplir `RNF-002`. | Ninguna |
| 2 | P0 | [`autenticacion-sesion/02-tokens-sin-expiracion-ni-rotacion.md`](autenticacion-sesion/02-tokens-sin-expiracion-ni-rotacion.md) | Limitar vida útil del token, permitir rotación y revocación. | 1 (recomendado) |
| 3 | P0 | [`autorizacion-privilegios/02-escrituras-sin-control-de-rol.md`](autorizacion-privilegios/02-escrituras-sin-control-de-rol.md) | Aplicar mínimo privilegio en endpoints de escritura. | Ninguna |
| 4 | P0 | [`autorizacion-privilegios/01-escalada-admin-a-jefe.md`](autorizacion-privilegios/01-escalada-admin-a-jefe.md) | Impedir que `Admin` cree/asigne `Jefe` fuera de política. | 3 (recomendado) |
| 5 | P1 | [`multitenancy/01-global-scope-fail-open.md`](multitenancy/01-global-scope-fail-open.md) | Hacer el aislamiento *fail-closed* ante contexto ausente. | Ninguna; ejecutar con cuidado por impacto transversal |
| 6 | P1 | [`autenticacion-sesion/04-registro-publico-tenants-sin-controles.md`](autenticacion-sesion/04-registro-publico-tenants-sin-controles.md) | Endurecer alta pública de tenant contra abuso/enumeración. | 1 |
| 7 | P1 | [`autenticacion-sesion/03-ciclo-vida-usuarios-ausente.md`](autenticacion-sesion/03-ciclo-vida-usuarios-ausente.md) | Desactivar/resetear usuarios y revocar sesiones. | 2, 4 |
| 8 | P1 | [`autenticacion-sesion/05-token-en-sessionstorage-sin-csp.md`](autenticacion-sesion/05-token-en-sessionstorage-sin-csp.md) | Reducir impacto de XSS/robo de token con CSP y política de sesión. | 2 |
| 9 | P1 | [`autenticacion-sesion/06-auditoria-de-seguridad-ausente.md`](autenticacion-sesion/06-auditoria-de-seguridad-ausente.md) | Registrar eventos de seguridad y cambios sensibles. | 1, 2, 4 |

## Mapa por carpeta

### `autenticacion-sesion/`

- [01-login-sin-rate-limit-ni-bloqueo.md](autenticacion-sesion/01-login-sin-rate-limit-ni-bloqueo.md): throttling/bloqueo de login (`RNF-002`).
- [02-tokens-sin-expiracion-ni-rotacion.md](autenticacion-sesion/02-tokens-sin-expiracion-ni-rotacion.md): expiración, rotación y revocación de tokens Sanctum.
- [03-ciclo-vida-usuarios-ausente.md](autenticacion-sesion/03-ciclo-vida-usuarios-ausente.md): desactivación, reset de contraseña y cierre de sesiones.
- [04-registro-publico-tenants-sin-controles.md](autenticacion-sesion/04-registro-publico-tenants-sin-controles.md): controles antiabuso en `POST /api/tenants`.
- [05-token-en-sessionstorage-sin-csp.md](autenticacion-sesion/05-token-en-sessionstorage-sin-csp.md): endurecimiento de almacenamiento de token y cabeceras.
- [06-auditoria-de-seguridad-ausente.md](autenticacion-sesion/06-auditoria-de-seguridad-ausente.md): trazabilidad de eventos de seguridad.

### `autorizacion-privilegios/`

- [01-escalada-admin-a-jefe.md](autorizacion-privilegios/01-escalada-admin-a-jefe.md): restringe creación/asignación de roles privilegiados.
- [02-escrituras-sin-control-de-rol.md](autorizacion-privilegios/02-escrituras-sin-control-de-rol.md): protege escrituras y lecturas sensibles por rol/policy.

### `multitenancy/`

- [01-global-scope-fail-open.md](multitenancy/01-global-scope-fail-open.md): evita consultas tenant-scoped sin contexto.

## Criterio de cierre global

Se considera mitigado el bloque P0 cuando:

- login tiene límite/bloqueo probado (`RNF-002`);
- tokens expiran y pueden revocarse/rotarse;
- toda escritura sensible exige rol/policy explícito;
- un `Admin` no puede escalar a `Jefe`;
- las pruebas de aislamiento entre tenants siguen pasando.

## Checklist de ejecución

- [x] P0 — [01-login-sin-rate-limit-ni-bloqueo.md](autenticacion-sesion/01-login-sin-rate-limit-ni-bloqueo.md)
- [x] P0 — [02-tokens-sin-expiracion-ni-rotacion.md](autenticacion-sesion/02-tokens-sin-expiracion-ni-rotacion.md)
- [x] P0 — [02-escrituras-sin-control-de-rol.md](autorizacion-privilegios/02-escrituras-sin-control-de-rol.md)
- [x] P0 — [01-escalada-admin-a-jefe.md](autorizacion-privilegios/01-escalada-admin-a-jefe.md)
- [x] P1 — [01-global-scope-fail-open.md](multitenancy/01-global-scope-fail-open.md)
- [x] P1 — [04-registro-publico-tenants-sin-controles.md](autenticacion-sesion/04-registro-publico-tenants-sin-controles.md)
- [ ] P1 — [03-ciclo-vida-usuarios-ausente.md](autenticacion-sesion/03-ciclo-vida-usuarios-ausente.md)
- [ ] P1 — [05-token-en-sessionstorage-sin-csp.md](autenticacion-sesion/05-token-en-sessionstorage-sin-csp.md)
- [ ] P1 — [06-auditoria-de-seguridad-ausente.md](autenticacion-sesion/06-auditoria-de-seguridad-ausente.md)

## Siguiente paso

1. Tomar [`autenticacion-sesion/03-ciclo-vida-usuarios-ausente.md`](autenticacion-sesion/03-ciclo-vida-usuarios-ausente.md).
2. Implementar estado `activo`/inactivo, CRUD administrativo de usuarios operativos (listado, edición de rol operativo, desactivación/reactivación) con revocación de tokens y cambio/reset de contraseña, más la sección de administración en el sidebar del frontend.
3. Implementar pruebas de integración para ciclo de vida, revocación y aislamiento entre tenants.
4. Registrar evidencia de verificación y marcar el séptimo ítem como completado en este checklist antes de pasar al siguiente.
