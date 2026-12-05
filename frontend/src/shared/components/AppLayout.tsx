import { useState, type ReactNode } from 'react';
import { ArrowRight, Bell, ChevronDown, CircleHelp, LogOut, Menu, Wheat, X } from 'lucide-react';
import { NAVIGATION } from '../constants/navigation';
import type { User } from '../types/api.types';

interface AppLayoutProps {
  user: User;
  activePage: string;
  onNavigate: (page: string) => void;
  onLogout: () => void;
  children: ReactNode;
}

function roleLabel(role: User['rol']): string {
  return ({ Jefe: 'Jefe', Admin: 'Administrador', Recolector: 'Recolector', Conductor: 'Conductor' })[role];
}

function UserMenu({ user, onLogout }: { user: User; onLogout: () => void }) {
  const [open, setOpen] = useState(false);
  const initials = user.name.split(' ').slice(0, 2).map((part) => part[0]).join('').toUpperCase();
  return (
    <div className="user-menu-wrap">
      <button className="user-menu-button" onClick={() => setOpen((value) => !value)} aria-expanded={open}>
        <span className="user-avatar">{initials}</span><span className="user-menu-copy"><strong>{user.name}</strong><small className="role-badge">{roleLabel(user.rol)}</small></span><ChevronDown size={15} className="muted-icon" />
      </button>
      {open && <div className="user-dropdown"><div className="dropdown-identity"><strong>{user.name}</strong><span>{user.email}</span></div><button onClick={onLogout}><LogOut size={16} />Cerrar sesión</button></div>}
    </div>
  );
}

export function AppLayout({ user, activePage, onNavigate, onLogout, children }: AppLayoutProps) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const tenantName = user.tenant?.nombre || 'Asociación';
  const visibleItems = NAVIGATION.filter((item) => item.roles.includes(user.rol));
  const activeLabel = visibleItems.find((item) => item.key === activePage)?.label || 'Resumen';

  return (
    <div className="app-shell">
      {mobileNavOpen && <button aria-label="Cerrar menú" className="mobile-scrim" onClick={() => setMobileNavOpen(false)} />}
      <aside className={`sidebar ${mobileNavOpen ? 'sidebar-open' : ''}`}>
        <div className="brand-lockup"><div className="brand-mark"><Wheat size={23} strokeWidth={1.75} /></div><div><div className="brand-name">MAÍZ<span>.</span></div><div className="brand-caption">GESTIÓN DE ACOPIO</div></div><button className="icon-button sidebar-close" aria-label="Cerrar menú" onClick={() => setMobileNavOpen(false)}><X size={19} /></button></div>
        <div className="tenant-switcher"><div className="tenant-avatar"><Wheat size={17} /></div><div className="tenant-copy"><span>ASOCIACIÓN ACTIVA</span><strong title={tenantName}>{tenantName}</strong></div><ChevronDown size={16} className="muted-icon" /></div>
        <div className="nav-heading">ESPACIO DE TRABAJO</div>
        <nav className="main-nav" aria-label="Navegación principal">
          {visibleItems.map(({ label, icon: Icon, key }) => <button key={key} className={`nav-item ${activePage === key ? 'nav-item-active' : ''}`} onClick={() => { onNavigate(key); setMobileNavOpen(false); }}><Icon size={18} strokeWidth={1.75} /><span>{label}</span>{key === 'acopio' && user.rol === 'Jefe' && <span className="nav-count">3</span>}</button>)}
        </nav>
        <div className="sidebar-bottom"><div className="help-card"><div className="help-icon"><CircleHelp size={16} /></div><div><strong>¿Necesitas ayuda?</strong><span>Consulta la guía operativa</span></div><ArrowRight size={15} /></div><div className="sidebar-version">LOGÍSTICA DE MAÍZ <span>·</span> MVP 0.2</div></div>
      </aside>

      <main className="workspace">
        <header className="topbar">
          <div className="topbar-left"><button className="icon-button mobile-menu" aria-label="Abrir menú" onClick={() => setMobileNavOpen(true)}><Menu size={21} /></button><div className="breadcrumb"><span>Espacio de trabajo</span><span className="breadcrumb-slash">/</span><strong>{activeLabel}</strong></div><div className="topbar-tenant"><span />{tenantName}</div></div>
          <div className="topbar-actions"><div className="live-indicator"><span /> Sistema operativo</div><button className="icon-button notification-button" aria-label="Notificaciones"><Bell size={18} /><i /></button><div className="topbar-divider" /><UserMenu user={user} onLogout={onLogout} /></div>
        </header>
        {children}
      </main>
    </div>
  );
}
