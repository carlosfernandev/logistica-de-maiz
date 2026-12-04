# Preguntas abiertas y decisiones de validación

> Versión 0.1 (borrador) · 03/12/2026 · Parte del [SRS](srs.md), sección 10

Registro de las preguntas planteadas al cliente durante el levantamiento inicial, sus respuestas y las implicaciones directas sobre el alcance de la versión 1.

## Resumen de decisiones derivadas (impacto en v1)

A partir de las respuestas del cliente se establecen los siguientes límites operativos para la primera versión:

- **Anticipos a finqueros:** Quedan **fuera de alcance en la v1** (el cliente confirmó que no adelanta dinero antes de recoger).
- **Crédito a compradores:** Queda **fuera de alcance en la v1** (los compradores pagan al momento de la entrega).
- **Emisión de factura electrónica:** Queda **fuera de alcance en la v1**; el sistema únicamente registra el número de factura emitida externamente (`RF-055`).
- **Modo sin conexión (PWA):** Baja de prioridad a `COULD` como mejora futura (`RNF-003`). En v1 se cubre registrando la fecha y hora reales de forma diferida (`RF-021`).
- **Gobernanza financiera:** El **Jefe** es el único actor autorizado para negociar precios y autorizar movimientos de dinero, sin reemplazo operativo (`RF-003` pendiente de actualizar, `RF-022`).

## Cuestionario de validación

| ID | Pregunta | Respuesta del cliente | Estado e impacto en el SRS |
|---|---|---|---|
| PA-01 | ¿Cuántas personas usan el sistema y con qué dispositivos? ¿Hay señal en las fincas donde recogen? | «Varias personas van en un camión, eso es transparente. A veces no hay señal en las fincas (PWA, queda como mejora futura)». | **Parcialmente resuelta (a validar):** La frase *«eso es transparente»* sugiere que recolectores y conductores podrían no requerir cuentas individuales si el jefe centraliza el registro, o que comparten dispositivo en ruta. Requiere confirmación antes de cerrar `RF-002`. La falta de señal pasa `RNF-003` a `COULD`. |
| PA-02 | ¿Cómo se acuerda hoy el precio: fijo, por día, por humedad, por finca? | **Piso:** $17,45 / qq · **Techo:** $19,61 / qq · **Promedio referencial:** $18,53 / qq. **El ajuste es por humedad e impurezas**, no por finca. El precio base de $17,45 corresponde a grano con **13 % de humedad y 1 % de impurezas**, entregado en **bodega del vendedor**. | **Resuelta:** Incorporado en `RF-025` (configuración de piso, techo y precio base) y `RF-026` (advertencia fuera de rango). |
| PA-03 | ¿Se paga siempre en efectivo en la finca o hay pagos diferidos y transferencias? | «Pueden ser efectivo o transferencia». | **Resuelta:** Cubierto en `RF-062` (métodos de pago: efectivo o transferencia). |
| PA-04 | ¿El jefe adelanta dinero a los finqueros antes de recoger? | «No». | **Resuelta:** Se descartan los anticipos en la v1; las cuentas por pagar nacen únicamente tras la recepción (`RF-060`). |
| PA-05 | ¿Los compradores pagan al entregar o a crédito? | «Al entregar». | **Resuelta:** Se descarta la gestión de carteras de crédito en la v1; la cuenta por cobrar se genera al confirmar la entrega (`RF-061`). |
| PA-06 | ¿Existen mermas o descuentos por humedad e impurezas, y cómo se calculan? | «Eso es más bien una negociación directa entre el jefe y el comprador, ambos llegan a un acuerdo pero no se lleva una guía estricta». | **Resuelta:** No se implementa tabla automática de castigo/penalización por humedad o impurezas en v1. El precio final se ingresa manualmente tras acuerdo (`RF-022`) y la merma física se calcula por diferencia de peso (`RF-033`). |
| PA-07 | ¿Qué documentos exige hoy un comprador (guía, factura, comprobante)? | «Factura». | **Resuelta (alcance limitado):** Se incorpora `RF-055` para registrar el número de factura en el pedido de venta. La emisión electrónica ante el SRI sigue fuera de v1. |
| PA-08 | ¿Qué pasa si el jefe no está disponible: otra persona toma decisiones de dinero? | «El jefe es el único que debe negociar la toma de decisiones, no puede haber un reemplazo». | **Resuelta:** Motiva la actualización pendiente en `RF-003` y refuerza que `RF-022` (confirmación de precio final) sea exclusivo del rol Jefe. |
| PA-09 | Aplicar 5 porqués a N-02: ¿el problema real es el control del dinero, la confianza con finqueros o el cálculo de ganancia? | «Control de dinero». | **Parcialmente resuelta:** Confirma que el núcleo del MVP es la trazabilidad de cuentas por pagar/cobrar y saldos (`RF-060` a `RF-065`). Los 4 niveles restantes de los 5 porqués siguen pendientes. |

## Puntos pendientes por confirmar antes de pasar a diseño

1. **Equivalencia del quintal (qq):** Confirmar si el tenant opera estrictamente con 100 libras (45,36 kg) o si existe variación local.
2. **Usuarios en campo (`PA-01`):** Definir si los roles *Recolector* y *Conductor* tendrán credenciales propias en la v1 o si toda la operación se registra desde la sesión del *Jefe*.
3. **Regulación oficial de precios:** Verificar si los valores $17,45 y $19,61 corresponden a bandas oficiales del Ministerio de Agricultura y Ganadería (MAG) de Ecuador.
4. **Ley Orgánica de Protección de Datos Personales (LOPDP):** Confirmar el alcance legal aplicable al registro de nombres, teléfonos y ubicaciones de finqueros (`RNF-011`).