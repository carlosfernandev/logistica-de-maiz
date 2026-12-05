import { get, post } from '../../../shared/api/httpClient';

export interface Conductor {
  id: number;
  name: string;
  rol: 'Conductor';
}

export interface NewConductor {
  name: string;
  email: string;
  password: string;
  rol: 'Conductor';
}

export function listConductores(): Promise<Conductor[]> {
  return get<Conductor[]>('/conductores');
}

export function createConductor(
  payload: NewConductor,
): Promise<{ user: Conductor }> {
  return post<{ user: Conductor }>('/users', payload);
}
