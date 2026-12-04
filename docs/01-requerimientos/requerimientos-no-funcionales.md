# Requerimientos no funcionales (RNF)

> Versión 0.2 · 04/12/2026 · Parte del [SRS](srs.md), sección 5

## Resumen

13 requerimientos: 5 MUST, 7 SHOULD, 1 COULD.

## Requerimientos

| ID | Categoría | Descripción | Prioridad | Verificación |
|---|---|---|---|---|
| RNF-001 | Seguridad (aislamiento) | El sistema deberá impedir que un usuario de un tenant lea o modifique datos de otro tenant mediante filtrado estricto a nivel de fila en PostgreSQL y Middleware de contexto JWT. | MUST | Pruebas de integración con 2 tenants sobre el 100 % de los endpoints: 0 filtraciones. |
| RNF-002 | Seguridad | El sistema deberá bloquear una cuenta o token tras 5 intentos fallidos de inicio de sesión en 10 minutos. | SHOULD | Prueba automatizada del bloqueo. |
| RNF-003 | Fiabilidad (sin conexión) | El sistema deberá permitir registrar recepciones sin conexión en el cliente SPA y sincronizarlas al recuperar señal, sin pérdida de datos. | COULD (mejora futura) | Modo avión, registrar 20 recepciones, reconectar: 20 sincronizadas. |
| RNF-004 | Usabilidad | Un recolector deberá registrar una recepción en menos de 60 segundos tras 15 minutos de explicación. | SHOULD | Prueba con 3 usuarios reales. |
| RNF-005 | Portabilidad | El cliente SPA deberá funcionar en navegador móvil Android con pantalla de 360 px de ancho. | SHOULD | Prueba manual en 2 dispositivos de gama baja. |
| RNF-006 | Rendimiento | Los endpoints RESTful de listado deberán responder en menos de 800 ms (p95) con 10 tenants y 50.000 órdenes por tenant en PostgreSQL. | SHOULD | Prueba de carga. |
| RNF-007 | Auditoría | Todo cambio sobre dinero y stock deberá registrar usuario, fecha y valor anterior. | MUST | Modificar un registro y revisar el historial. |
| RNF-008 | Disponibilidad | El sistema deberá estar disponible el 99 % del tiempo entre 05:00 y 20:00 (hora de Ecuador) cada mes. | SHOULD | Monitoreo mensual. |
| RNF-009 | Respaldo | El sistema deberá hacer una copia diaria de PostgreSQL con restauración probada (pérdida máxima de 24 h, recuperación en 4 h). | SHOULD | Simulacro de restauración. |
| RNF-010 | Mantenibilidad (organizacional) | Cada RF deberá tener al menos una prueba de integración automatizada. | SHOULD | Revisión de la matriz de trazabilidad. |
| RNF-011 | Externo (legal) | El sistema deberá cumplir la normativa ecuatoriana de protección de datos personales respecto a los datos de finqueros. | MUST | Revisión legal. |
| RNF-012 | Concurrencia e integridad ACID | Todas las operaciones transaccionales que modifiquen múltiples entidades (recepciones, despachos, estados de pedido, inventario y movimientos financieros) deberán ejecutarse dentro de transacciones SQL atómicas en PostgreSQL con integridad referencial estricta. | MUST | Prueba de fallo simulado a mitad de transacción: rollback completo sin datos huérfanos. |
| RNF-013 | Interoperabilidad (API Stateless) | El backend deberá exponer una API RESTful sin estado con comunicación exclusiva en formato JSON, rutas idempotentes y códigos de estado HTTP estándar (`200`, `201`, `401`, `403`, `404`, `422`). | MUST | Validación de contratos JSON y pruebas de endpoints REST. |
