# Wireframes de Baja Fidelidad (Frontend SPA)

> Versión 0.2 · 04/12/2026 · Alineado con `RF-001` a `RF-072`, `RNF-004` y `RNF-005`

Esquemas estructurales de las vistas principales de la aplicación SPA que consumen la API RESTful de Laravel. Priorizan alto contraste, formularios cortos en campo (< 60 s) y visibilidad clara de estados financieros y logísticos.

---

## WF-01: Inicio de Sesión y Contexto Multitenant (`RF-001`, `RF-004`)

Pantalla de entrada *Stateless* que solicita credenciales y obtiene el token JWT/Sanctum con el `tenant_id` vinculado.

```text
+------------------------------------------+
|          ACOPIO MAÍZ · SAAS              |
|     Gestión Logística y Financiera       |
+------------------------------------------+
|                                          |
|  Correo electrónico                      |
|  [ jefe@asociacion-sd.ec              ]  |
|                                          |
|  Contraseña                              |
|  [ ••••••••••••                       ]  |
|                                          |
|  [        INICIAR SESIÓN (JWT)        ]  |
|                                          |
|  --------------------------------------  |
|  * El tenant y rol se resuelven          |
|    automáticamente desde el token.       |
+------------------------------------------+

```

---

## WF-02: Panel Principal del Jefe (`RF-040`, `RF-063`, `RF-065`)

Vista consolidada para el rol **Jefe / Administrador**. Muestra métricas clave de stock, cuentas por pagar/cobrar y accesos directos.

```text
+------------------------------------------------------------------------+
| [≡] Asoc. Obreros Sto. Domingo (Tenant #01)      [Rol: JEFE]  [Salir]  |
+------------------------------------------------------------------------+
|  RESUMEN OPERATIVO                                                     |
|  +----------------------+ +--------------------+ +------------------+  |
|  | STOCK DISPONIBLE     | | POR PAGAR (FINCAS) | | POR COBRAR       |  |
|  |      420.50 qq       | |     $ 3,450.00     | |    $ 5,120.00    |  |
|  | Acopio: 300 | Ruta:120| | 4 finqueros pend.  | | 2 entregas pend. |  |
|  +----------------------+ +--------------------+ +------------------+  |
|                                                                        |
|  ALERTAS Y PENDIENTES DE APROBACIÓN (RF-022 / RF-026)                  |
|  +------------------------------------------------------------------+  |
|  | [!] Recepción #104 - Finca La Esperanza (45 qq | 14% hum | 1.5%) |  |
|  |     Precio sugerido: $18.20/qq  -->  [ Confirmar Precio Final ]  |  |
|  +------------------------------------------------------------------+  |
|                                                                        |
|  ACCIONES RÁPIDAS                                                      |
|  [ + Orden Recolección ]  [ + Nuevo Viaje ]  [ + Pedido Venta ]        |
|  [ Registrar Pago / Cobro ]  [ Config. Precios ($17.45 - $19.61) ]     |
+------------------------------------------------------------------------+

```

---

## WF-03: Registro de Recepción en Finca — Móvil 360px (`CU-01`, `RF-021`, `RNF-004`, `RNF-005`)

Diseñado específicamente para pantallas móviles de gama baja (`360 px`) con botones grandes y captura rápida por el **Recolector** (sin acceso a confirmación de precio final ni saldos).

```text
+----------------------------------+
| [<] Recepción en Finca   [360px] |
| Tenant: Asoc. Sto. Domingo       |
+----------------------------------+
| Orden: #OR-089 (Pendiente)       |
| Finca: El Mirador (La Concordia) |
| Finquero: Juan Pérez             |
| Estimado: 60.00 qq               |
+----------------------------------+
| Cantidad real recibida (qq) *    |
| [ 58.50                        ] |
|                                  |
| Humedad (%) *    Impurezas (%) * |
| [ 13.5       ]   [ 1.2         ] |
|                                  |
| Fecha y hora real de captura *   |
| [ 2026-12-04  09:42            ] |
| (Editable si no hubo señal)      |
|                                  |
| Observaciones (Opcional)         |
| [ Grano limpio, sacos pesados  ] |
|                                  |
| +------------------------------+ |
| |     GUARDAR RECEPCIÓN        | |
| +------------------------------+ |
| * El precio final será validado  |
|   por el Jefe (RF-022).          |
+----------------------------------+

```

---

## WF-04: Consolidación de Viaje y Control de Carga (`RF-031`, `RF-032`, `RF-033`)

Pantalla para armar el recorrido del camión con múltiples recepciones, alertar sobre exceso de capacidad y registrar el cierre con cálculo automático de merma.

