# Issue DK-04: Healthchecks, arranque ordenado, resiliencia y validación E2E

## Metadatos

- **Estado:** Completado
- **Área:** Orquestación y Operación (`compose.yaml`, `backend/`)
- **Depende de:** `DK-03`
- **Fuentes:** `docs/auditoria-docker/trabajo-autonomo/03-fase-4-5.md` (Fase 4 y 5), `identificacion-validacion-cruzada.md` (§7, §8, §9)

## Diagnóstico actual

- Solo `db` tiene `healthcheck` (`pg_isready`) y `restart: unless-stopped`.
- `app` carece de `healthcheck`, `restart: unless-stopped` y script/entrypoint de arranque limpio; no existen `redis` ni `worker` con sondas de salud ni `depends_on: condition: service_healthy`.

## Tareas técnicas

1. **Sondas `healthcheck`:**
   - `db`: `pg_isready -U $${POSTGRES_USER} -d $${POSTGRES_DB}`.
   - `redis`: `redis-cli ping` (validando `PONG`).
   - `app`: verificar `GET /up` (por ejemplo con `php -r "exit(@file_get_contents('http://127.0.0.1:8000/up') === false ? 1 : 0);"` o `wget`/`curl` si está disponible sin inflar la imagen).
2. **Arranque ordenado y resiliencia:**
   - `app` y `worker` con `depends_on` hacia `db` y `redis` usando `condition: service_healthy`.
   - `restart: unless-stopped` en `db`, `redis`, `app` y `worker`.
3. **Verificación E2E y resiliencia:**
   - `docker compose ps` mostrando `db`, `redis` y `app` en estado `healthy`.
   - Simular caída (`docker kill` o `docker compose stop` / `restart`) y confirmar recuperación automática.
   - Ejecutar flujo E2E autenticado con Sanctum + Tenant (`POST /api/pedidos`, `PUT /api/pedidos/{id}/estado`), verificar procesamiento automático del job en `worker` (`docker compose logs -f worker`) y estabilidad de `docker compose stats`.

## Criterios de aceptación

- `docker compose ps` muestra `healthy` en `db`, `redis` y `app`, sin puertos de BD/Redis publicados al host.
- `worker` procesa automáticamente el job de comprobante PDF en cola Redis al pasar un pedido a `Enviado`.
- Todos los ítems técnicos (1 al 9) de `docs/auditoria-docker/identificacion-validacion-cruzada.md` quedan cumplidos y verificables.
