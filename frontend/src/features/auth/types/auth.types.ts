import type { User } from '../../../shared/types/api.types';

export interface LoginResponse {
  token: string;
  token_type: 'Bearer';
  user: User;
}