```text
+------------------------------------------------------------------------+
| [<] Viaje #VJ-024 · Camión: PBA-4521 (Capacidad: 150.00 qq)            |
+------------------------------------------------------------------------+
| Conductor: Carlos M.       | Estado: [ EN RUTA ]   | Fecha: 04/12/2026 |
|                                                                        |
| INDICADOR DE CARGA ACUMULADA (RF-032)                                  |
| [########################################------] 162.00 / 150.00 qq    |
| [!] ADVERTENCIA: La carga excede la capacidad del camión en 12.00 qq.  |
|                                                                        |
| RECEPCIONES ASIGNADAS AL VIAJE                                         |
| +--------------------------------------------------------------------+ |
| | ID   | Finca              | Cant. (qq) | Humedad | Impurezas       | |
| |------|--------------------|------------|---------|-----------------| |
| | #102 | Finca San José     |   60.00 qq |  13.0 % |   1.0 %         | |
| | #103 | Finca La Unión     |   43.50 qq |  14.2 % |   1.5 %         | |
| | #104 | Finca El Mirador   |   58.50 qq |  13.5 % |   1.2 %         | |
| +--------------------------------------------------------------------+ |
| [ + Agregar Recepción ]   [ + Registrar Gasto (Combustible/Peones) ]   |
|                                                                        |
| CIERRE DE VIAJE Y MERMA (RF-033)                                       |
| Peso entregado en destino (qq): [ 159.50 ]   Merma calculada: 2.50 qq  |
|                                              [ Cerrar Viaje y Stock ]  |
+------------------------------------------------------------------------+

```

---

## WF-05: Pedido de Venta y Máquina de Estados (`CU-02`, `RF-050` a `RF-056`)

Vista cabecera-detalle (`PedidoVenta` / `ItemPedido`) que refleja el flujo de estados controlado de la API RESTful y el despacho de trabajos asíncronos (PDF/Notificación).

```text
+------------------------------------------------------------------------+
| [<] Pedido de Venta #PV-041                   Estado: [ PROCESANDO ]   |
+------------------------------------------------------------------------+
| Comprador: Avícola El Oro S.A.         | Fecha entrega: 05/12/2026     |
| Punto entrega: Bodega Km 14            | Stock disp.:   300.00 qq      |
|                                                                        |
| FLUJO DE ESTADOS (PUT /api/pedidos/41/estado)                          |
| ( Pendiente ) --> ( Pagado ) --> [ PROCESANDO ] --> ( Enviado )        |
|                                                  \-> [ Cancelar (Undo) ]|
|                                                                        |
| DETALLE DE ÍTEMS DEL PEDIDO                                            |
| +--------------------------------------------------------------------+ |
| | Descripción              | Cant. (qq) | Precio/qq | Subtotal       | |
| |--------------------------|------------|-----------|----------------| |
| | Maíz amarillo seco grado1|  120.00 qq |  $ 19.20  |   $ 2,304.00   | |
| +--------------------------------------------------------------------+ |
|                                                                        |
| FACTURACIÓN Y PROCESOS EN SEGUNDO PLANO (RF-055 / RF-056)              |
| N° Factura Externa: [ 001-002-00004589 ]  [ Guardar N° Factura ]       |
| Cola (Laravel Job): [✓] Comprobante PDF generado   [ Descargar PDF ]   |
|                     [✓] Notificación enviada al comprador              |
+------------------------------------------------------------------------+

```

---

## WF-06: Control de Dinero y Saldos (`RF-060` a `RF-065`)

Vista exclusiva del **Jefe** para gestionar cuentas por pagar/cobrar, registrar abonos en efectivo o transferencia y ejecutar reversas auditadas sin borrado físico.

```text
+------------------------------------------------------------------------+
| [<] Control Financiero · Saldos y Movimientos (Solo Jefe)              |
+------------------------------------------------------------------------+
| Pestañas: [ Cuentas por Pagar (Finqueros) ]  |  Cuentas por Cobrar     |
|                                                                        |
| SALDO PENDIENTE: Finquero Juan Pérez  -->  Total Deuda: $ 1,050.00     |
| +--------------------------------------------------------------------+ |
| | Cuenta | Origen        | Total     | Pagado   | Saldo     | Acción | |
| |--------|---------------|-----------|----------|-----------|--------| |
| | #CXP-12| Recepción #98 | $ 600.00  | $ 200.00 | $ 400.00  | [Pagar]| |
| | #CXP-19| Recepción #104| $ 650.00  | $   0.00 | $ 650.00  | [Pagar]| |
| +--------------------------------------------------------------------+ |
|                                                                        |
| REGISTRAR PAGO PARCIAL O TOTAL (RF-062)                                |
| Cuenta: [ #CXP-12 ]  Monto ($): [ 400.00 ]  Método: [ Efectivo v ]     |
|                                             [ Registrar Movimiento ]   |
|                                                                        |
| HISTORIAL INMUTABLE DE MOVIMIENTOS (RF-064 / RNF-007)                  |
| - 03/12 14:10 | Pago #M-55 | -$200.00 | Efectivo | Por: Jefe           |
|                                              [ Reversar con Motivo ]   |
+------------------------------------------------------------------------+

```
