# Issue DK-03: Compose endurecido, red aislada, cierre de puertos y persistencia

## Metadatos

- **Estado:** Completado
- **Área:** Orquestación (`compose.yaml`, `.env.example`)
- **Depende de:** `DK-02`
- **Fuentes:** `docs/auditoria-docker/trabajo-autonomo/01-fase1-encabezados.md`, `02-fase-2-3.md` (Fase 3), `identificacion-validacion-cruzada.md` (§1, §2, §5, §6)

## Diagnóstico actual

- `docker-compose.yml` no declara `networks:` ni `env_file:`, hardcodea `POSTGRES_DB/USER/PASSWORD`, monta el código fuente por bind mount (`./backend:/var/www/html:z`), expone PostgreSQL al host (`ports: - "5433:5432"`), y carece de servicios `redis` y `worker`.

## Tareas técnicas

1. **Archivo declarativo `compose.yaml` (y `.env.example` en raíz):**
   - Declarar explícitamente bloques `services:`, `networks:` (red `bridge` interna privada), `volumes:` (`pgdata`, `redisdata`, opcionalmente volumen nombrado para `storage/app/comprobantes` si aplica) y `env_file:`.
   - Eliminar el bind mount de código fuente en los servicios `app` y `worker` del perfil endurecido.
   - Agregar servicios `redis` (`redis:7-alpine` con `--appendonly yes` y volumen nombrado `redisdata`) y `worker` (misma imagen multi-stage ejecutando `php artisan queue:work redis`).
2. **Cierre de puertos de datos:**
   - Eliminar por completo `ports:` en `db` (`5432`) y `redis` (`6379`).
   - Usar únicamente `expose:` (`5432` en `db`, `6379` en `redis`) dentro de la red `bridge` privada.
   - Mantener `ports:` únicamente en el punto de entrada HTTP de `app` (`8000:8000`).

## Criterios de aceptación

- Al clonar y copiar `.env.example` a `.env`, el stack levanta con `docker compose up -d --build` sin editar código fuente.
- Desde el host, `nc -zv localhost 5432` / `5433` y `nc -zv localhost 6379` fallan (conexión rechazada), mientras `app` y `worker` conectan a `db:5432` y `redis:6379`.
- Tras `docker compose down` y `docker compose up -d`, los registros de PostgreSQL y Redis permanecen intactos en sus volúmenes nombrados.
