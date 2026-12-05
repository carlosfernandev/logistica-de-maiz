---
name: css-architecture
description: Reglas estrictas para modularizar estilos en React + Vite mediante Design Tokens y CSS Modules, evitando archivos CSS monolíticos.
---

# Skill: Arquitectura Modular de Estilos (Tokens + CSS Modules)

## 1. Regla de Oro (Cero Monolitos)
- **Prohibido** crear o engrosar archivos globales como `styles.css` o `App.css` con reglas de componentes específicos.
- Ningún archivo `.css` debe superar las **120 líneas**. Si crece más, divide el componente y su hoja de estilos.

## 2. Estructura de Estilos Obligatoria en `frontend/src/`
1. **`shared/styles/tokens.css` (Variables globales):**
   - Contiene únicamente las variables `:root` extraídas de `docs/03-arquitectura/ui-design.md` (`--bg-canvas: #F8F4EC`, `--bg-surface: #FFFFFF`, `--text-primary: #23272D`, `--brand-primary: #1D70B8`, `--brand-accent: #F2B705`, `--earth-kraft: #B68B5E`, `--status-success: #5CB85C`, `--status-danger: #D9534F`, `--border-subtle: #E2DACB`).
2. **`shared/styles/base.css` (Reset mínimo):**
   - Solo `box-sizing: border-box`, tipografía base, fondo `#F8F4EC` en `body` y la clase utilitaria `.tabular-nums { font-variant-numeric: tabular-nums; }`.
3. **Estilos por Componente (`*.module.css`):**
   - Cada componente o página debe tener su hoja aislada al lado:
     - `features/recoleccion/components/RecepcionMobileForm.tsx`
     - `features/recoleccion/components/RecepcionMobileForm.module.css`
   - Importar siempre como `import styles from './NombreComponente.module.css'` y usar `className={styles.contenedor}`.

## 3. Reglas de Escritura CSS
- Consumir siempre variables de `tokens.css` (`var(--brand-primary)`) en lugar de colores hexadecimales sueltos.
- En vistas móviles (`WF-03`), usar diseño *mobile-first* con `@media (min-width: 768px)` solo cuando sea necesario escalar a escritorio.
