# Backlog MVP — Backend Laravel API + Frontend React SPA

> Versión 0.2 · 04/12/2026 · Alcance optimizado para proyecto integrador (`U3 T4` + `SRS v0.2`)

---

## Hito 1: Cimientos SaaS, Auth Stateless y Catálogos Base

### `BE-01` · Esquema inicial PostgreSQL y Multitenancy (`RF-001`, `RNF-001`, `RNF-012`)
- **Labels:** `hito-1`, `backend`, `database`, `security`
- **Descripción:**
  Construir la base relacional en **PostgreSQL** mediante migraciones versionadas deterministas de Laravel y establecer el mecanismo de aislamiento estricto a nivel de fila mediante columna discriminadora `tenant_id` y *Global Scopes* de Eloquent. El catálogo de territorios será compartido de solo lectura.
- **Checklist de implementación:**
  - [x] Configurar conexión PostgreSQL en `.env` y verificar llaves foráneas estrictas.
  - [x] Crear migración para `tenants` (`id`, `nombre`, `ruc`, `contacto`, `precio_base`, `precio_piso`, `precio_techo`, `timestamps`).
  - [x] Crear migración para `territorios` (`id`, `provincia`, `canton`, `parroquia`) sin `tenant_id`.
  - [x] Crear migraciones operativas con `foreignId('tenant_id')->constrained()->cascadeOnDelete()` e índices compuestos `(tenant_id, id)`: `users` (con `rol`), `nodos`, `finqueros`, `compradores`.
  - [x] Implementar el trait `App\Traits\BelongsToTenant` (inyecta `GlobalScope` por `tenant_id` activo y asigna `tenant_id` automáticamente en el evento `creating`).
  - [x] Crear `DatabaseSeeder` con 2 tenants de prueba (`Tenant A` y `Tenant B`), usuarios por rol y territorios base de Ecuador (Santo Domingo, La Concordia, La Unión).
- **Criterios de verificación:**
  - **Given** una base de datos PostgreSQL limpia, **When** se ejecuta `php artisan migrate --seed`, **Then** todas las tablas, restricciones referenciales e índices se crean sin errores.
  - **Given** dos tenants registrados (`Tenant A` y `Tenant B`) con nodos propios, **When** se ejecuta una consulta Eloquent bajo el contexto de `Tenant A`, **Then** solo se retornan registros pertenecientes a `Tenant A` (0 filtraciones).

---

### `BE-02` · Autenticación JWT/Sanctum, CORS, Middleware Tenant y Roles (`RF-002`, `RF-003`, `RF-004`)
- **Labels:** `hito-1`, `backend`, `auth`, `security`
- **Descripción:**
  Implementar autenticación *Stateless* basada en tokens Bearer (Sanctum/JWT), habilitar CORS para el cliente React SPA, crear el middleware de resolución de contexto de tenant y restringir las acciones según el rol del usuario (`Jefe`, `Recolector`, `Conductor`, `Admin`).
- **Checklist de implementación:**
  - [x] Configurar Sanctum/JWT para emisión de tokens API sin sesiones en servidor y configurar `config/cors.php` para el origen de Vite/React.
  - [x] Implementar `AuthController` con `POST /api/login` (retorna token, datos del usuario, rol y tenant) y `POST /api/logout`.
  - [x] Implementar `ResolveTenantMiddleware` que valida el usuario autenticado, verifica su `tenant_id` y lo vincula en el contenedor de servicios de Laravel.
  - [x] Crear `Policies` o middleware de rol para garantizar que solo `Jefe` pueda confirmar precios finales (`RF-022`) y ejecutar operaciones financieras (`RF-062`, `RF-064`).
  - [x] Implementar endpoint `POST /api/tenants` y `POST /api/users` para alta de tenants y usuarios por rol; restringir el registro de usuarios al rol `Admin` y exponer `GET /api/conductores` para selección tenant-scoped en viajes.
- **Criterios de verificación:**
  - **Given** una petición a una ruta protegida sin cabecera `Authorization: Bearer`, **When** llega a la API, **Then** responde `HTTP 401 Unauthenticated`.
  - **Given** un usuario autenticado con rol `Recolector`, **When** intenta acceder a endpoints de aprobación de precio o movimientos financieros, **Then** el sistema rechaza la petición con `HTTP 403 Forbidden`.
  - **Given** un usuario con rol `Jefe`, **When** intenta registrar usuarios, **Then** recibe `HTTP 403`; un usuario `Admin` puede registrar conductores.

