# Glosario del proyecto

Separa los términos del negocio de los técnicos. Si una palabra significa cosas distintas para el cliente y para el equipo, se aclara aquí.

## Términos del negocio

| Término | Significado |
|---|---|
| Asociación | Organización de obreros que compra maíz a finqueros y lo vende a compradores. Es el cliente del sistema y su primer tenant. |
| Jefe | Persona de la asociación que coordina por llamadas y maneja el dinero. Es el único que negocia y decide sobre precios y dinero (a validar su alcance exacto). |
| Recolector (obrero) | Persona que va a la finca, recibe y pesa el maíz. |
| Finquero | Productor que vende maíz a la asociación. |
| Comprador | Cliente al que la asociación vende el maíz. |
| Finca | Nodo de tipo finca: lugar donde el finquero entrega el maíz. |
| Nodo | Lugar físico del tenant: finca, centro de acopio, bodega o punto de venta. |
| Territorio | Provincia, cantón y parroquia (catálogo compartido). |
| Orden de recolección | Acuerdo previo de recoger una cantidad estimada de maíz en una finca, para una fecha prevista. |
| Recolección | Compra de maíz a un finquero en su finca. |
| Recepción | Registro real de lo recibido en la finca: cantidad en qq, humedad, impurezas y precio final. |
| Viaje | Recorrido de un camión que recoge de una o más fincas y entrega en un destino. |
| Pedido de venta | Solicitud de un comprador por una cantidad de maíz a un precio y fecha de entrega. |
| Despacho | Salida del maíz hacia el comprador; descuenta el stock. |
| Merma | Diferencia entre lo recibido en las fincas y lo entregado al destino. |
| Cuenta por pagar | Deuda de la asociación con un finquero por una recepción. |
| Cuenta por cobrar | Deuda de un comprador con la asociación por una entrega. |
| Quintal (qq) | Unidad de peso del comercio de grano. Equivalencia a confirmar con el cliente (comúnmente 100 libras). |
| Humedad | Porcentaje de agua del grano; afecta calidad y precio (a validar). |
| Impurezas | Porcentaje de materia ajena al grano; junto con la humedad ajusta el precio. |
| Precio base | Precio de referencia por qq: $17,45 para grano con 13 % de humedad y 1 % de impurezas, entregado en bodega del vendedor (según respuestas del cliente). |
| Piso / techo | Límites inferior ($17,45) y superior ($19,61) del precio por qq, según respuestas del cliente. Si son un precio oficial regulado, está por confirmar. |

## Términos técnicos

| Término | Significado |
|---|---|
| Tenant | Organización cliente del sistema, con sus datos aislados. Aquí: la asociación. |
| Multitenant | Un mismo sistema atiende a varios tenants sin mezclar sus datos. |
| SRS | Software Requirements Specification: documento maestro de requerimientos. |
| RF / RNF | Requerimiento funcional (qué hace) / no funcional (qué tan bien lo hace). |
| MoSCoW | Priorización: MUST, SHOULD, COULD, WON'T. |
| MVP | Primera entrega con lo mínimo que aporta valor. |
| ADR | Architecture Decision Record: registro de una decisión de arquitectura. |
| Eloquent | ORM de Laravel que mapea tablas a modelos (patrón Active Record). |
