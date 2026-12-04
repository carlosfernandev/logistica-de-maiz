# Matriz de trazabilidad de requerimientos

> Versión 0.1 (borrador) · 04/12/2026 · Parte del [SRS](../01-requerimientos/srs.md), sección 9

Vincula cada necesidad del negocio (`N-xx`) o decisión de diseño (`DP`) con sus requerimientos funcionales (`RF-xxx`), módulos en Laravel, casos de prueba (`CP-xxx`) y su hito de entrega en el MVP.

## Matriz de trazabilidad

| Necesidad / Origen | RF | Módulo Laravel (propuesto) | Caso de prueba | Hito MVP |
|---|---|---|---|---|
| **DP** (Multitenancy y acceso) | `RF-001`, `RF-002`, `RF-003` | `Tenants`, `Users`, `Policies` | `CP-001`, `CP-003` | Hito 1 |
| **DP** (Catálogo territorial) | `RF-010` | `Territorios` (catálogo compartido) | `CP-010` | Hito 1 |
| **N-01** Planificación y registro de recolecciones | `RF-011`, `RF-012`, `RF-014`, `RF-020`, `RF-023`, `RF-024` | `Nodos`, `Finqueros`, `OrdenesRecoleccion` | `CP-011`, `CP-020`, `CP-023` | Hito 1 / Hito 2 |
| **N-02** Control del dinero (precios, cuentas y saldos) | `RF-003`, `RF-021`, `RF-022`, `RF-025`, `RF-026`, `RF-053`, `RF-055`, `RF-060` a `RF-065` | `Recepciones`, `PedidosVenta`, `Finanzas` | `CP-022`, `CP-026`, `CP-062`, `CP-063`, `CP-064` | Hito 2 / Hito 3 |
| **N-03** Control de carga de camiones y mermas | `RF-021`, `RF-030`, `RF-031`, `RF-032`, `RF-033`, `RF-041` | `Camiones`, `Viajes`, `Inventario` | `CP-031`, `CP-032`, `CP-033` | Hito 2 |
| **N-04** Conocer stock disponible para vender | `RF-013`, `RF-040`, `RF-050`, `RF-051`, `RF-052`, `RF-054` | `Compradores`, `Inventario`, `PedidosVenta` | `CP-040`, `CP-051`, `CP-052` | Hito 1 / Hito 2 / Hito 3 |
| **N-05** Comparar margen por finca, comprador o viaje | `RF-034`, `RF-070`, `RF-071`, `RF-072` | `Viajes` (gastos), `Reportes` | `CP-070`, `CP-072` | Post-MVP |

## Trazabilidad de requerimientos no funcionales críticos

| RNF | Atributo | Mecanismo de verificación | Caso de prueba |
|---|---|---|---|
| `RNF-001` | Aislamiento entre tenants | Pruebas de integración cruzadas en el 100 % de endpoints | `CP-RNF-001` |
| `RNF-002` | Bloqueo por fuerza bruta | Prueba automatizada de rate-limiting en login (5 fallos / 10 min) | `CP-RNF-002` |
| `RNF-007` | Auditoría de dinero y stock | Verificación de registro histórico (usuario, fecha, valor anterior) | `CP-RNF-007` |
| `RNF-010` | Cobertura de pruebas | Ejecución de suite `Pest`/`PHPUnit` en CI con al menos 1 test por RF | Suite CI |