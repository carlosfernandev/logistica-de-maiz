import { LogOut, Menu, Plus, Truck } from 'lucide-react';
import type { User } from '../types/api.types';

import styles from './TopBar.module.css';

interface TopBarProps {
  user: User;
  activeLabel: string;
  tenantName: string;
  onOpenMenu: () => void;
  onNavigate: (page: string) => void;
  onLogout: () => void;
}

export function TopBar({
  user,
  activeLabel,
  tenantName,
  onOpenMenu,
  onNavigate,
  onLogout,
}: TopBarProps) {
  const initials = user.name
    .split(' ')
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase();

  return (
    <header className={styles.topbar}>
      <div className={styles.left}>
        <button
          type="button"
          className={styles.menuButton}
          aria-label="Abrir menú"
          onClick={onOpenMenu}
        >
          <Menu
            size={20}
            strokeWidth={1.75}
          />
        </button>
        <div className={styles.titleGroup}>
          <strong className={styles.pageTitle}>{activeLabel}</strong>
          <span
            className={styles.tenantName}
            title={tenantName}
          >
            {tenantName}
          </span>
        </div>
      </div>
      <div className={styles.right}>
        {user.rol === 'Recolector' && (
          <button
            type="button"
            className={styles.quickButton}
            onClick={() => onNavigate('acopio')}
          >
            <Plus
              size={15}
              strokeWidth={1.75}
            />
            Recepción
          </button>
        )}
        {user.rol === 'Conductor' && (
          <button
            type="button"
            className={styles.quickButton}
            onClick={() => onNavigate('viajes')}
          >
            <Truck
              size={15}
              strokeWidth={1.75}
            />
            Mi Viaje
          </button>
        )}
        <div className={styles.profile}>
          <span className={styles.avatar}>{initials}</span>
          <div className={styles.profileCopy}>
            <strong>{user.name}</strong>
            <small>{user.rol}</small>
          </div>
        </div>
        <button
          type="button"
          className={styles.logoutButton}
          aria-label="Cerrar sesión"
          title="Cerrar sesión"
          onClick={onLogout}
        >
          <LogOut
            size={17}
            strokeWidth={1.75}
          />
        </button>
      </div>
    </header>
  );
}