---

### `BE-03` · API CRUD de Territorios, Nodos, Finqueros y Compradores (`RF-010` a `RF-013`)
- **Labels:** `hito-1`, `backend`, `api`
- **Descripción:**
  Exponer los *Resource Controllers* RESTful en formato JSON para consultar el catálogo compartido de territorios y administrar nodos (fincas, centros de acopio, bodegas, puntos de venta), finqueros y compradores dentro del tenant activo.
- **Checklist de implementación:**
  - [x] Crear endpoint `GET /api/territorios` (solo lectura compartido) con filtros opcionales por provincia/cantón.
  - [x] Implementar `NodoController` (`GET`, `POST`, `PUT`, `DELETE` en `/api/nodos`) con filtro por `canton_id` / `parroquia_id` (`RF-014`).
  - [x] Implementar `FinqueroController` (`/api/finqueros`) permitiendo asociar una o más fincas (`nodos` de tipo `finca`).
  - [x] Implementar `CompradorController` (`/api/compradores`) con nombre, teléfono y punto de entrega.
  - [x] Crear `FormRequests` validando reglas `exists` y `unique` acotadas estrictamente al `tenant_id` activo y transformar respuestas con `ApiResource`.
- **Criterios de verificación:**
  - **Given** dos usuarios de tenants distintos, **When** ambos consultan `GET /api/territorios`, **Then** reciben exactamente el mismo catálogo de Ecuador.
  - **Given** un finquero creado en `Tenant A`, **When** `Tenant B` consulta `GET /api/finqueros` o intenta ver su detalle por ID, **Then** el listado aparece vacío y el acceso directo devuelve `HTTP 404`.

---

### `FE-01` · Base React SPA, Autenticación y Layout por Rol (`WF-01`, `WF-02`)
- **Labels:** `hito-1`, `frontend`, `ui-design`
- **Descripción:**
  Inicializar la aplicación SPA en React + Vite aplicando la paleta e identidad visual definida en `docs/07-ui/ui-design.md` (fondo `#F8F4EC`, tarjetas `#FFFFFF`, primario `#1D70B8`, acento `#F2B705`, iconos `lucide-react`), configurar el cliente HTTP con interceptor Bearer y construir las vistas de Login y Dashboard principal adaptado al rol.
- **Checklist de implementación:**
  - [x] Configurar cliente HTTP (`axios` o `fetch`) con `baseURL` desde `.env`, header `Accept: application/json`, inyección de token Bearer e interceptores para `401` (logout) y `403` (alerta de permisos).
  - [x] Implementar vista `WF-01` (Login) con manejo de errores de validación y almacenamiento seguro de sesión/rol/tenant.
  - [x] Implementar layout responsivo con barra superior mostrando nombre del Tenant activo, badge de Rol y navegación filtrada por permisos (`Jefe` vs `Recolector`).
  - [x] Construir vista `WF-02` (Dashboard del Jefe) con tarjetas KPI (`tabular-nums`) para Stock Disponible, Cuentas por Pagar y Cuentas por Cobrar, más accesos rápidos.
- **Criterios de verificación:**
  - **Given** credenciales válidas de `Jefe`, **When** inicia sesión en `WF-01`, **Then** accede al Dashboard `WF-02` viendo el nombre de su asociación y el menú completo.
  - **Given** credenciales válidas de `Recolector`, **When** inicia sesión, **Then** los módulos financieros y de aprobación de precios permanecen ocultos en la navegación.

---

## Hito 2: Recolección, Consolidación en Viajes e Inventario

### `BE-04` · API de Órdenes de Recolección y Recepción en Finca (`RF-020`, `RF-021`, `RF-022`, `RF-025`)
- **Labels:** `hito-2`, `backend`, `core-domain`
- **Descripción:**
  Implementar el flujo de compra en finca separando la planificación (`OrdenRecoleccion` creada por el Jefe), la captura física en campo (`Recepcion` registrada por el Recolector con peso real, humedad e impurezas) y la liquidación económica (`Jefe` confirma precio final dentro de la banda piso/techo configurada).
