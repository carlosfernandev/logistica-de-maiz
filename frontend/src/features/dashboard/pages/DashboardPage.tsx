import { useEffect, useState } from 'react';
import {
  ArrowDownRight,
  ArrowRight,
  ArrowUpRight,
  Boxes,
  ChevronDown,
  Coins,
  PackageCheck,
  ReceiptText,
  ShieldCheck,
  Sparkles,
  Truck,
} from 'lucide-react';
import { KpiCard } from '../../../shared/components/KpiCard';
import {
  formatCurrency,
  formatDate,
  formatQuantity,
} from '../../../shared/utils/formatters';
import type { User } from '../../../shared/types/api.types';
import { getDashboardMetrics } from '../services/dashboardApi';
import type { DashboardMetrics } from '../types/dashboard.types';
import { ActivityPanel } from '../components/ActivityPanel';
import { ActionableInbox } from '../components/ActionableInbox';
import { OnboardingBanner } from '../components/OnboardingBanner';
import { QuickActions } from '../components/QuickActions';

import styles from './DashboardPage.module.css';
import { cx } from '../../../shared/utils/cx';

interface DashboardPageProps {
  user: User;
  onNavigate: (page: string) => void;
}

export function DashboardPage({ user, onNavigate }: DashboardPageProps) {
  const isJefe = user.rol === 'Jefe';
  const isConductor = user.rol === 'Conductor';
  const [metrics, setMetrics] = useState<DashboardMetrics | null>(null);
  const [loading, setLoading] = useState(true);
  const [dashboardError, setDashboardError] = useState('');
  const today = new Date();
  const dayNumber = new Intl.DateTimeFormat('es-EC', {
    day: '2-digit',
    timeZone: 'America/Guayaquil',
  }).format(today);

  useEffect(() => {
    let active = true;
    getDashboardMetrics(user.rol)
      .then((result) => active && setMetrics(result))
      .catch(
        (error: Error) =>
          active &&
          setDashboardError(
            error.message || 'No se pudieron cargar los indicadores.',
          ),
      )
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
  }, [user.rol]);

  const stock = metrics?.stock;
  const finances = metrics?.finances;
  const payees = finances?.por_pagar.finqueros.length ?? 0;
  const buyers = finances?.por_cobrar.compradores.length ?? 0;

  return (
    <div className={styles['dashboard-content']}>
      <div className={styles['page-heading-row']}>
        <div>
          <div
            className={[styles['eyebrow'], styles['page-eyebrow']]
              .filter(Boolean)
              .join(' ')}
          >
            {formatDate(today)}
          </div>
          <h1>
            Buenos días, {user.name.split(' ')[0]}{' '}
            <Sparkles
              size={17}
              className={styles['wave']}
            />
          </h1>
          <p>
            Pulso operativo de{' '}
            <strong>{user.tenant?.nombre || 'tu asociación'}</strong> · Vista{' '}
            <strong>{user.rol}</strong>.
          </p>
        </div>
        <button
          className={[styles['outline-button'], styles['date-button']]
            .filter(Boolean)
            .join(' ')}
        >
          <span className={styles['date-square']}>{dayNumber}</span>
          <span>
            Hoy <small>Resumen diario</small>
          </span>
          <ChevronDown size={15} />
        </button>
      </div>
      {dashboardError && (
        <div
          className={styles['dashboard-alert']}
          role="alert"
        >
          <ShieldCheck size={17} />
          <span>{dashboardError}</span>
          <button
            onClick={() => window.location.reload()}
            className={styles['text-button']}
          >
            Reintentar
          </button>
        </div>
      )}
      <OnboardingBanner
        user={user}
        onOpenGuide={() => onNavigate('primeros-pasos')}
      />
      <div className={styles['section-title-row']}>
        <div>
          <span className={styles['section-kicker']}>EN UN VISTAZO</span>
          <h2>Resumen operativo</h2>
        </div>
        <span className={styles['updated-label']}>
          <span /> Datos de tu asociación
        </span>
      </div>

      <section
        className={cx(styles, `kpi-grid ${isJefe ? '' : 'kpi-grid-single'}`)}
        aria-label="Indicadores principales"
      >
        {!isConductor && (
          <KpiCard
            label="Stock disponible"
            helper={`${formatQuantity(stock?.total_en_transito)} qq en tránsito`}
            value={formatQuantity(stock?.stock_total)}
            unit="qq"
            icon={Boxes}
            iconTone="kraft"
            trend="Inventario derivado"
            trendIcon={PackageCheck}
            loading={loading}
          />
        )}
        {isJefe && (
          <KpiCard
            label="Cuentas por pagar"
            helper={`${payees} finqueros pendientes`}
            value={formatCurrency(finances?.por_pagar.saldo_total)}
            icon={ArrowDownRight}
            iconTone="amber"
            trend="Compromisos de compra"
            trendIcon={ReceiptText}
            loading={loading}
            onClick={() => onNavigate('finanzas')}
          />
        )}
        {isJefe && (
          <KpiCard
            label="Cuentas por cobrar"
            helper={`${buyers} compradores pendientes`}
            value={formatCurrency(finances?.por_cobrar.saldo_total)}
            icon={ArrowUpRight}
            iconTone="blue"
            trend="Ventas por cobrar"
            trendIcon={Coins}
            loading={loading}
            onClick={() => onNavigate('finanzas')}
          />
        )}
        {!isJefe && !isConductor && (
          <KpiCard
            label="Grano en tránsito"
            helper="Recepciones asignadas a viajes abiertos"
            value={formatQuantity(stock?.total_en_transito)}
            unit="qq"
            icon={Truck}
            iconTone="blue"
            trend="Operación en ruta"
            trendIcon={ArrowRight}
            loading={loading}
          />
        )}
        {isConductor && (
          <KpiCard
            label="Viajes asignados"
            helper="Consulta tu carga y registra el peso en destino"
            value="Ruta"
            icon={Truck}
            iconTone="blue"
            trend="Ir a viajes"
            trendIcon={ArrowRight}
            loading={false}
            onClick={() => onNavigate('viajes')}
          />
        )}
      </section>

      <ActionableInbox
        role={user.rol}
        actionable={metrics?.actionable ?? null}
        loading={loading}
        onNavigate={onNavigate}
      />

      <div className={styles['dashboard-lower-grid']}>
        <ActivityPanel
          onNavigate={() => onNavigate(isConductor ? 'viajes' : 'acopio')}
        />
        <QuickActions
          role={user.rol}
          onNavigate={onNavigate}
        />
      </div>
      <footer className={styles['dashboard-footer']}>
        <span>
          LOGÍSTICA DE MAÍZ <b>·</b> OPERACIÓN CONECTADA
        </span>
        <span>
          Tenant protegido <ShieldCheck size={14} />
        </span>
      </footer>
    </div>
  );
}
