import type { UserRole } from '../types/api.types';

export interface OnboardingState {
  role: UserRole;
  completedSteps: string[];
  dismissed: boolean;
  lastVisitedAt: string | null;
}

export function getOnboardingStorageKey(
  tenantId: number,
  userId: number,
): string {
  return `maiz:onboarding:v1:${tenantId}:${userId}`;
}

function emptyState(role: UserRole): OnboardingState {
  return {
    role,
    completedSteps: [],
    dismissed: false,
    lastVisitedAt: null,
  };
}

export function readOnboardingState(
  tenantId: number,
  userId: number,
  role: UserRole,
): OnboardingState {
  try {
    const raw = window.localStorage.getItem(
      getOnboardingStorageKey(tenantId, userId),
    );
    if (!raw) return emptyState(role);
    const parsed = JSON.parse(raw) as Partial<OnboardingState>;
    if (parsed.role !== role) return emptyState(role);
    return {
      role,
      completedSteps: Array.isArray(parsed.completedSteps)
        ? parsed.completedSteps.filter(
            (item): item is string => typeof item === 'string',
          )
        : [],
      dismissed: Boolean(parsed.dismissed),
      lastVisitedAt:
        typeof parsed.lastVisitedAt === 'string' ? parsed.lastVisitedAt : null,
    };
  } catch {
    return emptyState(role);
  }
}

export function writeOnboardingState(
  tenantId: number,
  userId: number,
  state: OnboardingState,
): void {
  try {
    window.localStorage.setItem(
      getOnboardingStorageKey(tenantId, userId),
      JSON.stringify(state),
    );
  } catch {
    // Ignorar errores de cuota o almacenamiento privado
  }
}

export function clearOnboardingState(tenantId: number, userId: number): void {
  try {
    window.localStorage.removeItem(getOnboardingStorageKey(tenantId, userId));
  } catch {
    // Ignorar errores de almacenamiento privado
  }
}
