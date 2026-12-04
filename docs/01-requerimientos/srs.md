# SRS: Sistema de Gestión de Acopio y Logística de Maíz

> Versión 0.2 · 04/12/2026 · Estructura basada en IEEE 830 / ISO 29148
> Fuente: descripción del caso por el autor del proyecto y lineamientos técnicos de `U3 T4 Caso Práctico Desarrollo integral del backend.pdf`.

## Mapa de este SRS

| Sección | Dónde está |
|---|---|
| 1 y 2 Introducción y descripción general | este archivo |
| 1.3 Glosario | [`glosario.md`](glosario.md) |
| 2.1 Necesidades | [`necesidades.md`](necesidades.md) |
| 3 Decisión de multitenancy | resumen aquí; detalle en [`../03-arquitectura/multitenancy.md`](../03-arquitectura/multitenancy.md) |
| 4 Requerimientos funcionales | [`requerimientos-funcionales.md`](requerimientos-funcionales.md) |
| 5 Requerimientos no funcionales | [`requerimientos-no-funcionales.md`](requerimientos-no-funcionales.md) |
| 6 Casos de uso | [`casos-de-uso/`](casos-de-uso/) |
| 7 Modelo de dominio y diagramas | [`../02-modelos/`](../02-modelos/) |
| 8 Priorización (MVP) | este archivo |
| 9 Matriz de trazabilidad | [`../04-pruebas/matriz-de-trazabilidad.md`](../04-pruebas/matriz-de-trazabilidad.md) |
| 10 Preguntas abiertas | [`preguntas-abiertas.md`](preguntas-abiertas.md) |
| 11 Notas hacia el diseño | [`../03-arquitectura/`](../03-arquitectura/) |

## 1. Introducción

### 1.1 Propósito

Este documento especifica los requerimientos de un motor transaccional SaaS de pedidos y logística para una asociación de obreros que recoge maíz en fincas, lo consolida en camiones y lo vende a compradores. Es el contrato de entendimiento compartido entre el cliente y el equipo técnico.

### 1.2 Alcance

El sistema permitirá registrar fincas, finqueros y compradores; planificar y registrar recolecciones; controlar la carga de camiones; mantener el stock; registrar ventas y despachos mediante una máquina de estados controlada; y llevar el control del dinero (por pagar y por cobrar).

Se construye como **servicio multitenant bajo una API RESTful sin estado (Stateless)**: la asociación es el primer tenant, pero el sistema deberá permitir crear nuevos tenants desde la versión 1, sin mezclar datos entre ellos.

**Fuera de alcance en la versión 1:** optimización automática de rutas, facturación electrónica ante el SRI, pasarelas de pago, aplicación para finqueros y compradores, contabilidad completa.

### 1.3 Glosario

Ver [`glosario.md`](glosario.md).

## 2. Descripción general

### 2.1 Necesidades de los stakeholders

Ver [`necesidades.md`](necesidades.md) (N-01 a N-05).

### 2.2 Actores

| Actor | Tipo | Rol en el sistema |
|---|---|---|
| Jefe | Primario | Crea órdenes de recolección y pedidos de venta, confirma precios finales, controla pagos y cobros, ve reportes. |
| Recolector | Primario | Registra la recepción del maíz en la finca. |
| Conductor | Primario | Consulta su viaje, confirma carga y entrega. |
| Administrador del tenant | Primario | Gestiona usuarios, camiones y nodos (puede ser el mismo jefe). |
| Finquero | Secundario | Entrega el maíz y recibe el pago; no usa el sistema en la v1. |
| Comprador | Secundario | Recibe el maíz y paga; no usa el sistema en la v1. |

### 2.3 Perspectiva del producto

El sistema opera bajo una arquitectura desacoplada donde un **Frontend SPA** consume exclusivamente mediante payloads **JSON** una **API RESTful en Laravel** respaldada por **PostgreSQL**.

Flujo principal del negocio:

1. El jefe acuerda por teléfono una recolección con un finquero.
2. El recolector va a la finca, pesa el maíz, mide humedad e impurezas y registra la recepción.
3. El jefe confirma el precio final de la recepción y el maíz se carga en un camión.
4. El camión entrega a un centro de acopio o directamente a un comprador.
5. Se registran los pagos al finquero, los cobros al comprador y las notificaciones/comprobantes en segundo plano.

### 2.4 Requerimientos de dominio e implícitos

- Las cantidades se manejan en quintales y las conversiones deben ser consistentes.
- El precio por quintal se rige por bandas configurables (piso $17,45 y techo $19,61; base $17,45 con 13 % de humedad y 1 % de impurezas) y ajuste por negociación directa.
- Gran parte de los pagos se realiza en efectivo o transferencia: el registro del dinero debe ser transaccional e inmutable.
- Los datos de finqueros son datos personales: aplica la normativa ecuatoriana de protección de datos.
- La facturación electrónica ante el SRI queda fuera de la v1; el sistema registra el número de factura externa y genera comprobantes internos en PDF de forma asíncrona.

### 2.5 Restricciones y supuestos

- **Arquitectura base:** API RESTful desacoplada (*Stateless*) en **Laravel** (actuando como controlador central) que se comunica vía **JSON** con un cliente **Frontend SPA**.
- **Persistencia:** Base de datos relacional **PostgreSQL** con integridad referencial nativa, migraciones versionadas deterministas y **ORM Eloquent**.
- **Seguridad:** Autenticación mediante tokens **JWT / Sanctum** en cabecera HTTP y aislamiento estricto por `tenant_id` mediante Middlewares y filtrado a nivel de fila.
- **Procesamiento asíncrono:** Uso de **Laravel Jobs / Queues (Workers)** para tareas no bloqueantes (notificaciones por correo y generación de PDF).

## 3. Decisión de modelado: multitenancy

- **Tenant = asociación.** No es el punto de venta ni el cantón.
- **Nodo** pertenece a un tenant y referencia un **Territorio** (provincia, cantón, parroquia).
- **Territorio** es un catálogo compartido de solo lectura.
- Los datos operativos de cada tenant se aíslan mediante `tenant_id` decodificado desde el token de autenticación e inyectado globalmente en Eloquent y PostgreSQL.

## 8. Priorización para la primera entrega (MVP)

1. **Hito 1:** Autenticación JWT/Sanctum, tenant, usuarios y roles (4.1), territorios, nodos, finqueros y compradores (4.2).
2. **Hito 2:** Recolección (4.3), camiones y viajes básicos (RF-030, RF-031), inventario (RF-040).
3. **Hito 3:** Ventas, máquina de estados de pedidos y despacho (4.6), dinero (4.7) y generación asíncrona de comprobantes PDF / notificaciones (RF-056).
4. **Después:** Reportes y margen por viaje (4.8).

## 11. Notas hacia el diseño (resueltas en `03-arquitectura/`)

- **Arquitectura API + SPA:** Laravel como API RESTful sin estado con Resource Controllers e Inyección de Dependencias (Service Container) — ver [`ADR-0001`](../03-arquitectura/adr/adr-0001-laravel-api-spa-postgresql.md).
- **Aislamiento multitenant y PostgreSQL:** Base de datos PostgreSQL con columna `tenant_id`, Middleware de contexto JWT y Global Scopes en Eloquent — ver [`multitenancy.md`](../03-arquitectura/multitenancy.md) y [`ADR-0002`](../03-arquitectura/adr/adr-0002-estrategia-multitenant.md).
- **Diagrama de contexto:** Documentado en C4 Nivel 1 — ver [`c4-contexto.md`](../03-arquitectura/c4-contexto.md).
