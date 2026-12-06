import { AlertTriangle, ArrowRight, CheckCircle2, Info } from 'lucide-react';

import styles from './NextStepBanner.module.css';

interface NextStepBannerProps {
  tone?: 'info' | 'warning' | 'success';
  title: string;
  description: string;
  actionLabel?: string;
  disabled?: boolean;
  onAction?: () => void;
}

export function NextStepBanner({
  tone = 'info',
  title,
  description,
  actionLabel,
  disabled = false,
  onAction,
}: NextStepBannerProps) {
  const Icon =
    tone === 'warning'
      ? AlertTriangle
      : tone === 'success'
        ? CheckCircle2
        : Info;

  return (
    <div
      className={`${styles.banner} ${styles[tone]}`}
      role="region"
      aria-label={title}
    >
      <div className={styles.copy}>
        <Icon
          size={18}
          strokeWidth={1.75}
          className={styles.icon}
        />
        <div>
          <strong className={styles.title}>{title}</strong>
          <p className={styles.description}>{description}</p>
        </div>
      </div>
      {actionLabel && onAction && (
        <button
          type="button"
          className={styles.button}
          disabled={disabled}
          onClick={onAction}
        >
          {actionLabel}
          <ArrowRight
            size={15}
            strokeWidth={1.75}
          />
        </button>
      )}
    </div>
  );
}
