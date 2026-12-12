### 1. Comportamiento Visual y de Interacción (`< 768px` / `360px`)

- **Barra Superior Compacta (`56px` de alto):**
- **Izquierda:** Botón hamburguesa (`Menu` de `lucide-react`, área táctil mínima de `44×44 px`) seguido del título corto de la vista actual o el nombre truncado del Tenant (`text-overflow: ellipsis`).
- **Derecha:** Insignia compacta con el rol activo (`Jefe`, `Recolector`) y el botón de cierre de sesión. Si el usuario es `Jefe`/`Admin`, el selector de vista previa de rol se mueve dentro del cajón lateral para no saturar los `360 px` superiores.

- **Cajón Deslizable (Drawer):**
- Permanece oculto fuera de la pantalla (`transform: translateX(-100%)`) por defecto.
- Al tocar el botón hamburguesa, se desliza desde la izquierda con un ancho fijo de **`260px` a `280px**` (dejando visible una franja derecha del contenido principal) sobre un fondo semitransparente oscuro (`backdrop`).
- **Cierre automático:** El menú se cierra inmediatamente cuando el usuario toca cualquiera de los enlaces de navegación (`onClick`), toca fuera del menú (en el `backdrop`) o presiona la tecla `Escape`.

- **Atajo Rápido para Recolector / Conductor:**
- Como en campo el **Recolector** solo usa prácticamente la vista de recepción (`WF-03`) y el **Conductor** su hoja de viaje (`WF-04`), incluir un botón de acceso directo en la barra superior (ej. `+ Recepción`) evita que tengan que abrir el menú lateral durante la operación diaria (`RNF-004`).

---

### 2. Estructura CSS Modular (`AppLayout.module.css`)

Siguiendo `.agents/skills/css-architecture/SKILL.md` (`mobile-first`, menos de 120 líneas y tokens de `ui-design.md`):

```css
.shell {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background-color: var(--bg-canvas);
}

.topbar {
  height: 56px;
  padding: 0 12px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background-color: var(--bg-surface);
  border-bottom: 1px solid var(--border-subtle);
  position: sticky;
  top: 0;
  z-index: 20;
}

.menuButton {
  width: 44px;
  height: 44px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  border: 1px solid var(--border-subtle);
  border-radius: 6px;
  color: var(--text-primary);
  cursor: pointer;
}

.backdrop {
  position: fixed;
  inset: 0;
  background-color: rgba(35, 39, 45, 0.45);
  z-index: 30;
}

.sidebar {
  position: fixed;
  top: 0;
  bottom: 0;
  left: 0;
  width: 268px;
  background-color: var(--bg-surface);
  border-right: 1px solid var(--border-subtle);
  transform: translateX(-100%);
  transition: transform 0.2s ease-out;
  z-index: 40;
  display: flex;
  flex-direction: column;
  padding: 16px 12px;
}

.sidebarOpen {
  transform: translateX(0);
}

.main {
  flex: 1;
  width: 100%;
  max-width: 100%;
  padding: 16px 12px;
  overflow-x: hidden;
}

@media (min-width: 768px) {
  .shell {
    flex-direction: row;
  }
  .menuButton,
  .backdrop {
    display: none;
  }
  .sidebar {
    position: sticky;
    transform: translateX(0);
    height: 100vh;
    flex-shrink: 0;
  }
  .main {
    padding: 24px;
  }
}
```

### 3. Verificación Rápida en Navegador

1. Abrir las herramientas de desarrollo del navegador (`F12`), activar la vista responsiva y fijar el ancho en **`360 × 800 px`**.
2. Comprueba que no aparezca barra de desplazamiento horizontal en `body` ni en `.main`.
3. Verifica que el botón hamburguesa tenga al menos `44 × 44 px`, despliegue el menú sin empujar el contenido y se cierre automáticamente al elegir una ruta.
