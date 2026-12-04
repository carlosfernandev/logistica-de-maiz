# Necesidades de los stakeholders

Primer eslabón de la cadena necesidad → requerimiento → especificación → diseño. Son **hipótesis a validar** con la técnica de los 5 porqués.

## Necesidades

| ID | Necesidad | Estado |
|---|---|---|
| N-01 | El jefe coordina las recolecciones por llamadas y no tiene un registro de qué finca prometió cuánto y para cuándo. | Hipótesis sin validar |
| N-02 | El jefe no sabe con exactitud cuánto debe a cada finquero ni cuánto le deben los compradores; el dinero se mueve sin registro verificable. | Validada parcialmente: el problema real es el control del dinero |
| N-03 | Al llenar un camión con maíz de varias fincas no se sabe cuánto lleva ni cuánto se pierde en el trayecto. | Hipótesis sin validar |
| N-04 | La asociación vende a varios compradores sin saber con certeza cuánto maíz tiene disponible. | Hipótesis sin validar |
| N-05 | No se puede comparar el margen por finca, comprador o viaje. | Hipótesis sin validar |

## Resultado del 5 porqués (parcial)

Para N-02 se preguntó si el problema real era el control del dinero, la confianza con los finqueros o el cálculo de ganancia. El cliente respondió: **control del dinero**. Los cinco porqués completos siguen pendientes.

## Requerimientos que cubren cada necesidad

Según la columna «Fuente» de los RF (ver [`requerimientos-funcionales.md`](requerimientos-funcionales.md)).

| Necesidad | Requerimientos |
|---|---|
| N-01 | RF-011, RF-012, RF-014, RF-020, RF-023, RF-024 |
| N-02 | RF-003, RF-021, RF-022, RF-025, RF-026, RF-053, RF-055, RF-060, RF-061, RF-062, RF-063, RF-064, RF-065 |
| N-03 | RF-021, RF-030, RF-031, RF-032, RF-033, RF-041 |
| N-04 | RF-013, RF-040, RF-050, RF-051, RF-052, RF-054 |
| N-05 | RF-034, RF-070, RF-071, RF-072 |

Los requerimientos con fuente «DP» (decisión del proyecto) no nacen de una necesidad del cliente: RF-001, RF-002 y RF-010.
