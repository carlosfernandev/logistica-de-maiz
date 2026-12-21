# Informe Técnico: Endurecimiento y Orquestación Segura de Backend Laravel con Docker Compose

- **Asignatura:** Framework Programación Web
- **Curso:** 7/1 Séptimo semestre
- **Proyecto:** Sistema de Gestión de Acopio y Logística de Maíz (`Laravel 13 API + PostgreSQL 16 + Redis + React SPA`)

---

## 1. Ficha de Identificación y Validación Cruzada

| Campo                                                                    | Dato registrado                                        |
| :----------------------------------------------------------------------- | :----------------------------------------------------- |
| **Autor del proyecto / informe**                                         | Carlos Fernando Patiño García                          |
| **URL del repositorio propio**                                           | `https://github.com/carlosfernandev/logistica-de-maiz` |
| **Revisor asignado (quien desplegó mi proyecto en máquina ajena)**       | [Pendiente de asignación]                              |
| **Estudiante verificado (a quien le realicé el despliegue y auditoría)** | [Pendiente de asignación]                              |
| **URL del repositorio verificado**                                       | [Pendiente de asignación]                              |
| **Entorno de despliegue limpio**                                         | [Completar al ejecutar Fase 5]                         |

---

## 2. Fase 1: Auditoría, Secretos, Red Aislada y Redis (`DK-01` y `DK-03`)

### 2.1 Diagnóstico inicial (vulnerabilidades detectadas)

1. **Credenciales en orquestación:** `docker-compose.yml` hardcodeaba `POSTGRES_DB/USER/PASSWORD=secret` sin `env_file:`, y `backend/.env.example` exponía `DB_PASSWORD=secret`.
2. **Base de datos expuesta al host:** `db` publicaba `ports: - "5433:5432"`.
3. **Bind mount de código fuente:** `app` montaba `./backend:/var/www/html:z` directamente en lugar de empaquetar código en la imagen.
4. **Sin Redis ni Queue Worker:** `CACHE_STORE` y `QUEUE_CONNECTION` usaban `database`, sin servicio `redis` ni contenedor `worker`.
5. **Imagen única como `root`:** `backend/Dockerfile` incluía `git` y `composer`, sin `.dockerignore`, sin `phpredis` ni `USER` no privilegiado.
6. **Sin red privada ni healthchecks completos:** faltaban `networks:` (`bridge`) y sondas en `app` y `redis`.

### 2.2 Remediación y evidencia resumida

- Se creó `.env.example` raíz (sin secretos reales), se actualizó `.gitignore` (`.env`, `.env.*`, `!.env.example`, `.atl/`, `*.log`) y se migró `backend/.env.example` a `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `REDIS_HOST=redis`.
- Se activó `'after_commit' => true` en `backend/config/queue.php` (`connections.redis`) y se agregó `tests/Unit/RedisConfigTest.php`.
- Se reemplazó `docker-compose.yml` por `compose.yaml` con `networks: backend_net` (`driver: bridge`), `env_file: [.env]` y volúmenes nombrados (`pgdata`, `redisdata`, `app_storage`), eliminando el bind mount de código.

```text
docker compose exec -T app php artisan test tests/Unit/RedisConfigTest.php tests/Feature/Security/
Tests: 36 passed (305 assertions) — Duration: 3.25s
```

---

## 3. Fase 2: Multi-Stage Build sin Usuario `root` (`DK-02`)

### 3.1 Remediación aplicada

- **`backend/.dockerignore`:** excluye `.env`, `.git`, `vendor/`, `tests/`, cachés y logs (contexto de build reducido a `886.1 kB`).
- **`backend/Dockerfile`:** etapa `builder` (compila `pdo_pgsql`, `intl`, `zip`, `opcache` y `redis` vía `pecl`, ejecuta `composer install --no-dev --optimize-autoloader` y `dump-autoload --classmap-authoritative`) + etapa `runtime` (`php:8.4-cli-alpine` sin `git`, `composer` ni headers `-dev`).
- **Usuario no privilegiado:** `appgroup` / `appuser` (`uid 10001`), permisos mínimos únicamente sobre `storage/` y `bootstrap/cache/`, y `USER appuser`.

### 3.2 Evidencia resumida

```text
$ docker compose build app
✔ Image logistica-de-maiz-app Built (5310 classes autoloaded, runtime OK: 31.1 MiB)

