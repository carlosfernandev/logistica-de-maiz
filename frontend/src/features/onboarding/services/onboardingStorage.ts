import type { UserRole } from '../../../shared/types/api.types';
import {
  clearOnboardingState,
  readOnboardingState,
  writeOnboardingState,
  type OnboardingState,
} from '../../../shared/utils/onboardingStorage';

export type { OnboardingState };

export function loadOnboardingProgress(
  tenantId: number,
  userId: number,
  role: UserRole,
): OnboardingState {
  return readOnboardingState(tenantId, userId, role);
}

export function markOnboardingVisited(
  tenantId: number,
  userId: number,
  role: UserRole,
): OnboardingState {
  const current = readOnboardingState(tenantId, userId, role);
  const next: OnboardingState = {
    ...current,
    lastVisitedAt: new Date().toISOString(),
  };
  writeOnboardingState(tenantId, userId, next);
  return next;
}

export function toggleOnboardingStep(
  tenantId: number,
  userId: number,
  role: UserRole,
  stepId: string,
): OnboardingState {
  const current = readOnboardingState(tenantId, userId, role);
  const exists = current.completedSteps.includes(stepId);
  const completedSteps = exists
    ? current.completedSteps.filter((id) => id !== stepId)
    : [...current.completedSteps, stepId];
  const next: OnboardingState = {
    ...current,
    completedSteps,
    lastVisitedAt: new Date().toISOString(),
  };
  writeOnboardingState(tenantId, userId, next);
  return next;
}

export function resetOnboardingProgress(
  tenantId: number,
  userId: number,
  role: UserRole,
): OnboardingState {
  clearOnboardingState(tenantId, userId);
  return {
    role,
    completedSteps: [],
    dismissed: false,
    lastVisitedAt: null,
  };
}
