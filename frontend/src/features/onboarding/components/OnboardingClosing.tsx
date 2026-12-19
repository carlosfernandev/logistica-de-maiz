import { ArrowRight, CheckCircle2, RotateCcw } from 'lucide-react';

import styles from './OnboardingClosing.module.css';

interface OnboardingClosingProps {
  onGoDashboard: () => void;
  onReset: () => void;
}

export function OnboardingClosing({
  onGoDashboard,
  onReset,
}: OnboardingClosingProps) {
  return (
    <footer className={styles.closingCard}>
      <div className={styles.copy}>
        <CheckCircle2
          size={20}
          strokeWidth={1.75}
          className={styles.icon}
        />
        <div>
          <h2>Ya puedes operar</h2>
          <p>
            Puedes volver a esta guía desde el menú lateral cuando necesites
            revisar un límite de rol o el significado de un término.
          </p>
        </div>
      </div>
      <div className={styles.actions}>
        <button
          type="button"
          className={styles.primaryButton}
          onClick={onGoDashboard}
        >
          <span>Ir al Panel de Control</span>
          <ArrowRight
            size={16}
            strokeWidth={1.75}
          />
        </button>
        <button
          type="button"
          className={styles.resetButton}
          onClick={onReset}
        >
          <RotateCcw
            size={15}
            strokeWidth={1.75}
          />
          <span>Repetir recorrido</span>
        </button>
      </div>
    </footer>
  );
}