$ docker compose run --rm --no-deps app sh -c "whoami && id && php -m | grep redis"
appuser
uid=10001(appuser) gid=101(appgroup) groups=101(appgroup)
redis
```

---

## 4. Fase 3: Cierre de Puertos y Persistencia (`DK-03`)

### 4.1 Remediación aplicada

- En `compose.yaml`, `db` (`5432`) y `redis` (`6379`) usan exclusivamente `expose:` dentro de `backend_net` (sin `ports:` hacia el host).
- Único punto de entrada HTTP expuesto al host: `app` en `8000:8000`.
- Persistencia mediante volúmenes nombrados `pgdata`, `redisdata` y `app_storage` (compartido entre `app` y `worker` para PDFs en `storage/app`).

### 4.2 Evidencia resumida

- Arranque limpio con `APP_KEY` inyectada vía `.env` (`php artisan key:generate --show`).
- Persistencia confirmada sobre `pgdata`: al re-ejecutar `php artisan migrate --seed --force`, PostgreSQL conservaba los registros previos (`Nothing to migrate` y restricción `tenants_ruc_unique` con `Tenant A` persistido).
- Rechazo de puertos:

```text
logistica-de-maiz on  main [✘!?]
❯ nc -zv localhost 5432
Ncat: Version 7.92 ( https://nmap.org/ncat )
Ncat: Connection to ::1 failed: Connection refused.
Ncat: Trying next address...
Ncat: Connection refused.

logistica-de-maiz on  main [✘!?]
❯ nc -zv localhost 5433
Ncat: Version 7.92 ( https://nmap.org/ncat )
Ncat: Connection to ::1 failed: Connection refused.
Ncat: Trying next address...
Ncat: Connection refused.

logistica-de-maiz on  main [✘!?]
❯ nc -zv localhost 6379
Ncat: Version 7.92 ( https://nmap.org/ncat )
Ncat: Connection to ::1 failed: Connection refused.
Ncat: Trying next address...
Ncat: Connection refused.
```

---

## 5. Fase 4: Healthchecks, Arranque Ordenado y Resiliencia (`DK-04`)

### 5.1 Configuración aplicada en `compose.yaml`

- **Sondas `healthcheck`:** `db` (`pg_isready`), `redis` (`redis-cli ping`) y `app` (`GET http://127.0.0.1:8000/up` vía PHP CLI).
- **Arranque ordenado:** `app` y `worker` declaran `depends_on` hacia `db` y `redis` con `condition: service_healthy`.
- **Resiliencia:** `restart: unless-stopped` en `db`, `redis`, `app` y `worker`.

### 5.2 Evidencia a adjuntar

- _(Pegar salida resumida de `docker compose ps`, recuperación tras `docker kill maiz-backend`, `docker compose logs --tail=20 worker` y `docker compose stats --no-stream`.)_

- Después de docker compose up:

```text
logistica-de-maiz on  main [✘!?]
❯ docker ps
Emulate Docker CLI using podman. Create /etc/containers/nodocker to quiet msg.
CONTAINER ID  IMAGE                                              COMMAND               CREATED         STATUS                   PORTS                   NAMES
dda05bc0899b  docker.io/library/redis:7-alpine                   redis-server --ap...  12 minutes ago  Up 12 minutes            6379/tcp                maiz-redis
1347076e5ef0  docker.io/library/postgres:16-alpine               postgres              12 minutes ago  Up 12 minutes (healthy)  5432/tcp                maiz-db
96f6dc2bac45  docker.io/library/logistica-de-maiz-worker:latest  php artisan queue...  12 minutes ago  Up 12 minutes            8000/tcp                maiz-worker
c36f92a427c2  docker.io/library/logistica-de-maiz-app:latest     php artisan serve...  12 minutes ago  Up 12 minutes            0.0.0.0:8000->8000/tcp  maiz-backend

```

- matar contenedor maiz-backend

```text
logistica-de-maiz on  main [✘!?]
❯ docker kill maiz-backend
Emulate Docker CLI using podman. Create /etc/containers/nodocker to quiet msg.
maiz-backend
```

```

```

- como actualmente en la maquina actual se está corriendo podman, se ejecutó:

```text
docker compose exec -T app sh -c "kill -9 1"
sleep 3
docker compose ps
```

- Luego, se evaluó el funcionamiento de redis:

```text
logistica-de-maiz on  main [✘!?]
❯ docker compose logs --tail=30 worker
Emulate Docker CLI using podman. Create /etc/containers/nodocker to quiet msg.
>>>> Executing external compose provider "/usr/libexec/docker/cli-plugins/docker-compose". Please see podman-compose(1) for how to disable this message. <<<<

maiz-worker  |   2026-12-19 01:18:53 App\Jobs\GenerarComprobantePedidoJob ........... RUNNING
maiz-worker  |   2026-12-19 01:18:54 App\Jobs\GenerarComprobantePedidoJob ..... 276.30ms DONE
```

---

## 6. Fase 5: Validación Cruzada y Entregables del Informe

### 6.1 Sección A — Auditoría y Endurecimiento Propio (Completado)

| Aspecto | Antes (Estado Inicial) | Después (Arquitectura Endurecida) |
| :--- | :--- | :--- |
| **Orquestación y secretos** | `docker-compose.yml` con `POSTGRES_PASSWORD=secret` en texto plano y sin `env_file`. | `compose.yaml` con `env_file: [.env]`, `.env.example` sin secretos reales y `.gitignore` ampliado. |
| **Imagen y usuario** | `Dockerfile` de 1 etapa con `git`, `composer`, `root` y bind mount de código. | Multi-stage (`builder` + `runtime` Alpine `31.1 MiB` en paquetes, contexto `886.1 kB`), `--no-dev`, `USER appuser` (`uid 10001`). |
| **Motor de caché y colas** | `CACHE_STORE=database` y `QUEUE_CONNECTION=database` sin worker. | `redis:7-alpine` + `phpredis` (`after_commit: true`) + contenedor `maiz-worker` (`276.30ms` en `GenerarComprobantePedidoJob`). |
| **Red y cierre de puertos** | PostgreSQL expuesto en `5433:5432` sin red declarada. | Red privada `backend_net` (`bridge`), `expose:` interno en `5432`/`6379` (`Connection refused` desde host); solo `8000:8000` abierto. |
| **Persistencia** | Solo `pgdata`. | Volúmenes nombrados `pgdata`, `redisdata` y `app_storage` compartido entre `app` y `worker`. |
| **Salud y resiliencia** | Solo `healthcheck` en `db`. | `healthcheck` en `db`, `redis` y `app` (`/up`), `depends_on: service_healthy` y `restart: unless-stopped` validado tras `kill -9 1`. |

### 6.2 Sección B — Evidencia de Despliegue Propio en Máquina Ajena (Para completar con el Revisor)

* **Revisor asignado:** [Nombre y apellidos completos]
* **Entorno del revisor (SO, usuario/hostname, Docker/Compose):** [Completar]
* **Evidencias a adjuntar por el revisor:**
  1. Captura de clonación limpia, `cp .env.example .env`, `APP_KEY` y `docker compose up -d --build`.
  2. Captura de `docker compose ps` mostrando estado `healthy` y ausencia de puertos `5432`/`6379` en el host.
  3. Captura de prueba E2E (`POST /api/pedidos`, `PUT /api/pedidos/{id}/estado`) y `docker compose logs worker` + `docker compose stats --no-stream`.

### 6.3 Sección C — Acta de Verificación Realizada a un Compañero

* **Estudiante verificado (distinto al revisor):** Angel Alejandro Villón Panimboza
* **URL del repositorio verificado:** https://github.com/angelcontres/crediflow
* **Entorno de despliegue limpio:** [SO, versión de Docker / Docker Compose, fecha y hora]

| $N.^{\circ}$ | Criterio de Auditoría | Verificación / Evidencia Técnica | Cumple (Sí/No) | Observaciones |
| :---: | :--- | :--- | :---: | :--- |
| 1 | **Estructura declarativa y secretos** | `compose.yaml` define `services`, `networks`, `volumes` y `env_file`. El repositorio incluye `.env.example` y no expone archivos `.env` ni credenciales reales. | | |
| 2 | **Despliegue limpio reproducible** | Al clonar y copiar `.env.example` a `.env`, el proyecto levanta sin editar código fuente mediante `docker compose up -d --build`. | | |
| 3 | **Multi-stage build optimizado** | El `Dockerfile` separa fase de compilación y `runtime`, incluye `.dockerignore` y excluye herramientas de compilación y dependencias de desarrollo. | | |
| 4 | **Ejecución sin usuario root** | `docker compose exec -it <api/worker> whoami` e `id` confirman un usuario no privilegiado; los permisos de escritura se limitan a los directorios requeridos por Laravel. | | |
| 5 | **Red aislada y cierre de puertos** | PostgreSQL (`5432`) y Redis (`6379`) usan `expose:` o red `bridge` interna sin `ports:`. Un intento de conexión desde el host es rechazado, mientras la API conecta por nombre DNS interno. | | |
| 6 | **Persistencia con volúmenes nombrados** | PostgreSQL y Redis usan volúmenes nombrados (sin bind mounts de código). Tras ejecutar `docker compose down` y `docker compose up -d`, los registros creados permanecen intactos. | | |
| 7 | **Healthchecks y orden de arranque** | PostgreSQL (`pg_isready`), Redis (`redis-cli ping`) y la API muestran estado `healthy` en `docker compose ps`; la API y el Worker dependen de BD/Redis con `condition: service_healthy`. | | |
| 8 | **Reinicio automático (resiliencia)** | Los servicios críticos tienen política `restart` configurada; tras forzar la detención de un contenedor, Docker lo reinicia automáticamente y recupera el servicio. | | |
| 9 | **Flujo E2E y diagnóstico en vivo** | Autenticación Sanctum/JWT con contexto Tenant operativa; `POST /pedidos/` y `PUT /pedidos/{id}/estado` responden correctamente; `docker compose logs -f` evidencia ejecución de Background Jobs en cola y `docker compose stats` muestra consumo estable. | | |

**Resultado de la auditoría realizada:**
* [ ] **Aprobado:** El proyecto despliega limpio en máquina ajena y cumple todos los controles de endurecimiento.
* [ ] **Aprobado con observaciones:** El proyecto levanta, pero presenta incumplimientos menores detallados en la columna de observaciones.
* [ ] **No reproducible / Rechazado:** El despliegue falla en máquina limpia o incumple reglas críticas de seguridad (puertos de BD abiertos, ejecución como root o secretos expuestos).

**Resumen técnico del auditor (3 a 5 líneas):**  
[Detallar hallazgos principales, tamaño final de la imagen construida y posibles mejoras recomendadas al compañero.]
