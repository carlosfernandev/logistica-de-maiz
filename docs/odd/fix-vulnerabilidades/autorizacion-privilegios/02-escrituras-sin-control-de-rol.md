# Issue: Endpoints de escritura sin autorización por rol

## Metadatos

- **Severidad:** Crítica (P0)
- **Estado:** Mitigado
- **Área:** Backend / Autorización

## Contexto

Varios endpoints de escritura solo requieren autenticación y contexto de tenant, pero no validan el rol. La UI oculta acciones por rol; sin embargo, la API acepta la operación si el usuario está autenticado.

## Evidencia

Rutas observadas con `route:list`:

- `apiResource('nodos')`, `apiResource('finqueros')`, `apiResource('compradores')`, `apiResource('camiones')` — CRUD completo con `auth:sanctum` + `tenant`, sin `role`.
- `POST /api/viajes`, `GET /api/viajes/{viaje}`, `PUT /api/viajes/{viaje}/cerrar` — sin `role`.
- `POST /api/inventario/ajustes` — sin `role`.
- `GET /api/pedidos`, `GET /api/pedidos/{id}`, `GET /api/pedidos/{id}/comprobante` — lectura disponible para cualquier rol autenticado.

Fuente:

- `backend/routes/api.php:35-76`
- Verificación: `docker compose exec -T app php artisan route:list --path=api -v`

## Impacto

- Un usuario `Conductor` (u otro rol autenticado) puede crear/modificar/borrar catálogos y camiones.
- Puede crear/cerrar viajes y registrar ajustes de inventario.
- Puede consultar pedidos y descargar comprobantes fuera de su necesidad operativa.
- Rompe el principio de mínimo privilegio y debilita la gobernanza del MVP.

## Remediación propuesta

1. Definir matriz de permisos por recurso/acción (rol o Policy).
2. Proteger escrituras con middleware `role` o `can:*` de forma consistente.
3. Mínimo sugerido (a validar con backlog/RF):
   - Catálogos y camiones: escritura `Jefe`/`Admin`.
   - Ajustes de inventario: `Jefe`.
   - Viajes (crear/cerrar): `Jefe` y/o rol operativo definido explícitamente.
   - Pedidos/comprobantes: restringir lectura según rol que realmente lo necesite.
4. Agregar pruebas de integración 403 por rol para cada endpoint sensible.
5. Evitar depender de controles solo en frontend.

## Criterios de aceptación

- Cada endpoint de escritura tiene control de autorización explícito.
- Usuarios fuera del rol permitido reciben `403`.
- La matriz de permisos queda documentada.
- Existen pruebas negativas por rol para recursos críticos.

## Referencias

- `docs/01-requerimientos/requerimientos-funcionales.md` (`RF-002`, `RF-003`, `RF-032`, `RF-041`)
- `backend/routes/api.php`
- `backend/app/Providers/AppServiceProvider.php`
- `backend/tests/Feature/Security/RolePermissionsTest.php`

## Evidencia de mitigación

- **Matriz de permisos aplicada en `backend/routes/api.php`**:
  - Catálogos (`nodos`, `finqueros`, `compradores`): lectura `Jefe,Admin,Recolector`; escritura `Jefe,Admin`.
  - Camiones (`camiones`): lectura `Jefe,Admin,Recolector,Conductor`; escritura `Jefe,Admin`.
  - Órdenes (`GET /api/ordenes*`): lectura `Jefe,Recolector`; creación/cancelación `Jefe`.
  - Viajes: `POST /api/viajes` solo `Jefe`; `GET /api/viajes/{viaje}` `Jefe,Admin,Conductor`; `PUT /api/viajes/{viaje}/cerrar` `Jefe,Conductor`.
  - Inventario: `GET /api/inventario` `Jefe,Admin,Recolector`; `POST /api/inventario/ajustes` solo `Jefe`.
  - Pedidos y comprobantes: lectura/descarga `Jefe,Admin`; escritura `Jefe`.
- **Verificación**: `docker compose exec -T app php artisan test tests/Feature/Security/ tests/Feature/BE05ViajesTest.php tests/Feature/BE06InventarioTest.php tests/Feature/BE07PedidosTest.php tests/Feature/BE09ComprobantesTest.php tests/Feature/RoleAuthorizationTest.php` → 32 pruebas OK (337 aserciones).
