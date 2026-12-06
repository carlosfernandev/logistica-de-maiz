import { Wheat, X } from 'lucide-react';
import { NAVIGATION } from '../constants/navigation';
import type { UserRole } from '../types/api.types';

import styles from './SidebarNav.module.css';

interface SidebarNavProps {
  role: UserRole;
  activePage: string;
  tenantName: string;
  onNavigate: (page: string) => void;
  onCloseMobile: () => void;
}

export function SidebarNav({
  role,
  activePage,
  tenantName,
  onNavigate,
  onCloseMobile,
}: SidebarNavProps) {
  const visibleItems = NAVIGATION.filter((item) => item.roles.includes(role));

  return (
    <>
      <div className={styles.brandLockup}>
        <div className={styles.brandMark}>
          <Wheat
            size={20}
            strokeWidth={1.75}
          />
        </div>
        <div className={styles.brandCopy}>
          <strong>MAÍZ</strong>
          <span>GESTIÓN DE ACOPIO</span>
        </div>
        <button
          type="button"
          className={styles.closeButton}
          aria-label="Cerrar menú"
          onClick={onCloseMobile}
        >
          <X
            size={18}
            strokeWidth={1.75}
          />
        </button>
      </div>
      <div className={styles.tenantCard}>
        <span>ASOCIACIÓN ACTIVA</span>
        <strong title={tenantName}>{tenantName}</strong>
      </div>
      <nav
        className={styles.nav}
        aria-label="Navegación principal"
      >
        {visibleItems.map(({ label, icon: Icon, key }) => (
          <button
            key={key}
            type="button"
            className={`${styles.navItem} ${activePage === key ? styles.navItemActive : ''}`}
            onClick={() => {
              onNavigate(key);
              onCloseMobile();
            }}
          >
            <Icon
              size={18}
              strokeWidth={1.75}
            />
            <span>{label}</span>
          </button>
        ))}
      </nav>
      <div className={styles.footer}>LOGÍSTICA DE MAÍZ · MVP 0.2</div>
    </>
  );
}
