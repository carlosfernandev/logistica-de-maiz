import { useEffect, useState } from 'react';
import { AuthProvider, useAuth } from './AuthProvider';
import { RouterProvider, useRouter } from './router';
import { LoginPage } from '../features/auth/pages/LoginPage';
import { DashboardPage } from '../features/dashboard/pages/DashboardPage';
import { CatalogosPage } from '../features/catalogos/pages/CatalogosPage';
import { AcopioPage } from '../features/recoleccion/pages/AcopioPage';
import { ViajesPage } from '../features/viajes/pages/ViajesPage';
import { PedidosPage } from '../features/ventas/pages/PedidosPage';
import { FinanzasPage } from '../features/finanzas/pages/FinanzasPage';
import { AdministracionPage } from '../features/administracion/pages/AdministracionPage';
import { PrimerosPasosPage } from '../features/onboarding/pages/PrimerosPasosPage';
import { AppLayout } from '../shared/components/AppLayout';
import { allowedPath, NAVIGATION } from '../shared/constants/navigation';

import styles from './App.module.css';

function AppContent() {
  const { user, isAuthenticated, checkingSession, login, logout } = useAuth();
  const { path, navigate } = useRouter();
  const [permissionMessage, setPermissionMessage] = useState('');

  useEffect(() => {
    const show = (event: Event) => {
      const detail = (event as CustomEvent<string>).detail;
      setPermissionMessage(
        detail || 'No tienes permiso para realizar esta acción.',
      );
      window.setTimeout(() => setPermissionMessage(''), 4500);
    };
    window.addEventListener('maiz:forbidden', show);
    return () => window.removeEventListener('maiz:forbidden', show);
  }, []);

  useEffect(() => {
    if (checkingSession) return;
    if (!isAuthenticated && path !== '/login') navigate('/login');
    if (isAuthenticated && path === '/login') navigate('/dashboard');
    if (isAuthenticated && user && !allowedPath(path, user.rol))
      navigate('/dashboard');
  }, [checkingSession, isAuthenticated, path, user, navigate]);

  if (checkingSession)
    return (
      <div className={styles['loading-screen']}>
        <span className={styles['loader']} />
        Preparando tu espacio de trabajo…
      </div>
    );
  if (!isAuthenticated || !user)
    return (
      <LoginPage
        onLogin={login}
        onSuccess={() => navigate('/dashboard')}
      />
    );

  const activeItem = NAVIGATION.find((item) => item.path === path);
  const activePage = activeItem?.key || 'dashboard';
  return (
    <>
      {permissionMessage && (
        <div
          className={styles['permission-toast']}
          role="alert"
        >
          {permissionMessage}
        </div>
      )}
      <AppLayout
        user={user}
        activePage={activePage}
        onNavigate={(page) =>
          navigate(
            NAVIGATION.find((item) => item.key === page)?.path || '/dashboard',
          )
        }
        onLogout={logout}
      >
        {activePage === 'dashboard' && (
          <DashboardPage
            user={user}
            onNavigate={(page) =>
              navigate(
                NAVIGATION.find((item) => item.key === page)?.path ||
                  '/dashboard',
              )
            }
          />
        )}
        {activePage === 'catalogos' && <CatalogosPage />}
        {activePage === 'administracion' && <AdministracionPage />}
        {activePage === 'acopio' && <AcopioPage user={user} />}
        {activePage === 'viajes' && <ViajesPage user={user} />}
        {activePage === 'pedidos' && (
          <PedidosPage
            user={user}
            onNavigate={(page) =>
              navigate(
                NAVIGATION.find((item) => item.key === page)?.path ||
                  '/dashboard',
              )
            }
          />
        )}
        {activePage === 'finanzas' && <FinanzasPage user={user} />}
        {activePage === 'primeros-pasos' && (
          <PrimerosPasosPage
            user={user}
            onNavigate={(page) =>
              navigate(
                NAVIGATION.find((item) => item.key === page)?.path ||
                  '/dashboard',
              )
            }
          />
        )}
      </AppLayout>
    </>
  );
}

export function App() {
  return (
    <RouterProvider>
      <AuthProvider>
        <AppContent />
      </AuthProvider>
    </RouterProvider>
  );
}
