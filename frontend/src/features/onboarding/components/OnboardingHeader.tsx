import { Compass, RotateCcw } from 'lucide-react';
import type { UserRole } from '../../../shared/types/api.types';

import styles from './OnboardingHeader.module.css';

interface OnboardingHeaderProps {
  role: UserRole;
  tenantName: string;
  completedCount: number;
  totalCount: number;
  percent: number;
  onReset: () => void;
}

export function OnboardingHeader({
  role,
  tenantName,
  completedCount,
  totalCount,
  percent,
  onReset,
}: OnboardingHeaderProps) {
  return (
    <header className={styles.header}>
      <div className={styles.copy}>
        <span className={styles.kicker}>
          <Compass
            size={14}
            strokeWidth={1.75}
          />
          GUÍA DEL NEGOCIO · {role.toUpperCase()}
        </span>
        <h1>Primeros pasos</h1>
        <p className={styles.subtitle}>
          Rol <strong>{role}</strong> en <strong>{tenantName}</strong>. Del
          pesaje en finca al cobro de la venta: cómo circula el grano y qué
          aprueba cada rol.
        </p>
      </div>

      <div className={styles.progressCard}>
        <div className={styles.progressTop}>
          <span>Avance del recorrido</span>
          <strong className="tabular-nums">
            {completedCount} de {totalCount} pasos
          </strong>
        </div>
        <div
          className={styles.progressTrack}
          role="progressbar"
          aria-valuenow={percent}
          aria-valuemin={0}
          aria-valuemax={100}
          aria-label="Progreso de primeros pasos"
        >
          <div
            className={styles.progressFill}
            style={{ width: `${percent}%` }}
          />
        </div>
        <button
          type="button"
          className={styles.resetButton}
          onClick={onReset}
        >
          <RotateCcw
            size={15}
            strokeWidth={1.75}
          />
          <span>Reiniciar recorrido</span>
        </button>
      </div>
    </header>
  );
}
