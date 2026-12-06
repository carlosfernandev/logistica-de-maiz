import { useEffect, useState, type ReactNode } from 'react';
import { NAVIGATION } from '../constants/navigation';
import type { User, UserRole } from '../types/api.types';
import { SidebarNav } from './SidebarNav';
import { TopBar } from './TopBar';

import styles from './AppLayout.module.css';

interface AppLayoutProps {
  user: User;
  effectiveRole: UserRole;
  activePage: string;
  onNavigate: (page: string) => void;
  onChangePreviewRole: (role: UserRole) => void;
  onLogout: () => void;
  children: ReactNode;
}

export function AppLayout({
  user,
  effectiveRole,
  activePage,
  onNavigate,
  onChangePreviewRole,
  onLogout,
  children,
}: AppLayoutProps) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const tenantName = user.tenant?.nombre || 'Asociación';
  const activeLabel =
    NAVIGATION.find(
      (item) => item.roles.includes(effectiveRole) && item.key === activePage,
    )?.label || 'Panel de Control';

  useEffect(() => {
    if (!mobileNavOpen) return;
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setMobileNavOpen(false);
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [mobileNavOpen]);

  return (
    <div className={styles.shell}>
      {mobileNavOpen && (
        <button
          type="button"
          aria-label="Cerrar menú"
          className={styles.backdrop}
          onClick={() => setMobileNavOpen(false)}
        />
      )}
      <aside
        className={`${styles.sidebar} ${mobileNavOpen ? styles.sidebarOpen : ''}`}
      >
        <SidebarNav
          realRole={user.rol}
          effectiveRole={effectiveRole}
          activePage={activePage}
          tenantName={tenantName}
          onNavigate={onNavigate}
          onChangePreviewRole={onChangePreviewRole}
          onCloseMobile={() => setMobileNavOpen(false)}
        />
      </aside>
      <div className={styles.workspace}>
        <TopBar
          user={user}
          effectiveRole={effectiveRole}
          activeLabel={activeLabel}
          tenantName={tenantName}
          onOpenMenu={() => setMobileNavOpen(true)}
          onNavigate={onNavigate}
          onChangePreviewRole={onChangePreviewRole}
          onLogout={onLogout}
        />
        <main className={styles.main}>{children}</main>
      </div>
    </div>
  );
}