- **Checklist de implementación:**
  - [x] Crear migraciones y modelos para `ordenes_recoleccion` y `recepciones` (incluyendo `qq_reales`, `humedad`, `impurezas`, `precio_final` nullable, `fecha_hora_real`).
  - [x] Implementar endpoint `PUT /api/tenant/precios` (`RF-025`) para configurar `precio_base`, `precio_piso` y `precio_techo`.
  - [x] Implementar `OrdenRecoleccionController` (`POST /api/ordenes`, `GET /api/ordenes` agrupable por cantón, `PUT /api/ordenes/{id}/cancelar` con motivo si no tiene recepción).
  - [x] Implementar `RecepcionController` (`POST /api/recepciones`) registrando datos físicos y generando movimiento de entrada en inventario dentro de `DB::transaction()`.
  - [x] Implementar endpoint exclusivo del `Jefe` (`PUT /api/recepciones/{id}/precio`) que confirma `precio_final`, calcula `total = qq_reales * precio_final` y devuelve bandera de advertencia si sale del rango `[piso, techo]` (`RF-026`). Si el precio está fuera de banda, requiere una segunda confirmación explícita antes de guardar el precio y crear la cuenta por pagar.
- **Criterios de verificación:**
  - **Given** una orden pendiente para una finca, **When** el `Recolector` envía `POST /api/recepciones` con `40 qq`, `13%` humedad y `1%` impurezas, **Then** se guarda la recepción sin precio final y se incrementa el stock.
  - **Given** una recepción registrada de `40 qq`, **When** el `Jefe` ejecuta `PUT /api/recepciones/{id}/precio` con `$18.00`, **Then** el sistema calcula `$720.00` y dispara la creación de la cuenta por pagar dentro de la misma transacción.
  - **Given** una banda configurada de `$17.45` a `$19.61`, **When** el `Jefe` envía `$20.00`, **Then** la API devuelve advertencia sin guardar el precio ni crear una cuenta; al repetir la petición con `confirmar_fuera_banda=true`, guarda el precio y crea una sola cuenta por pagar.

---

### `BE-05` · API de Camiones y Consolidación de Viajes (`RF-030`, `RF-031`, `RF-033`)
- **Labels:** `hito-2`, `backend`, `logistics`
- **Descripción:**
  Permitir el registro de camiones con su capacidad máxima en quintales, la creación de viajes consolidando múltiples recepciones y el cierre de viaje con cálculo automático de merma física entre lo cargado en fincas y lo entregado en destino.
- **Checklist de implementación:**
  - [x] Crear migraciones y modelos para `camiones` (`placa`, `capacidad_qq`) y `viajes` (`camion_id`, `conductor_id` opcional, `fecha`, `estado`, `peso_entregado`, `merma`, `gastos_total`), vinculando `recepciones.viaje_id`.
  - [x] Implementar `CamionController` (`/api/camiones`).
  - [x] Implementar `ViajeController` (`POST /api/viajes`, `GET /api/viajes/{id}`) calculando la carga acumulada y devolviendo alerta booleana si `carga_total > camion.capacidad_qq` (`RF-032`).
  - [x] Implementar endpoint `PUT /api/viajes/{id}/cerrar` que recibe `peso_entregado`, calcula `merma = suma_qq_recepciones - peso_entregado` y actualiza el estado del viaje a `Cerrado`.
- **Criterios de verificación:**
  - **Given** un camión con capacidad de `100 qq` y un viaje con recepciones que suman `115 qq`, **When** se consulta el viaje, **Then** la respuesta indica exceso de carga de `15 qq`.
  - **Given** un viaje abierto con `100 qq` cargados, **When** se ejecuta `PUT /api/viajes/{id}/cerrar` con `98 qq` entregados, **Then** el sistema registra una merma exacta de `2.00 qq`.
  - **Given** recepciones disponibles, **When** se crea un viaje sin seleccionar conductor, **Then** se crea con `conductor_id` nulo y se muestra “Sin especificar”. Solo el `Admin` puede registrar conductores.

---

