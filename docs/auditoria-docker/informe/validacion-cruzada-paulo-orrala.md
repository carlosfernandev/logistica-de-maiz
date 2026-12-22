# Acta de validación cruzada de Paulo a Carlos

Este documento registra la auditoría que Paulo Rafael Orrala Arriaga realizó al proyecto de Carlos Fernando Patiño García. Carlos puede incorporar esta evidencia en la Sección B de su informe U4 T1.

Las capturas se entregan aparte en `auditoria-paulo-capturas.zip`. Extrae la carpeta `evidencia-auditoria-paulo` junto a este archivo para habilitar los enlaces. Las imágenes no forman parte de este PR.

## Datos de la validación

| Campo | Dato |
| --- | --- |
| Autor y estudiante evaluado | Carlos Fernando Patiño García |
| Revisor y auditor | Paulo Rafael Orrala Arriaga |
| Repositorio evaluado | [carlosfernandev/logistica-de-maiz](https://github.com/carlosfernandev/logistica-de-maiz) |
| Entorno de despliegue | Fedora, hostname `fedora`, usuario `paulo` |
| Versiones | Docker 29.10.2, Docker Compose v5.8.1 |
| Fecha de auditoría | 21 de diciembre de 2026, aproximadamente 18:53, zona horaria UTC-05:00 |

## Método y diagnóstico

Se clonó el repositorio en un entorno sin imágenes ni volúmenes previos del proyecto. Se creó `.env` desde `.env.example` y se ejecutó `docker compose up -d --build`. No se modificó el código fuente de Carlos.

El comando levantó los cuatro servicios y `/up` respondió HTTP 200. Sin embargo, la base de datos quedó sin migrar. La ejecución manual de `migrate --seed` aplicó las migraciones, pero el seed falló porque la imagen usa `--no-dev` y no dispone de Faker. Para completar la prueba funcional se crearon fixtures con `tinker`, sin editar el repositorio. Por ese motivo, el despliegue limpio no se considera reproducible sin pasos adicionales.

Se revisaron `docker compose ps`, `docker compose logs`, `docker compose stats` y `docker compose exec` para comprobar el estado, los logs de la aplicación y el worker, el consumo, el usuario de ejecución y las migraciones. Los puertos 5432 y 6379 rechazaron conexiones desde el host. La API y el worker ejecutaron como `appuser`, con UID 10001.

## Lista de cotejo

| N.º | Criterio de la guía | Resultado | Observaciones y capturas |
| --- | --- | --- | --- |
| 1 | Estructura declarativa y secretos | Sí | `compose.yaml` define servicios, red, volúmenes y `env_file`. No se encontró un `.env` real en Git. [11-estatico.png](evidencia-auditoria-paulo/11-estatico.png) |
| 2 | Despliegue limpio reproducible | No | `docker compose up -d --build` levantó los servicios, pero la base quedó sin migrar. El seed manual falló con `Call to undefined function Database\Factories\fake()` por la ausencia de Faker en la imagen `--no-dev`. Se necesitaron fixtures manuales para ejecutar el E2E. [01-up.png](evidencia-auditoria-paulo/01-up.png), [03-diagnostico.png](evidencia-auditoria-paulo/03-diagnostico.png), [05-migrate-seed.png](evidencia-auditoria-paulo/05-migrate-seed.png), [06-fixtures.png](evidencia-auditoria-paulo/06-fixtures.png) |
| 3 | Multi-stage build optimizado | Sí | La imagen usa etapas de compilación y ejecución, `.dockerignore` y dependencias de producción. El tamaño final observado fue de 250 MB. [01-up.png](evidencia-auditoria-paulo/01-up.png), [04-puertos-logs.png](evidencia-auditoria-paulo/04-puertos-logs.png), [11-estatico.png](evidencia-auditoria-paulo/11-estatico.png) |
| 4 | Ejecución sin usuario root | Sí | La aplicación y el worker ejecutaron como `appuser`, UID 10001. [03-diagnostico.png](evidencia-auditoria-paulo/03-diagnostico.png) |
| 5 | Red aislada y cierre de puertos | Sí | PostgreSQL y Redis no publican puertos al host. Las conexiones a 5432 y 6379 fueron rechazadas. La aplicación publica el puerto 8000. [02-ps-healthy.png](evidencia-auditoria-paulo/02-ps-healthy.png), [04-puertos-logs.png](evidencia-auditoria-paulo/04-puertos-logs.png) |
| 6 | Persistencia con volúmenes nombrados | Sí | El pedido de prueba permaneció después de ejecutar `docker compose down` y volver a levantar los servicios. [10-persistencia.png](evidencia-auditoria-paulo/10-persistencia.png) |
| 7 | Healthchecks y orden de arranque | Sí, con observación | PostgreSQL, Redis y la aplicación alcanzaron estado `healthy`, con dependencias configuradas mediante `service_healthy`. El worker no tiene un healthcheck propio. [02-ps-healthy.png](evidencia-auditoria-paulo/02-ps-healthy.png) |
| 8 | Reinicio automático | Sí, con observación | `restart: unless-stopped` está configurado en los servicios. El proceso de la aplicación se recuperó tras un fallo interno. Una parada manual con `docker kill` no reinició el contenedor, de acuerdo con la política configurada. [09-restart.png](evidencia-auditoria-paulo/09-restart.png) |
| 9 | Flujo E2E y diagnóstico en vivo | Sí, con fixtures manuales | Se autenticó Tenant A, se creó el pedido 1 por `POST /api/pedidos` y se cambió su estado con `PUT /api/pedidos/1/estado` a Pagado, Procesando y Enviado. `GenerarComprobantePedidoJob` terminó correctamente en Redis. Se comprobó la persistencia en PostgreSQL. [03-diagnostico.png](evidencia-auditoria-paulo/03-diagnostico.png), [07-e2e-pedido.png](evidencia-auditoria-paulo/07-e2e-pedido.png), [08-e2e-estado-worker.png](evidencia-auditoria-paulo/08-e2e-estado-worker.png), [10-persistencia.png](evidencia-auditoria-paulo/10-persistencia.png) |

## Resultado

**Aprobado con observaciones.** Ocho de los nueve criterios cumplen. El criterio de despliegue limpio no cumple porque el arranque no aplica las migraciones y el seed falla en la imagen de producción.

## Resumen técnico del auditor

- PostgreSQL y Redis permanecen en una red privada y sus puertos no aceptan conexiones desde el host.
- La aplicación y el worker ejecutan sin root, conservan los datos y procesan el job de comprobante.
- El despliegue limpio requiere automatizar las migraciones y corregir el seed para que no dependa de Faker ausente en la imagen `--no-dev`.
