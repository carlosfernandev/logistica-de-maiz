import { ArrowRight, CheckCircle2, Circle, ShieldAlert } from 'lucide-react';
import type { OnboardingNavKey, RoleStep } from '../types/onboarding.types';
import { StepMiniPreview } from './StepMiniPreview';

import styles from './RoleStepCard.module.css';

interface RoleStepCardProps {
  step: RoleStep;
  completed: boolean;
  onToggle: (stepId: string) => void;
  onNavigate: (page: OnboardingNavKey) => void;
}

export function RoleStepCard({
  step,
  completed,
  onToggle,
  onNavigate,
}: RoleStepCardProps) {
  return (
    <li className={`${styles.card} ${completed ? styles.cardDone : ''}`}>
      <div className={styles.topRow}>
        <div className={styles.titleGroup}>
          <span className={`${styles.number} tabular-nums`}>{step.number}</span>
          <h3>{step.title}</h3>
        </div>
        <button
          type="button"
          className={`${styles.checkButton} ${completed ? styles.checkButtonDone : ''}`}
          aria-pressed={completed}
          onClick={() => onToggle(step.id)}
        >
          {completed ? (
            <CheckCircle2
              size={18}
              strokeWidth={1.75}
            />
          ) : (
            <Circle
              size={18}
              strokeWidth={1.75}
            />
          )}
          <span>{completed ? 'Completado' : 'Marcar hecho'}</span>
        </button>
      </div>

      <div className={styles.bodyGrid}>
        <div className={styles.copyColumn}>
          <p className={styles.does}>
            <strong>Qué haces:</strong> {step.does}
          </p>
          <p className={styles.cannotDo}>
            <ShieldAlert
              size={15}
              strokeWidth={1.75}
            />
            <span>
              <strong>Límite del rol:</strong> {step.cannotDo}
            </span>
          </p>
          <button
            type="button"
            className={styles.moduleLink}
            onClick={() => onNavigate(step.moduleKey)}
          >
            <span>{step.moduleLabel}</span>
            <ArrowRight
              size={15}
              strokeWidth={1.75}
            />
          </button>
        </div>
        <StepMiniPreview variant={step.preview} />
      </div>
    </li>
  );
}
