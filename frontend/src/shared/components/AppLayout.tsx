import { useState, type ReactNode } from 'react';
import {
  ArrowRight,
  Bell,
  ChevronDown,
  CircleHelp,
  LogOut,
  Menu,
  Wheat,
  X,
} from 'lucide-react';
import { NAVIGATION } from '../constants/navigation';
import type { User } from '../types/api.types';

import styles from './AppLayout.module.css';
import { cx } from '../utils/cx';

interface AppLayoutProps {
  user: User;
  activePage: string;
  onNavigate: (page: string) => void;
  onLogout: () => void;
  children: ReactNode;
}

function roleLabel(role: User['rol']): string {
  return {
    Jefe: 'Jefe',
    Admin: 'Administrador',
    Recolector: 'Recolector',
    Conductor: 'Conductor',
  }[role];
}

function UserMenu({ user, onLogout }: { user: User; onLogout: () => void }) {
  const [open, setOpen] = useState(false);
  const initials = user.name
    .split(' ')
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase();
  return (
    <div className={styles['user-menu-wrap']}>
      <button
        className={styles['user-menu-button']}
        onClick={() => setOpen((value) => !value)}
        aria-expanded={open}
      >
        <span className={styles['user-avatar']}>{initials}</span>
        <span className={styles['user-menu-copy']}>
          <strong>{user.name}</strong>
          <small className={styles['role-badge']}>{roleLabel(user.rol)}</small>
        </span>
        <ChevronDown
          size={15}
          className={styles['muted-icon']}
        />
      </button>
      {open && (
        <div className={styles['user-dropdown']}>
          <div className={styles['dropdown-identity']}>
            <strong>{user.name}</strong>
            <span>{user.email}</span>
          </div>
          <button onClick={onLogout}>
            <LogOut size={16} />
            Cerrar sesión
          </button>
        </div>
      )}
    </div>
  );
}

export function AppLayout({
  user,
  activePage,
  onNavigate,
  onLogout,
  children,
}: AppLayoutProps) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const tenantName = user.tenant?.nombre || 'Asociación';
  const visibleItems = NAVIGATION.filter((item) =>
    item.roles.includes(user.rol),
  );
  const activeLabel =
    visibleItems.find((item) => item.key === activePage)?.label || 'Resumen';

  return (
    <div className={styles['app-shell']}>
      {mobileNavOpen && (
        <button
          aria-label="Cerrar menú"
          className={styles['mobile-scrim']}
          onClick={() => setMobileNavOpen(false)}
        />
      )}
      <aside
        className={cx(styles, `sidebar ${mobileNavOpen ? 'sidebar-open' : ''}`)}
      >
        <div className={styles['brand-lockup']}>
          <div className={styles['brand-mark']}>
            <Wheat
              size={23}
              strokeWidth={1.75}
            />
          </div>
          <div>
            <div className={styles['brand-name']}>
              MAÍZ<span>.</span>
            </div>
            <div className={styles['brand-caption']}>GESTIÓN DE ACOPIO</div>
          </div>
          <button
            className={[styles['icon-button'], styles['sidebar-close']]
              .filter(Boolean)
              .join(' ')}
            aria-label="Cerrar menú"
            onClick={() => setMobileNavOpen(false)}
          >
            <X size={19} />
          </button>
        </div>
        <div className={styles['tenant-switcher']}>
          <div className={styles['tenant-avatar']}>
            <Wheat size={17} />
          </div>
          <div className={styles['tenant-copy']}>
            <span>ASOCIACIÓN ACTIVA</span>
            <strong title={tenantName}>{tenantName}</strong>
          </div>
          <ChevronDown
            size={16}
            className={styles['muted-icon']}
          />
        </div>
        <div className={styles['nav-heading']}>ESPACIO DE TRABAJO</div>
        <nav
          className={styles['main-nav']}
          aria-label="Navegación principal"
        >
          {visibleItems.map(({ label, icon: Icon, key }) => (
            <button
              key={key}
              className={cx(
                styles,
                `nav-item ${activePage === key ? 'nav-item-active' : ''}`,
              )}
              onClick={() => {
                onNavigate(key);
                setMobileNavOpen(false);
              }}
            >
              <Icon
                size={18}
                strokeWidth={1.75}
              />
              <span>{label}</span>
              {key === 'acopio' && user.rol === 'Jefe' && (
                <span className={styles['nav-count']}>3</span>
              )}
            </button>
          ))}
        </nav>
        <div className={styles['sidebar-bottom']}>
          <div className={styles['help-card']}>
            <div className={styles['help-icon']}>
              <CircleHelp size={16} />
            </div>
            <div>
              <strong>¿Necesitas ayuda?</strong>
              <span>Consulta la guía operativa</span>
            </div>
            <ArrowRight size={15} />
          </div>
          <div className={styles['sidebar-version']}>
            LOGÍSTICA DE MAÍZ <span>·</span> MVP 0.2
          </div>
        </div>
      </aside>

      <main className={styles['workspace']}>
        <header className={styles['topbar']}>
          <div className={styles['topbar-left']}>
            <button
              className={[styles['icon-button'], styles['mobile-menu']]
                .filter(Boolean)
                .join(' ')}
              aria-label="Abrir menú"
              onClick={() => setMobileNavOpen(true)}
            >
              <Menu size={21} />
            </button>
            <div className={styles['breadcrumb']}>
              <span>Espacio de trabajo</span>
              <span className={styles['breadcrumb-slash']}>/</span>
              <strong>{activeLabel}</strong>
            </div>
            <div className={styles['topbar-tenant']}>
              <span />
              {tenantName}
            </div>
          </div>
          <div className={styles['topbar-actions']}>
            <div className={styles['live-indicator']}>
              <span /> Sistema operativo
            </div>
            <button
              className={[styles['icon-button'], styles['notification-button']]
                .filter(Boolean)
                .join(' ')}
              aria-label="Notificaciones"
            >
              <Bell size={18} />
              <i />
            </button>
            <div className={styles['topbar-divider']} />
            <UserMenu
              user={user}
              onLogout={onLogout}
            />
          </div>
        </header>
        {children}
      </main>
    </div>
  );
}
