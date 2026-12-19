export type OnboardingNavKey =
  | 'dashboard'
  | 'acopio'
  | 'viajes'
  | 'pedidos'
  | 'finanzas'
  | 'catalogos'
  | 'administracion';

export type StepPreviewVariant =
  | 'prices'
  | 'order'
  | 'reception'
  | 'approval'
  | 'trip'
  | 'dispatch'
  | 'finance'
  | 'users'
  | 'catalogs'
  | 'capacity'
  | 'close-trip';

export interface BusinessConcept {
  id: string;
  term: string;
  summary: string;
}

export interface RoleStep {
  id: string;
  number: string;
  title: string;
  does: string;
  cannotDo: string;
  moduleLabel: string;
  moduleKey: OnboardingNavKey;
  modulePath: string;
  preview: StepPreviewVariant;
}

export interface RoleGuide {
  role: string;
  headline: string;
  summary: string;
  steps: RoleStep[];
}
