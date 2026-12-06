import { get, post } from '../../../shared/api/httpClient';
import type { User } from '../../../shared/types/api.types';
import type { LoginResponse } from '../types/auth.types';

export function loginRequest(
  email: string,
  password: string,
): Promise<LoginResponse> {
  return post<LoginResponse>('/login', { email, password });
}

export function currentUserRequest(): Promise<User> {
  return get<User>('/user');
}

export function refreshSessionRequest(): Promise<LoginResponse> {
  return post<LoginResponse>('/auth/refresh', {});
}

export function logoutRequest(): Promise<{ message: string }> {
  return post<{ message: string }>('/logout', {});
}
