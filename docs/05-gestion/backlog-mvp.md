# Backlog MVP — Backend Laravel API + Frontend React SPA

> Versión 0.2 · 04/12/2026 · Alcance optimizado para proyecto integrador (`U3 T4` + `SRS v0.2`)

## Hito 1: Cimientos SaaS, Auth Stateless y Catálogos Base

- **`BE-01` · Esquema inicial PostgreSQL y Multitenancy (`RF-001`, `RNF-001`, `RNF-012`)**
  - **Alcance:** Migraciones base en PostgreSQL (`tenants`, `users`, `territorios`, `nodos`, `finqueros`, `compradores`), trait `BelongsToTenant` con *Global Scope* en Eloquent y *Seeder* con 2 tenants de prueba y territorios.
  - **Criterio de aceptación:** `php artisan migrate --seed` ejecuta limpio en PostgreSQL y una consulta Eloquent autenticado en `Tenant A` nunca devuelve registros de `Tenant B`.

- **`BE-02` · Autenticación JWT/Sanctum, CORS, Middleware Tenant y Roles (`RF-002`, `RF-003`, `RF-004`)**
  - **Alcance:** Endpoints `POST /api/login` y `POST /api/logout`, configuración de CORS para el cliente React, middleware de validación de token + inyección de `tenant_id`, y *Policies* diferenciando `Jefe` y `Recolector`/`Conductor`.
  - **Criterio de aceptación:** Petición sin token devuelve `401`; `Recolector` intentando confirmar precios o ver saldos devuelve `403`.

- **`BE-03` · API CRUD de Territorios, Nodos, Finqueros y Compradores (`RF-010` a `RF-013`)**
  - **Alcance:** *Resource Controllers* JSON para listar territorios y gestionar fincas/centros de acopio (`nodos`), `finqueros` y `compradores` aislados por tenant.
  - **Criterio de aceptación:** Operaciones CRUD funcionando vía JSON con validación de integridad referencial en PostgreSQL.

- **`FE-01` · Base React SPA, Autenticación y Layout por Rol (`WF-01`, `WF-02`)**
  - **Alcance:** Proyecto React (Vite + cliente HTTP con interceptor de token Bearer), pantalla de Login, manejo de sesión/tenant activo, protección de rutas según rol (`Jefe` vs `Recolector`) y estructura del Dashboard principal.
  - **Criterio de aceptación:** Login contra `POST /api/login`, persistencia del token, redirección según rol y cierre de sesión limpio.

---

## Hito 2: Recolección, Consolidación en Viajes e Inventario

- **`BE-04` · API de Órdenes de Recolección y Recepción en Finca (`RF-020`, `RF-021`, `RF-022`, `RF-025`)**
  - **Alcance:** Endpoints para crear órdenes (`POST /api/ordenes`), registrar recepción real con peso en qq, humedad e impurezas (`POST /api/recepciones`), y confirmar precio final exclusivo del `Jefe` (`PUT /api/recepciones/{id}/precio`) validando banda piso/techo.
  - **Criterio de aceptación:** Confirmar recepción con precio final calcula el total (`qq × precio_final`) dentro de `DB::transaction()`.

- **`BE-05` · API de Camiones y Consolidación de Viajes (`RF-030`, `RF-031`, `RF-033`)**
  - **Alcance:** CRUD de camiones y gestión de viajes (`POST /api/viajes`) asociando recepciones, más cierre de viaje (`PUT /api/viajes/{id}/cerrar`) calculando merma física (`qq_recibidos - qq_entregados`).
  - **Criterio de aceptación:** Cerrar un viaje con 98 qq entregados sobre 100 qq cargados guarda merma de 2 qq.

- **`BE-06` · Motor de Stock Derivado (`RF-040`)**
  - **Alcance:** Tabla `movimientos_inventario` y endpoint `GET /api/inventario` que calcula el stock disponible por nodo y en tránsito a partir de entradas menos salidas.
  - **Criterio de aceptación:** El stock consultado coincide con la suma algebraica de movimientos registrados.

- **`FE-02` · Vistas React de Catálogos, Recepción Móvil (360px) y Viajes (`WF-03`, `WF-04`)**
  - **Alcance:** Pantallas en React para gestión de fincas/finqueros/compradores, formulario móvil rápido (`360px`) para que el `Recolector` registre recepciones, vista del `Jefe` para aprobar precio final y vista de consolidación/cierre de viajes con indicador de carga y merma.
  - **Criterio de aceptación:** Flujo completo Orden $\rightarrow$ Recepción $\rightarrow$ Aprobación de precio $\rightarrow$ Viaje ejecutado desde React contra la API.

---

## Hito 3: Ventas con Máquina de Estados, Dinero, Colas y Pruebas

- **`BE-07` · API de Pedidos de Venta y Máquina de Estados (`RF-050`, `RF-052`, `RF-053`, `RF-055`)**
  - **Alcance:** `POST /api/pedidos` (cabecera `PedidoVenta` + `ItemPedido` en estado `Pendiente`), registro de número de factura externa y `PUT /api/pedidos/{id}/estado` controlando transiciones (`Pendiente` $\rightarrow$ `Pagado` $\rightarrow$ `Procesando` $\rightarrow$ `Enviado` / `Cancelado`) con descuento de stock y rollback automático al cancelar.
  - **Criterio de aceptación:** Pasar a `Procesando`/`Enviado` descuenta stock; pasar a `Cancelado` revierte el inventario atómicamente.

- **`BE-08` · API de Cuentas por Pagar/Cobrar y Movimientos Inmutables (`RF-060` a `RF-064`)**
  - **Alcance:** Generación automática de cuentas por pagar/cobrar, registro de abonos (`efectivo`/`transferencia`), consulta de saldos por finquero/comprador y endpoint de reversa con motivo (sin `DELETE`).
  - **Criterio de aceptación:** Abonar $200 a deuda de $500 deja saldo $300; intentar eliminar devuelve error y solo permite reversa auditada.

- **`BE-09` · Job Asíncrono de Comprobante PDF / Notificación (`RF-056`)**
  - **Alcance:** Despacho de `Laravel Job` (driver `database` en PostgreSQL) al confirmar pedido/entrega para generar comprobante PDF o notificación en segundo plano sin bloquear la respuesta HTTP.
  - **Criterio de aceptación:** El endpoint responde HTTP `200/201` inmediato y `php artisan queue:work --once` procesa el job correctamente.

- **`BE-10` · Suite de Pruebas de Integración y Aislamiento (`RNF-001`, `RNF-010`)**
  - **Alcance:** Pruebas en `Pest`/`PHPUnit` cubriendo el flujo transaccional completo y aislamiento cruzado entre `Tenant A` y `Tenant B`.
  - **Criterio de aceptación:** `php artisan test` en verde con 0 filtraciones entre tenants.

- **`FE-03` · Vistas React de Pedidos (Máquina de Estados) y Control Financiero (`WF-05`, `WF-06`)**
  - **Alcance:** Pantalla cabecera-detalle de pedidos con botones de transición de estado (`Pendiente` $\rightarrow$ `Pagado` $\rightarrow$ `Procesando` $\rightarrow$ `Enviado` / `Cancelado`), campo de N° factura, descarga/estado de comprobante y módulo financiero del `Jefe` (saldos, pagos parciales y reversas).
  - **Criterio de aceptación:** Sustentación completa de extremo a punta desde React consumiendo todos los módulos de la API Laravel.
