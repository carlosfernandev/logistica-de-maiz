import {
  ArrowRight,
  ClipboardList,
  ReceiptText,
  Truck,
  Wheat,
  type LucideIcon,
} from 'lucide-react';
import type { UserRole } from '../../../shared/types/api.types';

import styles from '../pages/DashboardPage.module.css';
import { cx } from '../../../shared/utils/cx';

interface QuickActionsProps {
  role: UserRole;
  onNavigate: (page: string) => void;
}

function Shortcut({
  icon: Icon,
  title,
  subtitle,
  tone,
  onClick,
}: {
  icon: LucideIcon;
  title: string;
  subtitle: string;
  tone: string;
  onClick: () => void;
}) {
  return (
    <button
      className={styles['shortcut-row']}
      onClick={onClick}
    >
      <span className={cx(styles, `shortcut-icon ${tone}`)}>
        <Icon
          size={17}
          strokeWidth={1.75}
        />
      </span>
      <span className={styles['shortcut-copy']}>
        <strong>{title}</strong>
        <small>{subtitle}</small>
      </span>
      <ArrowRight
        size={16}
        className={styles['shortcut-arrow']}
      />
    </button>
  );
}

export function QuickActions({ role, onNavigate }: QuickActionsProps) {
  const isJefe = role === 'Jefe';
  return (
    <section
      className={[styles['panel'], styles['shortcuts-panel']]
        .filter(Boolean)
        .join(' ')}
    >
      <div className={styles['panel-heading']}>
        <div>
          <span className={styles['section-kicker']}>ACCESO DIRECTO</span>
          <h2>Acciones rápidas</h2>
        </div>
      </div>
      <div className={styles['shortcut-list']}>
        {isJefe && (
          <Shortcut
            icon={Wheat}
            title="Nueva orden de recolección"
            subtitle="Planifica un acopio en finca"
            tone="yellow"
            onClick={() => onNavigate('acopio')}
          />
        )}
        <Shortcut
          icon={Truck}
          title="Gestionar viajes"
          subtitle="Revisa la carga y la ruta"
          tone="blue"
          onClick={() => onNavigate('viajes')}
        />
        {isJefe && (
          <Shortcut
            icon={ReceiptText}
            title="Revisar finanzas"
            subtitle="Consulta saldos pendientes"
            tone="green"
            onClick={() => onNavigate('finanzas')}
          />
        )}
        {!isJefe && (
          <Shortcut
            icon={ClipboardList}
            title="Ver mis recepciones"
            subtitle="Continúa con la captura en finca"
            tone="yellow"
            onClick={() => onNavigate('acopio')}
          />
        )}
      </div>
      <div className={styles['shortcut-footer']}>
        <span>Accesos según tu rol de {role.toLowerCase()}</span>
        <ArrowRight size={15} />
      </div>
    </section>
  );
}
