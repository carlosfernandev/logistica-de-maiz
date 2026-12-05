export type UserRole = 'Jefe' | 'Admin' | 'Recolector' | 'Conductor';

export interface Tenant {
  id: number;
  nombre: string;
  ruc?: string | null;
  contacto?: string | null;
}

export interface User {
  id: number;
  tenant_id: number;
  name: string;
  email: string;
  rol: UserRole;
  tenant?: Tenant | null;
}

export interface PersistedSession {
  token: string;
  user: User;
}

export interface ApiErrorPayload {
  message?: string;
  errors?: Record<string, string[]>;
}
