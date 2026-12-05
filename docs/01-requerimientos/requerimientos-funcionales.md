# Requerimientos funcionales (RF)

> Versión 0.2 · 04/12/2026 · Parte del [SRS](srs.md), sección 4

## Resumen

39 requerimientos: 25 MUST, 12 SHOULD, 2 COULD.

| Módulo | Sección | RF | Cantidad |
|---|---|---|---|
| Tenant, usuarios y roles | 4.1 | RF-001 a RF-004 | 4 |
| Territorios y nodos | 4.2 | RF-010 a RF-014 | 5 |
| Recolección (compra en finca) | 4.3 | RF-020 a RF-026 | 7 |
| Camiones y viajes | 4.4 | RF-030 a RF-034 | 5 |
| Inventario | 4.5 | RF-040 a RF-041 | 2 |
| Ventas y despacho | 4.6 | RF-050 a RF-056 | 7 |
| Dinero | 4.7 | RF-060 a RF-065 | 6 |
| Reportes | 4.8 | RF-070 a RF-072 | 3 |

## 4.1 Tenant, usuarios y roles

| ID | Descripción | Prioridad | Fuente | Criterio de verificación |
|---|---|---|---|---|
| RF-001 | El sistema deberá permitir crear un nuevo tenant (asociación) con nombre, RUC y contacto, sin cambios de código ni despliegue. | MUST | DP | Con el sistema en ejecución, crear un segundo tenant y comprobar que inicia vacío y sin acceso a los datos del primero. |
| RF-002 | El sistema deberá permitir al administrador crear usuarios con rol Jefe, Recolector o Conductor dentro de su tenant. | MUST | DP | Crear un usuario por rol e iniciar sesión con cada uno. |
| RF-003 | El sistema deberá restringir cada acción según el rol del usuario; solo el Jefe podrá confirmar precios finales y registrar pagos y cobros. | MUST | N-02 | Un recolector intenta confirmar un precio o ver saldos y recibe denegación (HTTP 403). |
| RF-004 | El sistema deberá autenticar a los usuarios mediante tokens sin estado (JWT / Sanctum) enviados en la cabecera HTTP e incluir la identidad del tenant activo en el contexto de la petición. | MUST | DP | Petición sin token válido devuelve HTTP 401; token válido resuelve el `tenant_id` correspondiente. |

## 4.2 Territorios y nodos

| ID | Descripción | Prioridad | Fuente | Criterio de verificación |
|---|---|---|---|---|
| RF-010 | El sistema deberá ofrecer un catálogo de provincias, cantones y parroquias de Ecuador compartido por todos los tenants. | MUST | DP | Consultar el catálogo desde dos tenants distintos y obtener los mismos datos. |
| RF-011 | El sistema deberá permitir registrar un nodo (finca, centro de acopio, bodega o punto de venta) con nombre, tipo, parroquia y coordenadas opcionales. | MUST | N-01 | Crear un nodo de cada tipo y verlo en el listado. |
| RF-012 | El sistema deberá permitir registrar un finquero con nombre y teléfono, asociado a una o más fincas. | MUST | N-01 | Crear finquero con 2 fincas y consultarlas. |
| RF-013 | El sistema deberá permitir registrar compradores con nombre, teléfono y punto de entrega. | MUST | N-04 | Crear comprador y verlo en el listado. |
| RF-014 | El sistema deberá permitir filtrar nodos por cantón y parroquia. | SHOULD | N-01 | Filtrar por La Concordia y obtener solo sus nodos. |

## 4.3 Recolección (compra en finca)

| ID | Descripción | Prioridad | Fuente | Criterio de verificación |
|---|---|---|---|---|
| RF-020 | El sistema deberá permitir al jefe crear una orden de recolección indicando finca, cantidad estimada en qq, fecha prevista y precio pactado por qq opcional. | MUST | N-01 | Crear orden y verla como pendiente. |
| RF-021 | El sistema deberá permitir al recolector registrar la recepción real con cantidad en qq, humedad (%), impurezas (%) y fecha y hora reales, aunque se ingresen después por falta de señal. | MUST | N-02, N-03 | Registrar recepción y verificar los valores guardados. |
| RF-022 | El sistema deberá permitir al jefe confirmar el precio final por qq de una recepción y calcular el total a pagar al finquero como cantidad por precio final. | MUST | N-02 | 40 qq a 15 de precio produce un total de 600. |
| RF-023 | El sistema deberá permitir cancelar una orden de recolección con motivo mientras no tenga recepción. | SHOULD | N-01 | Cancelar orden sin recepción: éxito. Con recepción: rechazo. |
| RF-024 | El sistema deberá mostrar las órdenes pendientes agrupadas por cantón. | SHOULD | N-01 | Crear órdenes en 3 cantones y verificar la agrupación. |
| RF-025 | El sistema deberá permitir al jefe configurar los parámetros de precio del tenant: precio base por qq (con 13 % de humedad y 1 % de impurezas, entregado en bodega del vendedor), piso y techo. | MUST | N-02 | Configurar piso 17,45 y techo 19,61 y verlos al registrar una recepción. |
| RF-026 | El sistema deberá advertir cuando el precio final por qq de una recepción quede fuera del rango entre el piso y el techo configurados y requerir una confirmación explícita adicional antes de guardarlo. | SHOULD | N-02 | Con techo de 19,61, enviar un precio de 20 y ver la advertencia sin guardar; confirmarlo expresamente para guardar el precio y crear la cuenta por pagar. |

## 4.4 Camiones y viajes

