import { useEffect, useState } from 'react';
import { ArrowRight, Compass, X } from 'lucide-react';
import type { User } from '../../../shared/types/api.types';
import {
  readOnboardingState,
  writeOnboardingState,
} from '../../../shared/utils/onboardingStorage';

import styles from './OnboardingBanner.module.css';

interface OnboardingBannerProps {
  user: User;
  onOpenGuide: () => void;
}

export function OnboardingBanner({ user, onOpenGuide }: OnboardingBannerProps) {
  const [dismissed, setDismissed] = useState(
    () => readOnboardingState(user.tenant_id, user.id, user.rol).dismissed,
  );

  useEffect(() => {
    setDismissed(
      readOnboardingState(user.tenant_id, user.id, user.rol).dismissed,
    );
  }, [user.tenant_id, user.id, user.rol]);

  if (dismissed) return null;

  const handleDismiss = () => {
    const current = readOnboardingState(user.tenant_id, user.id, user.rol);
    writeOnboardingState(user.tenant_id, user.id, {
      ...current,
      dismissed: true,
    });
    setDismissed(true);
  };

  return (
    <aside
      className={styles.banner}
      aria-label="Guía de primeros pasos"
    >
      <div className={styles.copyRow}>
        <span className={styles.iconBox}>
          <Compass
            size={18}
            strokeWidth={1.75}
          />
        </span>
        <div>
          <strong>¿Primera vez con el acopio de maíz?</strong>
          <p>
            Empieza por Primeros pasos para ver el flujo del grano y qué hace tu
            rol ({user.rol}).
          </p>
        </div>
      </div>
      <div className={styles.actions}>
        <button
          type="button"
          className={styles.ctaButton}
          onClick={onOpenGuide}
        >
          <span>Ir a Primeros pasos</span>
          <ArrowRight
            size={15}
            strokeWidth={1.75}
          />
        </button>
        <button
          type="button"
          className={styles.dismissButton}
          aria-label="Descartar aviso de Primeros pasos"
          onClick={handleDismiss}
        >
          <X
            size={16}
            strokeWidth={1.75}
          />
        </button>
      </div>
    </aside>
  );
}
