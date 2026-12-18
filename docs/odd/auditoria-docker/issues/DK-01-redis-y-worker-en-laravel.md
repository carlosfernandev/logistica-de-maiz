# Issue DK-01: Integración de Redis para caché/colas y preparación del Queue Worker

## Metadatos

- **Estado:** Completado
- **Área:** Backend / Infraestructura (`backend/.env.example`, `config/database.php`, `config/queue.php`)
- **Fuentes:** `docs/auditoria-docker/trabajo-autonomo/01-fase1-encabezados.md`, `03-fase-4-5.md`

## Diagnóstico actual

- `backend/.env.example` configura `CACHE_STORE=database` y `QUEUE_CONNECTION=database` con `REDIS_HOST=127.0.0.1`.
- El `Dockerfile` actual (`php:8.4-cli-alpine`) no instala la extensión `phpredis` ni existe cliente `predis/predis` declarado en `composer.json`.
- No existe servicio `worker` ejecutando `php artisan queue:work` en segundo plano para los jobs de comprobantes PDF (`GenerarComprobantePedidoJob`).

## Tareas técnicas

1. Definir el driver Redis en Laravel (`phpredis` compilado en `DK-02` o `predis/predis` como respaldo) y alinear `backend/.env.example` y un `.env.docker.example` (o `.env.example` raíz) para que:
   - `DB_HOST=db`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` queden externalizados.
   - `REDIS_HOST=redis`, `REDIS_PORT=6379`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`.
2. Verificar que `GenerarComprobantePedidoJob` y el `RateLimiter` de login operan correctamente usando `redis` sin perder compatibilidad con `phpunit.xml` (`CACHE_STORE=array`, `QUEUE_CONNECTION=database` o `sync`/`redis` en pruebas).
3. Preparar el comando del Queue Worker (`php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600`) para su ejecución dedicada en contenedor.

## Criterios de aceptación

- `backend/.env.example` (y el `.env.example` consumido por `compose.yaml`) no contienen secretos reales y declaran variables completas para App, PostgreSQL y Redis.
- La configuración de Laravel apunta por DNS interno a `db` y `redis`.
- Las pruebas existentes (`php artisan test`) siguen pasando sin regresiones.
