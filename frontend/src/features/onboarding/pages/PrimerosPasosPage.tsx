import { useEffect, useState } from 'react';
import type { User } from '../../../shared/types/api.types';
import { ConceptGrid } from '../components/ConceptGrid';
import { OnboardingClosing } from '../components/OnboardingClosing';
import { OnboardingHeader } from '../components/OnboardingHeader';
import { RoleStepCard } from '../components/RoleStepCard';
import { BUSINESS_CONCEPTS, ROLE_GUIDES } from '../data/roleGuides';
import {
  loadOnboardingProgress,
  markOnboardingVisited,
  resetOnboardingProgress,
  toggleOnboardingStep,
  type OnboardingState,
} from '../services/onboardingStorage';
import type { OnboardingNavKey } from '../types/onboarding.types';

import styles from './PrimerosPasosPage.module.css';

interface PrimerosPasosPageProps {
  user: User;
  onNavigate: (page: OnboardingNavKey) => void;
}

export function PrimerosPasosPage({
  user,
  onNavigate,
}: PrimerosPasosPageProps) {
  const tenantId = user.tenant_id;
  const tenantName = user.tenant?.nombre || 'tu asociación';
  const guide = ROLE_GUIDES[user.rol];

  const [progress, setProgress] = useState<OnboardingState>(() =>
    loadOnboardingProgress(tenantId, user.id, user.rol),
  );

  useEffect(() => {
    setProgress(markOnboardingVisited(tenantId, user.id, user.rol));
  }, [tenantId, user.id, user.rol]);

  const steps = guide?.steps ?? [];
  const completedCount = steps.filter((step) =>
    progress.completedSteps.includes(step.id),
  ).length;
  const totalCount = steps.length;
  const percent =
    totalCount > 0 ? Math.round((completedCount / totalCount) * 100) : 0;

  const handleToggle = (stepId: string) => {
    setProgress(toggleOnboardingStep(tenantId, user.id, user.rol, stepId));
  };

  const handleReset = () => {
    setProgress(resetOnboardingProgress(tenantId, user.id, user.rol));
  };

  return (
    <div className={styles.page}>
      <OnboardingHeader
        role={user.rol}
        tenantName={tenantName}
        completedCount={completedCount}
        totalCount={totalCount}
        percent={percent}
        onReset={handleReset}
      />

      <ConceptGrid concepts={BUSINESS_CONCEPTS} />

      <section
        className={styles.stepsSection}
        aria-labelledby="onboarding-role-heading"
      >
        <div className={styles.sectionHeader}>
          <span className={styles.sectionKicker}>RECORRIDO POR ROL</span>
          <h2 id="onboarding-role-heading">
            {guide ? guide.headline : 'Guía no disponible para este rol'}
          </h2>
          {guide && <p>{guide.summary}</p>}
        </div>

        {!guide || steps.length === 0 ? (
          <div className={styles.emptyState}>
            No hay una guía configurada para tu rol actual. Puedes operar desde
            el Panel de Control.
          </div>
        ) : (
          <ol className={styles.stepsList}>
            {steps.map((step) => (
              <RoleStepCard
                key={step.id}
                step={step}
                completed={progress.completedSteps.includes(step.id)}
                onToggle={handleToggle}
                onNavigate={onNavigate}
              />
            ))}
          </ol>
        )}
      </section>

      <OnboardingClosing
        onGoDashboard={() => onNavigate('dashboard')}
        onReset={handleReset}
      />
    </div>
  );
}
