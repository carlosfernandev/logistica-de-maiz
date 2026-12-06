import { get, patch, post } from '../../../shared/api/httpClient';
import type { User } from '../../../shared/types/api.types';

export type OperationalRole = 'Recolector' | 'Conductor';

export interface CreateOperationalUserPayload {
  name: string;
  email: string;
  password: string;
  rol: OperationalRole;
}

export interface UpdateOperationalUserPayload {
  name?: string;
  rol?: OperationalRole;
  activo?: boolean;
}

export function listUsers(): Promise<User[]> {
  return get<User[]>('/users');
}

export function createUser(
  payload: CreateOperationalUserPayload,
): Promise<{ user: User }> {
  return post<{ user: User }>('/users', payload);
}

export function updateUser(
  userId: number,
  payload: UpdateOperationalUserPayload,
): Promise<{ user: User }> {
  return patch<{ user: User }>(`/users/${userId}`, payload);
}

export function revokeUserSessions(
  userId: number,
): Promise<{ message: string; revoked_tokens: number }> {
  return post<{ message: string; revoked_tokens: number }>(
    `/users/${userId}/revoke-sessions`,
    {},
  );
}
