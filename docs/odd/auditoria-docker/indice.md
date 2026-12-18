# Índice — Endurecimiento y Orquestación Segura con Docker Compose (`auditoria-docker`)

## Propósito

Este índice ordena los issues derivados de [`docs/auditoria-docker/`](../../auditoria-docker/identificacion-validacion-cruzada.md) (Fases 1 a 4 de la guía de trabajo autónomo) para migrar el backend Laravel + PostgreSQL a una arquitectura endurecida con Redis, Queue Worker, multi-stage build `non-root`, red aislada sin puertos de BD/Redis expuestos y healthchecks con resiliencia.

## Regla de trabajo

- Trabajar **un issue por vez** en el orden de la tabla para evitar retrabajo entre `Dockerfile`, `compose.yaml` y `.env.example`.
- No exponer credenciales reales ni archivos `.env` en el repositorio; mantener `.env.example` completo y reproducible.
- Verificar cada criterio de [`identificacion-validacion-cruzada.md`](../../auditoria-docker/identificacion-validacion-cruzada.md) con comandos reproducibles (`docker compose ps`, `whoami`/`id`, prueba de cierre de puertos y flujo E2E).

## Orden de ejecución

| Orden | Issue | Objetivo | Depende de |
|---:|---|---|---|
| 1 | [`DK-01-redis-y-worker-en-laravel.md`](issues/DK-01-redis-y-worker-en-laravel.md) | Integrar Redis para caché/colas en Laravel y preparar `.env.example` y worker. | Ninguna |
| 2 | [`DK-02-dockerfile-multistage-y-non-root.md`](issues/DK-02-dockerfile-multistage-y-non-root.md) | Migrar `backend/Dockerfile` a multi-stage (`builder`/`runtime`) con Redis, `.dockerignore` y usuario `non-root`. | `DK-01` |
| 3 | [`DK-03-compose-red-aislada-puertos-persistencia.md`](issues/DK-03-compose-red-aislada-puertos-persistencia.md) | Declarar `compose.yaml` endurecido: `env_file`, red `bridge`, volúmenes nombrados, sin bind mount de código ni `ports:` en BD/Redis. | `DK-02` |
| 4 | [`DK-04-healthchecks-arranque-resiliencia.md`](issues/DK-04-healthchecks-arranque-resiliencia.md) | Configurar `healthcheck` (`db`, `redis`, `app`), `depends_on: service_healthy`, `restart: unless-stopped` y verificación E2E. | `DK-03` |

## Checklist de ejecución

- [x] `DK-01` — [DK-01-redis-y-worker-en-laravel.md](issues/DK-01-redis-y-worker-en-laravel.md)
- [ ] `DK-02` — [DK-02-dockerfile-multistage-y-non-root.md](issues/DK-02-dockerfile-multistage-y-non-root.md)
- [ ] `DK-03` — [DK-03-compose-red-aislada-puertos-persistencia.md](issues/DK-03-compose-red-aislada-puertos-persistencia.md)
- [ ] `DK-04` — [DK-04-healthchecks-arranque-resiliencia.md](issues/DK-04-healthchecks-arranque-resiliencia.md)

## Siguiente paso

1. Tomar [`issues/DK-02-dockerfile-multistage-y-non-root.md`](issues/DK-02-dockerfile-multistage-y-non-root.md).
2. Crear `backend/.dockerignore` y migrar `backend/Dockerfile` a multi-stage (`builder`/`runtime`) con extensión `phpredis`, `composer install --no-dev --optimize-autoloader` y usuario `appuser` (`non-root`).
3. Verificar tamaño de imagen, `whoami`/`id` y permisos en `storage/` y `bootstrap/cache/`.
