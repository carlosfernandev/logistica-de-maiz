# Casos de prueba de integración y aceptación

> Versión 0.1 (borrador) · 04/12/2026 · Complemento de la [Matriz de trazabilidad](matriz-de-trazabilidad.md)

Especificación de los casos de prueba clave derivados de los criterios de verificación del SRS y de las reglas críticas del negocio. Se implementarán como pruebas automatizadas (`Pest` / `PHPUnit`) conforme a `RNF-010`.

## Seguridad y Multitenancy

### CP-001 / CP-RNF-001: Aislamiento estricto entre tenants
- **Requerimientos:** `RF-001`, `RNF-001`
- **Precondición:** Existen `Tenant A` (con fincas, órdenes y saldos registrados) y `Tenant B` recién creado.
- **Pasos:**
  1. Iniciar sesión como Jefe de `Tenant B`.
  2. Consultar los listados de nodos, recepciones, pedidos y movimientos financieros.
  3. Intentar acceder por URL/ID directo (`GET` y `PUT`) a una recepción perteneciente a `Tenant A`.
- **Resultado esperado:** Los listados de `Tenant B` aparecen vacíos y el acceso directo al ID de `Tenant A` devuelve `404 Not Found` (0 filtraciones).

### CP-003: Restricción de acceso por rol
- **Requerimientos:** `RF-002`, `RF-003`
- **Precondición:** Usuario autenticado con rol `Recolector`.
- **Pasos:**
  1. Intentar consultar los saldos pendientes de finqueros o registrar un pago financiero.
- **Resultado esperado:** El sistema deniega la operación con estado `403 Forbidden`.

## Recolección y Precios

### CP-022: Cálculo de total a pagar al confirmar precio final
- **Requerimientos:** `RF-021`, `RF-022`, `RF-060`
- **Precondición:** Recepción registrada por `40 qq` con `13 %` de humedad y `1 %` de impurezas.
- **Pasos:**
  1. Como Jefe, confirmar el precio final en `$15,00 / qq` (o `$18,00 / qq` dentro de banda).
- **Resultado esperado:** El sistema calcula un total de `$600,00` (para `$15,00`) y genera la cuenta por pagar correspondiente al finquero.

### CP-026: Advertencia por precio fuera de piso/techo
- **Requerimientos:** `RF-025`, `RF-026`
- **Precondición:** Tenant configurado con piso `$17,45` y techo `$19,61`.
- **Pasos:**
  1. Intentar confirmar un precio final de `$20,00 / qq` en una recepción.
- **Resultado esperado:** El sistema muestra una advertencia visible indicando que el precio supera el techo configurado (`$19,61`), permitiendo registrar con confirmación explícita del Jefe.

## Camiones, Viajes e Inventario

### CP-032: Advertencia por exceso de capacidad del camión
- **Requerimientos:** `RF-030`, `RF-031`, `RF-032`
- **Precondición:** Camión registrado con capacidad de `100 qq`.
- **Pasos:**
  1. Crear un viaje asignando ese camión y vincular recepciones que suman `115 qq`.
- **Resultado esperado:** El sistema muestra la carga acumulada (`115 / 100 qq`) y despliega una advertencia de sobrepeso.

### CP-033: Cálculo de merma al cerrar viaje
- **Requerimientos:** `RF-033`
- **Precondición:** Viaje abierto con `100 qq` cargados desde fincas.
- **Pasos:**
  1. Cerrar el viaje registrando `98 qq` entregados en destino.
- **Resultado esperado:** El sistema cierra el viaje y calcula automáticamente una merma de `2 qq`.

### CP-051: Advertencia de pedido superior al stock disponible
- **Requerimientos:** `RF-040`, `RF-050`, `RF-051`
- **Precondición:** Stock disponible en bodega/acopio de `80 qq`.
- **Pasos:**
  1. Crear un pedido de venta por `120 qq`.
- **Resultado esperado:** El sistema emite una advertencia indicando que el pedido supera el stock disponible actual (`80 qq`).

## Dinero y Auditoría

### CP-062 / CP-063: Pagos parciales y saldo acumulado por finquero
- **Requerimientos:** `RF-060`, `RF-062`, `RF-063`
- **Precondición:** Finquero X posee dos cuentas por pagar pendientes: una por `$300,00` y otra por `$200,00`.
- **Pasos:**
  1. Consultar el saldo pendiente del Finquero X.
  2. Registrar un pago parcial en efectivo de `$200,00` sobre la primera cuenta.
  3. Consultar nuevamente el saldo pendiente.
- **Resultado esperado:** El saldo inicial muestra `$500,00`; tras el abono, la primera cuenta queda con saldo `$100,00` y el saldo total del finquero muestra `$300,00`.

### CP-064: Inmutabilidad y reversa de movimientos financieros
- **Requerimientos:** `RF-064`, `RNF-007`
- **Precondición:** Existe un pago registrado por `$200,00`.
- **Pasos:**
  1. Intentar eliminar el movimiento financiero (`DELETE`).
  2. Ejecutar una reversa indicando el motivo `"Error de digitación en monto"`.
- **Resultado esperado:** La eliminación física es rechazada; la reversa crea un contramovimiento auditado con usuario, fecha y motivo, restaurando el saldo anterior.