import type { LucideIcon } from 'lucide-react';

import styles from './KpiCard.module.css';
import { cx } from '../utils/cx';

interface KpiCardProps {
  label: string;
  helper: string;
  value: string;
  unit?: string;
  icon: LucideIcon;
  iconTone: 'kraft' | 'amber' | 'blue';
  trend: string;
  trendIcon: LucideIcon;
  loading?: boolean;
  onClick?: () => void;
}

export function KpiCard({
  label,
  helper,
  value,
  unit,
  icon: Icon,
  iconTone,
  trend,
  trendIcon: TrendIcon,
  loading = false,
  onClick,
}: KpiCardProps) {
  const content = (
    <>
      <div className={styles['metric-top']}>
        <span>{label}</span>
        <div className={cx(styles, `metric-icon ${iconTone}`)}>
          <Icon
            size={18}
            strokeWidth={1.75}
          />
        </div>
      </div>
      <div className={styles['metric-value-row']}>
        {loading ? (
          <span className={styles['metric-skeleton']} />
        ) : (
          <>
            <strong className={'tabular-nums'}>{value}</strong>
            {unit && <span className={styles['metric-unit']}>{unit}</span>}
          </>
        )}
      </div>
      <div className={styles['metric-bottom']}>
        <span>{helper}</span>
        <span className={styles['metric-trend']}>
          <TrendIcon size={13} />
          {trend}
        </span>
      </div>
    </>
  );

  return onClick ? (
    <button
      className={[styles['metric-card'], styles['metric-card-button']]
        .filter(Boolean)
        .join(' ')}
      onClick={onClick}
    >
      {content}
    </button>
  ) : (
    <article className={styles['metric-card']}>{content}</article>
  );
}