### `BE-06` · Motor de Stock Derivado (`RF-040`)
- **Labels:** `hito-2`, `backend`, `inventory`
- **Descripción:**
  Implementar el libro mayor de inventario (`movimientos_inventario`) donde el stock disponible por nodo y en tránsito se obtiene exclusivamente mediante agregación de movimientos (`entrada`, `salida`, `ajuste`, `reversa`), impidiendo alteraciones directas de saldo.
- **Checklist de implementación:**
  - [x] Crear migración y modelo `MovimientoInventario` (`tenant_id`, `nodo_id`, `viaje_id`, `tipo`, `qq`, `motivo`, `referencia_type`, `referencia_id`, `user_id`).
  - [x] Implementar `InventarioService` con métodos atómicos para registrar entradas, salidas y reversas dentro de transacciones SQL.
  - [x] Exponer `GET /api/inventario` retornando el stock calculado por cada nodo del tenant y el total en tránsito.
  - [x] Exponer `POST /api/inventario/ajustes` exigiendo `motivo` obligatorio (`RF-041`).
- **Criterios de verificación:**
  - **Given** una recepción de entrada por `100 qq` y un despacho de salida por `40 qq` en el mismo nodo, **When** se consulta `GET /api/inventario`, **Then** el stock disponible reportado es exactamente `60.00 qq`.
  - **Given** una petición a `POST /api/inventario/ajustes` sin campo `motivo`, **When** se envía a la API, **Then** responde `HTTP 422 Unprocessable Entity`.

---

### `FE-02` · Vistas React de Catálogos, Recepción Móvil (360px) y Viajes (`WF-03`, `WF-04`)
- **Labels:** `hito-2`, `frontend`, `ui-design`
- **Descripción:**
  Construir en React las vistas operativas de catálogos (nodos, finqueros, compradores, camiones), la pantalla móvil de captura rápida en finca (`WF-03`) optimizada para `360px`, la aprobación de precios del Jefe y la gestión de viajes con barra de carga y cálculo de merma (`WF-04`).
- **Checklist de implementación:**
  - [x] Crear pantallas CRUD limpias para Fincas/Nodos (con pins de color por tipo), Finqueros, Compradores y Camiones.
  - [x] Implementar `WF-03` (Registro de recepción en finca) con diseño *mobile-first* funcional desde `360px` de ancho, inputs táctiles `>= 44px`, sin campos financieros visibles para el Recolector.
  - [x] Añadir en el panel del Jefe la cola de recepciones pendientes de precio para confirmar `precio_final` mostrando alerta visual si supera piso/techo.
  - [x] Implementar `WF-04` (Viajes) con barra de progreso de capacidad del camión (`#1D70B8` normal, `#F2B705` >90%, `#D9534F` exceso) y formulario de cierre con merma.
- **Criterios de verificación:**
  - **Given** un viewport móvil de `360px` de ancho, **When** un Recolector completa `WF-03`, **Then** no existe scroll horizontal y el registro se completa en un único formulario fluido.
  - **Given** un viaje con carga superior a la capacidad del camión en `WF-04`, **When** se visualiza el detalle del viaje, **Then** la barra cambia a rojo `#D9534F` mostrando el mensaje de advertencia.

---

## Hito 3: Ventas con Máquina de Estados, Dinero, Colas y Pruebas

### `BE-07` · API de Pedidos de Venta y Máquina de Estados (`RF-050`, `RF-052`, `RF-053`, `RF-055`)
- **Labels:** `hito-3`, `backend`, `orders`
- **Descripción:**
  Implementar la gestión de pedidos de venta con estructura cabecera-detalle (`PedidoVenta` / `ItemPedido`), registro de número de factura externa y máquina de estados controlada (`Pendiente` $\rightarrow$ `Pagado` $\rightarrow$ `Procesando` $\rightarrow$ `Enviado` / `Cancelado`) con impacto transaccional en inventario.
