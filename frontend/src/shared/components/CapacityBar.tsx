import { formatQuantity } from '../utils/formatters';

import styles from './CapacityBar.module.css';
import { cx } from '../utils/cx';

interface CapacityBarProps {
  load: string | number;
  capacity: string | number;
}

export function CapacityBar({ load, capacity }: CapacityBarProps) {
  const loadValue = Number(load);
  const capacityValue = Number(capacity);
  const ratio = capacityValue > 0 ? loadValue / capacityValue : 0;
  const percent = Math.min(ratio * 100, 100);
  const tone = ratio > 1 ? 'danger' : ratio > 0.9 ? 'warning' : 'normal';

  return (
    <div className={cx(styles, `capacity-widget ${tone}`)}>
      <div
        className={styles['capacity-track']}
        role="progressbar"
        aria-label="Capacidad utilizada"
        aria-valuemin={0}
        aria-valuemax={capacityValue}
        aria-valuenow={loadValue}
      >
        <span style={{ width: `${percent}%` }} />
      </div>
      <div className={styles['capacity-values']}>
        <strong className={'tabular-nums'}>
          {formatQuantity(load)} / {formatQuantity(capacity)} qq
        </strong>
        <span>{Math.round(ratio * 100)}% de capacidad</span>
      </div>
      {ratio > 1 && (
        <p className={styles['capacity-warning']}>
          La carga excede la capacidad en{' '}
          {formatQuantity(loadValue - capacityValue)} qq.
        </p>
      )}
      {ratio > 0.9 && ratio <= 1 && (
        <p className={styles['capacity-caution']}>
          Carga superior al 90 % de la capacidad.
        </p>
      )}
    </div>
  );
}
