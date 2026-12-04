# Estado Actual del Proyecto (Handoff Vivo)

- **Fase actual:** Inicio de desarrollo — Hito 1 (`BE-01`)
- **Última actualización:** 04/12/2026
- **Documentación lista (`docs/` v0.2):**
  - Requerimientos: `docs/01-requerimientos/srs.md`, `requerimientos-funcionales.md` (39 RF), `requerimientos-no-funcionales.md` (13 RNF).
  - Modelos y Wireframes: `docs/02-modelos/modelo-de-dominio.md`, `docs/06-wireframes/WIREFRAMES.md`.
  - Arquitectura y Backlog: `docs/03-arquitectura/multitenancy.md`, `adr/adr-0001`, `adr/adr-0002`, `docs/05-gestion/backlog-mvp.md`.

## Estado de Issues del MVP
- [ ] `BE-01`: Esquema inicial PostgreSQL y Multitenancy (`BelongsToTenant`) -> **SIGUIENTE TAREA**
- [ ] `BE-02`: Autenticación JWT/Sanctum, CORS, Middleware Tenant y Policies
- [ ] `BE-03`: CRUD Territorios, Nodos, Finqueros y Compradores
- [ ] `FE-01`: Base React SPA, Login JWT y Layout por rol
- [ ] `BE-04`: Órdenes de recolección y Recepciones
- [ ] `BE-05`: Camiones y Viajes (con cálculo de merma)
- [ ] `BE-06`: Motor de Stock derivado (`movimientos_inventario`)
- [ ] `FE-02`: Vistas React de Catálogos, Recepción móvil (360px) y Viajes
- [ ] `BE-07`: Pedidos de venta y Máquina de estados con rollback
- [ ] `BE-08`: Cuentas por pagar/cobrar y Movimientos financieros inmutables
- [ ] `BE-09`: Job asíncrono de comprobante PDF / notificación
- [ ] `BE-10`: Pruebas de integración y aislamiento multi-tenant
- [ ] `FE-03`: Vistas React de Pedidos y Control Financiero

## Notas de continuidad para el siguiente agente
- Issues del MVP creados en GitHub (#1 a #13) desde `docs/05-gestion/backlog-mvp.md`, agrupados en los milestones `Hito 1`, `Hito 2` y `Hito 3`.
- Siguiente tarea: iniciar `BE-01` (issue #1).