- **Checklist de implementación:**
  - [x] Crear migraciones y modelos `pedidos_venta` (`comprador_id`, `nodo_origen_id`, `fecha_entrega`, `numero_factura`, `estado`, `total`) e `items_pedido` (`pedido_venta_id`, `descripcion`, `qq_solicitados`, `precio_qq`, `subtotal`).
  - [x] Implementar `POST /api/pedidos` creando cabecera e ítems en estado `Pendiente` dentro de `DB::transaction()`, incluyendo alerta si `qq_solicitados > stock_disponible` (`RF-051`).
  - [x] Implementar `PUT /api/pedidos/{id}/estado` validando transiciones permitidas: al pasar a `Procesando` descuenta stock en `movimientos_inventario`; al pasar a `Enviado` registra entrega y dispara cuenta por cobrar; al pasar a `Cancelado` ejecuta rollback automático de inventario si ya había descontado stock.
  - [x] Implementar `PATCH /api/pedidos/{id}/factura` para registrar el `numero_factura` emitido externamente (`RF-055`).
- **Criterios de verificación:**
  - **Given** un pedido de `50 qq` en estado `Pendiente`, **When** avanza a `Procesando` mediante `PUT /api/pedidos/{id}/estado`, **Then** el stock disponible se reduce en `50.00 qq` atómicamente.
  - **Given** el mismo pedido en estado `Procesando`, **When** cambia a `Cancelado`, **Then** se genera una reversa de inventario restaurando los `50.00 qq` al stock.

---

### `BE-08` · API de Cuentas por Pagar/Cobrar y Movimientos Inmutables (`RF-060` a `RF-064`)
- **Labels:** `hito-3`, `backend`, `finance`
- **Descripción:**
  Implementar el subsistema financiero exclusivo del rol `Jefe` con generación automática de cuentas por pagar (al confirmar precio de recepción) y cuentas por cobrar (al confirmar entrega de pedido), registro de abonos parciales o totales e inmutabilidad estricta (prohibido `DELETE`, solo reversas con motivo).
- **Checklist de implementación:**
  - [x] Crear migraciones y modelos `cuentas_financieras` (`tipo`: `por_pagar`/`por_cobrar`, `entidad_type`, `entidad_id`, `origen_type`, `origen_id`, `monto_total`, `saldo_pendiente`, `estado`) y `movimientos_financieros` (`cuenta_id`, `tipo`: `pago`/`cobro`/`reversa`, `monto`, `metodo`: `efectivo`/`transferencia`, `motivo`, `user_id`). `cuentas_financieras` ya existía desde BE-04 y se reutilizó.
  - [x] Bloquear físicamente el borrado en el modelo `MovimientoFinanciero` (evento `deleting` lanza excepción HTTP 403/405) y eliminar ruta `DELETE`.
  - [x] Implementar `POST /api/finanzas/movimientos` (solo `Jefe`) para registrar pagos/cobros parciales o totales recalculando `saldo_pendiente` dentro de `DB::transaction()`.
  - [x] Implementar `POST /api/finanzas/movimientos/{id}/reversar` exigiendo `motivo` obligatorio y restaurando el saldo de la cuenta.
  - [x] Implementar `GET /api/finanzas/saldos` mostrando deuda acumulada por finquero y por comprador.
- **Criterios de verificación:**
  - **Given** un finquero con dos cuentas por pagar pendientes de `$300` y `$200`, **When** se registra un pago parcial de `$200` en efectivo, **Then** el saldo individual de esa cuenta queda en `$100` y el saldo total del finquero en `$300`.
  - **Given** un movimiento financiero registrado, **When** se intenta eliminar o se solicita una reversa sin motivo, **Then** la API rechaza la operación; al enviar motivo válido, crea un movimiento de reversa y restaura el saldo.

---

### `BE-09` · Job Asíncrono de Comprobante PDF / Notificación (`RF-056`)
- **Labels:** `hito-3`, `backend`, `queues`
- **Descripción:**
  Configurar el sistema de colas de Laravel utilizando el driver `database` sobre PostgreSQL (sin requerir Redis) y despachar un trabajo en segundo plano (`GenerarComprobantePedidoJob`) al confirmar entregas o pagos, generando un comprobante PDF descargable y registro de notificación sin bloquear la respuesta HTTP.