| ID | Descripción | Prioridad | Fuente | Criterio de verificación |
|---|---|---|---|---|
| RF-030 | El sistema deberá permitir registrar camiones con placa y capacidad en qq. | MUST | N-03 | Crear camión y verlo en el listado. |
| RF-031 | El sistema deberá permitir crear un viaje asignando camión y una o más recepciones, con conductor opcional seleccionado entre los conductores registrados del tenant. | MUST | N-03 | Crear viaje con 3 recepciones y conductor seleccionado; crear otro sin conductor y consultar “Sin especificar”. |
| RF-032 | El sistema deberá mostrar la carga acumulada del viaje frente a la capacidad del camión y advertir si la excede. | SHOULD | N-03 | Cargar más qq que la capacidad y ver la advertencia. |
| RF-033 | El sistema deberá permitir cerrar un viaje registrando el peso entregado y calcular la merma frente a la suma de recepciones. | SHOULD | N-03 | Recibido 98 de 100 qq: merma de 2 qq. |
| RF-034 | El sistema deberá permitir registrar gastos del viaje (combustible, peones) con monto y concepto. | SHOULD | N-05 | Registrar gasto y verlo en el viaje. |

## 4.5 Inventario

| ID | Descripción | Prioridad | Fuente | Criterio de verificación |
|---|---|---|---|---|
| RF-040 | El sistema deberá mantener el stock de maíz en qq por nodo y por viaje en tránsito mediante movimientos atómicos. | MUST | N-04 | Recepción más despacho produce el stock esperado. |
| RF-041 | El sistema deberá permitir ajustes de stock con motivo obligatorio. | SHOULD | N-03 | Ajuste sin motivo es rechazado. |

## 4.6 Ventas y despacho

| ID | Descripción | Prioridad | Fuente | Criterio de verificación |
|---|---|---|---|---|
| RF-050 | El sistema deberá permitir crear un pedido de venta con cabecera (comprador, fecha de entrega) y detalle de ítems (cantidad en qq, precio por qq), iniciando en estado `Pendiente`. | MUST | N-04 | Crear pedido con ítems y verlo en estado `Pendiente`. |
| RF-051 | El sistema deberá advertir cuando la cantidad de un pedido supere el stock disponible. | SHOULD | N-04 | Pedido mayor al stock muestra advertencia. |
| RF-052 | El sistema deberá gestionar las transiciones de estado del pedido de venta (`Pendiente`, `Pagado`, `Procesando`, `Enviado`, `Cancelado`), descontando el stock al despachar (`Procesando`/`Enviado`) y ejecutando reversa controlada (*Rollback*) de inventario si se cancela. | MUST | N-04 | Despachar 50 qq reduce el stock en 50 qq; cancelar un pedido procesado revierte el descuento de stock. |
| RF-053 | El sistema deberá registrar la entrega confirmada (`Enviado`/entregado) con la cantidad recibida por el comprador. | MUST | N-02 | Registrar entrega y verificar la cantidad recibida. |
| RF-054 | El sistema deberá permitir despachar un pedido en varios viajes. | COULD | N-04 | Un pedido con 2 viajes suma la cantidad total. |
| RF-055 | El sistema deberá permitir registrar el número de factura externa emitida a un comprador en el pedido de venta. | MUST | N-02 | Registrar un número de factura y verlo en el detalle del pedido. |
| RF-056 | El sistema deberá encolar trabajos en segundo plano (`Laravel Jobs/Queues`) para generar comprobantes en PDF y enviar notificaciones asíncronas tras confirmar pedidos o entregas sin bloquear la respuesta HTTP. | MUST | DP | Confirmar pedido devuelve respuesta HTTP inmediata y el worker genera el PDF y la notificación. |

## 4.7 Dinero

| ID | Descripción | Prioridad | Fuente | Criterio de verificación |
|---|---|---|---|---|
| RF-060 | El sistema deberá generar una cuenta por pagar al finquero al confirmar el precio final de una recepción. | MUST | N-02 | Confirmar precio de recepción y ver la cuenta por pagar creada. |
| RF-061 | El sistema deberá generar una cuenta por cobrar al comprador al confirmar una entrega. | MUST | N-02 | Confirmar entrega y ver la cuenta por cobrar creada. |
| RF-062 | El sistema deberá registrar pagos parciales o totales con fecha, monto y método (efectivo o transferencia). | MUST | N-02 | Pagar 200 de 500 deja saldo de 300. |
| RF-063 | El sistema deberá mostrar el saldo pendiente por finquero y por comprador. | MUST | N-02 | Dos cuentas de 300 y 200 muestran saldo de 500. |
| RF-064 | El sistema deberá impedir eliminar movimientos de dinero; solo se permitirá reversarlos con motivo. | MUST | N-02 | Intento de borrado es rechazado; la reversa queda registrada. |
| RF-065 | El sistema deberá mostrar al jefe el resumen de ingresos y egresos por rango de fechas. | SHOULD | N-02 | Totales coinciden con movimientos del rango. |

## 4.8 Reportes

| ID | Descripción | Prioridad | Fuente | Criterio de verificación |
|---|---|---|---|---|
| RF-070 | El sistema deberá generar un reporte de compras por finca, cantón y período. | SHOULD | N-05 | Comparar el total contra las recepciones del período. |
| RF-071 | El sistema deberá generar un reporte de ventas por comprador y período. | SHOULD | N-05 | Comparar el total contra los pedidos entregados. |
| RF-072 | El sistema deberá calcular el margen por viaje (ventas asignadas menos compras menos gastos). | COULD | N-05 | Caso con valores conocidos produce el margen esperado. |
