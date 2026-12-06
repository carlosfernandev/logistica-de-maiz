import { LogOut, Menu, Plus, Truck } from 'lucide-react';
import type { User, UserRole } from '../types/api.types';
import { RolePreviewSwitch } from './RolePreviewSwitch';

import styles from './TopBar.module.css';

interface TopBarProps {
  user: User;
  effectiveRole: UserRole;
  activeLabel: string;
  tenantName: string;
  onOpenMenu: () => void;
  onNavigate: (page: string) => void;
  onChangePreviewRole: (role: UserRole) => void;
  onLogout: () => void;
}

export function TopBar({
  user,
  effectiveRole,
  activeLabel,
  tenantName,
  onOpenMenu,
  onNavigate,
  onChangePreviewRole,
  onLogout,
}: TopBarProps) {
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
        {effectiveRole === 'Recolector' && (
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
        {effectiveRole === 'Conductor' && (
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
        <div className={styles.desktopPreview}>
          <RolePreviewSwitch
            realRole={user.rol}
            effectiveRole={effectiveRole}
            onChange={onChangePreviewRole}
          />
        </div>
        <span className={styles.roleBadge}>{effectiveRole}</span>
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
