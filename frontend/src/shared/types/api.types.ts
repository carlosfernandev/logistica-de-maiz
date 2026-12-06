export type UserRole = 'Jefe' | 'Admin' | 'Recolector' | 'Conductor';

export interface Tenant {
  id: number;
  nombre: string;
  ruc?: string | null;
  contacto?: string | null;
  precio_base?: string | null;
  precio_piso?: string | null;
  precio_techo?: string | null;
}

export interface User {
  id: number;
  tenant_id: number;
  name: string;
  email: string;
  rol: UserRole;
  activo?: boolean;
  tenant?: Tenant | null;
}

export interface PersistedSession {
  token: string;
  expires_at?: string;
  user: User;
}

export interface ApiErrorPayload {
  message?: string;
  errors?: Record<string, string[]>;
}
