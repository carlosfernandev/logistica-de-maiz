import type { User } from '../../../shared/types/api.types';

export interface LoginResponse {
  token: string;
  token_type: 'Bearer';
  expires_at?: string;
  user: User;
}
