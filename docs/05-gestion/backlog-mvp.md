### Backlog MVP Optimizado (11 Issues · Proyecto Integrador)

#### Hito 1: Cimientos SaaS, Auth Stateless y Catálogos Base

* **ISSUE-01 · Esquema inicial PostgreSQL y Multitenancy (`RF-001`, `RNF-001`, `RNF-012`)**
* **Alcance:** Crear migraciones base (`tenants`, `users`, `territorios`, `nodos`, `finqueros`, `compradores`), el trait `BelongsToTenant` con *Global Scope* en Eloquent y un *Seeder* con 2 tenants de prueba y catálogo básico de territorios.
* **Criterio de aceptación:** `php artisan migrate --seed` ejecuta sin errores en PostgreSQL y una consulta Eloquent autenticado en `Tenant A` nunca devuelve registros de `Tenant B`.


* **ISSUE-02 · Autenticación JWT/Sanctum, Middleware Tenant y Roles (`RF-002`, `RF-003`, `RF-004`)**
* **Alcance:** Endpoints `POST /api/login` y `POST /api/logout`, middleware de validación de token + inyección de `tenant_id`, y *Policies* básicas diferenciando `Jefe` (acceso total) y `Recolector`/`Conductor` (solo registro operativo).
* **Criterio de aceptación:** Sin token devuelve `401`; con token de `Recolector` intentando aprobar precios o ver dinero devuelve `403`.


* **ISSUE-03 · CRUD de Nodos, Finqueros y Compradores (`RF-010`, `RF-011`, `RF-012`, `RF-013`)**
* **Alcance:** *Resource Controllers* JSON para listar territorios y gestionar fincas/centros de acopio (`nodos`), `finqueros` y `compradores` aislados por tenant.
* **Criterio de aceptación:** Creación, listado y validación de llaves foráneas funcionando vía endpoints REST.



#### Hito 2: Recolección, Consolidación en Viajes e Inventario

* **ISSUE-04 · Órdenes de Recolección y Recepción en Finca (`RF-020`, `RF-021`, `RF-022`, `RF-025`)**
* **Alcance:** Endpoints para que el `Jefe` cree órdenes (`POST /api/ordenes`), el `Recolector` registre pesos reales, humedad e impurezas (`POST /api/recepciones`), y el `Jefe` confirme el precio final (`PUT /api/recepciones/{id}/precio`) respetando la banda piso/techo del tenant.
* **Criterio de aceptación:** Confirmar recepción con precio final calcula el total (`qq × precio_final`) dentro de una transacción SQL.


* **ISSUE-05 · Camiones y Consolidación de Viajes (`RF-030`, `RF-031`, `RF-033`)**
* **Alcance:** CRUD de camiones y gestión de viajes (`POST /api/viajes`) asociando múltiples recepciones, más endpoint de cierre (`PUT /api/viajes/{id}/cerrar`) que calcula la merma física (`qq_recibidos - qq_entregados`).
* **Criterio de aceptación:** Al cerrar un viaje con 98 qq entregados sobre 100 qq cargados, guarda merma de 2 qq.


* **ISSUE-06 · Motor de Stock Derivado (`RF-040`)**
* **Alcance:** Tabla `movimientos_inventario` (entradas por recepción/acopio, salidas por despacho, reversas) y servicio de consulta de stock disponible por nodo/tenant sin columnas editables manualmente.
* **Criterio de aceptación:** El stock disponible coincide exactamente con la suma de entradas menos salidas.



#### Hito 3: Ventas con Máquina de Estados, Dinero y Cola Asíncrona

* **ISSUE-07 · Pedidos de Venta (Cabecera-Detalle) y Máquina de Estados (`RF-050`, `RF-052`, `RF-053`, `RF-055`)**
* **Alcance:** `POST /api/pedidos` (cabecera `PedidoVenta` + `ItemPedido` en estado `Pendiente`), registro de número de factura externa y endpoint `PUT /api/pedidos/{id}/estado` controlando transiciones (`Pendiente` $\rightarrow$ `Pagado` $\rightarrow$ `Procesando` $\rightarrow$ `Enviado` / `Cancelado`) con descuento de stock y rollback automático al cancelar.
* **Criterio de aceptación:** Pasar a `Procesando`/`Enviado` descuenta stock en PostgreSQL; pasar a `Cancelado` revierte el movimiento de inventario atómicamente.


* **ISSUE-08 · Cuentas por Pagar/Cobrar y Movimientos Financieros Inmutables (`RF-060` a `RF-064`)**
* **Alcance:** Generación automática de cuenta por pagar al aprobar precio de recepción y cuenta por cobrar al confirmar entrega de pedido; endpoint para registrar abonos (`efectivo`/`transferencia`), consultar saldos por finquero/comprador y ejecutar reversas con motivo (sin `DELETE`).
* **Criterio de aceptación:** Abonar $200 a deuda de $500 deja saldo $300; intentar eliminar un movimiento devuelve error y solo permite reversa auditada.


* **ISSUE-09 · Job Asíncrono de Comprobante PDF / Notificación (`RF-056`)**
* **Alcance:** Despachar un `Laravel Job` (usando driver `database` en PostgreSQL para no instalar Redis) al confirmar un pedido o entrega, generando un comprobante PDF básico o registro de notificación en segundo plano.
* **Criterio de aceptación:** El endpoint responde HTTP `200/201` de inmediato mientras el job queda registrado y procesable vía `php artisan queue:work --once`.


* **ISSUE-10 · Suite de Pruebas de Integración y Aislamiento (`RNF-001`, `RNF-010`)**
* **Alcance:** Pruebas automatizadas en `Pest`/`PHPUnit` cubriendo el flujo completo (Recepción $\rightarrow$ Viaje $\rightarrow$ Pedido $\rightarrow$ Pago) y la prueba cruzada de seguridad entre `Tenant A` y `Tenant B`.
* **Criterio de aceptación:** `php artisan test` en verde verificando cero filtraciones entre tenants.


* **ISSUE-11 · Frontend SPA de Demostración (Conectado a API)**
* **Alcance:** Interfaz ligera (basada en los wireframes `WF-01` a `WF-06`) consumiendo los endpoints JSON con token Bearer para demostrar el flujo de punta a punta en la sustentación.
* **Criterio de aceptación:** Permite iniciar sesión, registrar una recepción, despachar un pedido y visualizar el saldo financiero contra el backend Laravel.
