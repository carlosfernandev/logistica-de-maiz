# Índice — Patrón de Navegación Orientada al Proceso, Layout Móvil y Centro de Comando UI

## Propósito

Este índice ordena los issues derivados de [`01-indicaciones.md`](01-indicaciones.md) y [`02-comportamiento-visual-movil.md`](02-comportamiento-visual-movil.md) para ejecutarlos de forma incremental, modular y verificable sobre `docs/07-ui/ui-design.md` y `frontend/`.

## Regla de trabajo

- Leer primero `AGENTS.md`, `.agents/STATE.md`, `.agents/skills/react-spa-mvp/SKILL.md` y `.agents/skills/css-architecture/SKILL.md`.
- Trabajar **un issue por vez**; respetar el límite de `< 120` líneas por archivo `*.module.css` usando tokens de `tokens.css`.
- Al modificar `frontend/`, ejecutar `npm run format && npm run lint && npm run typecheck && npm run build`.
- Actualizar `.agents/STATE.md` y marcar el checklist al cerrar cada issue.

## Orden de ejecución

| Orden | Issue | Objetivo | Depende de |
|---:|---|---|---|
| 1 | [`UI-01-documentar-patron-navegacion-ui.md`](issues/UI-01-documentar-patron-navegacion-ui.md) | Documentar navegación por proceso, bandejas, banner y comportamiento móvil en `docs/07-ui/ui-design.md`. | Ninguna |
| 2 | [`UI-02-applayout-navegacion-movil-vista-previa.md`](issues/UI-02-applayout-navegacion-movil-vista-previa.md) | Refactorizar `AppLayout`, `navigation.ts`, drawer `360px`, atajo en campo y selector de vista previa de rol. | `UI-01` |
| 3 | [`UI-03-dashboard-centro-comando-accionable.md`](issues/UI-03-dashboard-centro-comando-accionable.md) | Convertir `DashboardPage` (`WF-02`) en centro de comando con bandejas accionables de tareas pendientes hoy. | `UI-02` |
| 4 | [`UI-04-banner-siguiente-paso-wf05.md`](issues/UI-04-banner-siguiente-paso-wf05.md) | Agregar `NextStepBanner` y bloqueo de despacho por stock insuficiente en `WF-05` (`OrderCard`). | `UI-02` |

## Checklist de ejecución

- [x] `UI-01` — [UI-01-documentar-patron-navegacion-ui.md](issues/UI-01-documentar-patron-navegacion-ui.md)
- [x] `UI-02` — [UI-02-applayout-navegacion-movil-vista-previa.md](issues/UI-02-applayout-navegacion-movil-vista-previa.md)
- [x] `UI-03` — [UI-03-dashboard-centro-comando-accionable.md](issues/UI-03-dashboard-centro-comando-accionable.md)
- [ ] `UI-04` — [UI-04-banner-siguiente-paso-wf05.md](issues/UI-04-banner-siguiente-paso-wf05.md)

## Siguiente paso

1. Tomar [`issues/UI-04-banner-siguiente-paso-wf05.md`](issues/UI-04-banner-siguiente-paso-wf05.md) (último issue de este índice).
2. Crear `NextStepBanner` en `shared/components/` e integrarlo en `WF-05` (`OrderCard.tsx` / `PedidosPage.tsx`) con bloqueo por stock insuficiente y acceso directo a `Caja y Saldos` tras `Enviado`.
3. Verificar con `npm run format && npm run lint && npm run typecheck && npm run build` y marcar `UI-04` como completado.
