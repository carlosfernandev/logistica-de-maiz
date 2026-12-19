# Issue DK-02: Dockerfile multi-stage optimizado sin usuario root

## Metadatos

- **Estado:** Completado
- **Área:** Contenedores (`backend/Dockerfile`, `backend/.dockerignore`)
- **Depende de:** `DK-01`
- **Fuentes:** `docs/auditoria-docker/trabajo-autonomo/02-fase-2-3.md` (Fase 2), `identificacion-validacion-cruzada.md` (§3, §4)

## Diagnóstico actual

- `backend/Dockerfile` usa una sola etapa (`php:8.4-cli-alpine`), incluye `git` y `composer` en la imagen final, no instala `phpredis`, no copia el código ni ejecuta `composer install --no-dev --optimize-autoloader`, no tiene `.dockerignore` y ejecuta como `root`.

## Tareas técnicas

1. **Crear `backend/.dockerignore`:**
   - Excluir `.env`, `.git`, `vendor/`, `node_modules/`, `tests/`, `storage/logs/*`, `storage/framework/cache/*`, `storage/framework/sessions/*`, `storage/framework/views/*`.
2. **Refactorizar `backend/Dockerfile` en multi-stage (`builder` + `runtime`):**
   - **Etapa `builder`:** instalar dependencias de compilación (`$PHPIZE_DEPS`, `libpq-dev`, `icu-dev`, `libzip-dev`, `oniguruma-dev`), compilar `pdo_pgsql`, `intl`, `zip`, `opcache` y extensión `redis` (`pecl install redis`), copiar código fuente y ejecutar `composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader`.
   - **Etapa `runtime`:** imagen limpia `php:8.4-cli-alpine` (sin `git`, `composer` ni `$PHPIZE_DEPS`), copiar únicamente librerías runtime (`libpq`, `icu-libs`, `libzip`, `oniguruma`), extensiones PHP compiladas, `vendor/` y código ejecutable desde `builder`.
3. **Usuario `non-root`:**
   - Crear grupo y usuario del sistema (`appgroup` / `appuser`).
   - Asignar propiedad/permisos mínimos únicamente a `storage/` y `bootstrap/cache/`.
   - Declarar `USER appuser` antes de `CMD` / `ENTRYPOINT`.

## Criterios de aceptación

- `docker compose build` genera la imagen multi-stage sin herramientas de desarrollo (`git`/`composer` ausentes en runtime) y con tamaño reducido.
- `docker compose exec -T app whoami` y `docker compose exec -T worker whoami` devuelven `appuser` (no `root`), e `id` confirma UID/GID no privilegiado.
- Laravel puede escribir logs, caché y comprobantes PDF en `storage/` y `bootstrap/cache/`.