- **Checklist de implementación:**
  - [x] Configurar `QUEUE_CONNECTION=database` en `.env` y verificar tabla `jobs` en PostgreSQL.
  - [x] Instalar paquete ligero de PDF (`barryvdh/laravel-dompdf`) y crear plantilla HTML limpia de comprobante de pedido/liquidación.
  - [x] Crear `GenerarComprobantePedidoJob` que renderiza el PDF en `storage/app/comprobantes/` y actualiza la ruta del archivo en el pedido.
  - [x] Despachar el job de forma asíncrona al confirmar entrega (`Enviado`) y exponer `GET /api/pedidos/{id}/comprobante` para su descarga.
- **Criterios de verificación:**
  - **Given** un pedido confirmado como `Enviado`, **When** finaliza la petición `PUT /api/pedidos/{id}/estado`, **Then** la API responde inmediatamente (`HTTP 200`) y el job queda encolado en PostgreSQL.
  - **Given** el job encolado, **When** se ejecuta `php artisan queue:work --once`, **Then** el archivo PDF se genera en disco y queda disponible para descarga.

---

### `BE-10` · Suite de Pruebas de Integración y Aislamiento (`RNF-001`, `RNF-010`)
- **Labels:** `hito-3`, `backend`, `testing`, `security`
- **Descripción:**
  Crear la batería de pruebas automatizadas (`Pest` / `PHPUnit`) que valide el flujo operativo completo de extremo a extremo y certifique cero filtraciones de datos entre tenants en los endpoints principales.
- **Checklist de implementación:**
  - [x] Crear test de aislamiento cruzado (`TenantIsolationTest`): `Tenant B` intenta leer, editar o cambiar estado de órdenes, recepciones, viajes, pedidos y cuentas de `Tenant A` recibiendo `404`.
  - [x] Crear test de permisos por rol (`RoleAuthorizationTest`): `Recolector` intenta aprobar precio de recepción o registrar pago recibiendo `403`.
  - [x] Crear test de flujo end-to-end (`AcopioVentaFlowTest`): Orden $\rightarrow$ Recepción $\rightarrow$ Precio Final $\rightarrow$ Viaje con merma $\rightarrow$ Pedido `Procesando` $\rightarrow$ `Cancelado` (rollback stock) $\rightarrow$ Nuevo Pedido `Enviado` $\rightarrow$ Pago parcial y reversa.
- **Criterios de verificación:**
  - **Given** la suite completa en `tests/Feature/`, **When** se ejecuta `php artisan test`, **Then** el 100 % de las pruebas pasan en verde sin errores ni fugas entre tenants.

---

### `FE-03` · Vistas React de Pedidos (Máquina de Estados) y Control Financiero (`WF-05`, `WF-06`)
- **Labels:** `hito-3`, `frontend`, `ui-design`
- **Descripción:**
  Completar el Frontend SPA en React con la gestión de pedidos de venta (cabecera-detalle, stepper visual numerado de estados `01` a `04`, registro de factura y descarga de comprobante PDF) y el módulo financiero exclusivo del Jefe (`WF-06`) para saldos, abonos y reversas auditadas.
- **Checklist de implementación:**
  - [x] Implementar `WF-05` (Pedidos de venta) con formulario maestro-detalle (`PedidoVenta` + múltiples `ItemPedido`), advertencia de stock insuficiente y stepper horizontal numerado (`01 Pendiente` $\rightarrow$ `02 Pagado` $\rightarrow$ `03 Procesando` $\rightarrow$ `04 Enviado`) más botón `Cancelar` en `#D9534F`.
  - [x] Añadir en `WF-05` formulario rápido para guardar N° de factura externa y botón de descarga del comprobante PDF generado por el worker.
  - [x] Implementar `WF-06` (Control financiero del Jefe) con pestañas de `Cuentas por Pagar (Finqueros)` y `Cuentas por Cobrar (Compradores)`, saldos agrupados en `tabular-nums`, modal/formulario de pago (`Efectivo` / `Transferencia`) y acción de reversa con campo de motivo obligatorio.
- **Criterios de verificación:**
  - **Given** un pedido en estado `Pendiente` en `WF-05`, **When** el usuario avanza los estados desde la UI y descarga el comprobante tras ejecutar el worker, **Then** el stepper refleja cada cambio y abre el PDF generado.
  - **Given** una cuenta por pagar activa en `WF-06`, **When** el Jefe registra un abono parcial y posteriormente reversa un movimiento con motivo, **Then** los saldos y el historial inmutable se actualizan correctamente.
