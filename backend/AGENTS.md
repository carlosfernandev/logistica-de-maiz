# Backend — Laravel 13 API

Este directorio es el backend del proyecto. La fuente de verdad de arquitectura,
alcance y convenciones es el `AGENTS.md` de la **raíz** del repositorio: leelo
antes de trabajar acá. El alcance ejecutable es
`docs/05-gestion/backlog-mvp.md` (`BE-01` a `BE-10`).

## Entorno

- El host **no** tiene `php`, `composer` ni `psql`. No instales toolchains en el
  host.
- Todos los comandos se ejecutan dentro de los contenedores del
  `docker-compose.yml` de la raíz:
  - `docker compose exec -T app php artisan ...`
  - `docker compose exec -T app composer ...`
  - `docker compose exec -T db psql -U maiz -d logistica_maiz ...`
- No instales Laravel Boost ni otros paquetes de desarrollo que no estén
  pedidos explícitamente por el backlog.
