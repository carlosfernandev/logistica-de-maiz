import { get, post } from '../../../shared/api/httpClient';
import type {
  FinanceSummary,
  FinancialMovement,
} from '../types/finanzas.types';

export function getBalances(): Promise<FinanceSummary> {
  return get<FinanceSummary>('/finanzas/saldos');
}
export function registerMovement(payload: {
  cuenta_id: number;
  monto: string;
  metodo: 'efectivo' | 'transferencia';
}): Promise<FinancialMovement> {
  return post<FinancialMovement>('/finanzas/movimientos', payload);
}
export function reverseMovement(
  id: number,
  motivo: string,
): Promise<FinancialMovement> {
  return post<FinancialMovement>(`/finanzas/movimientos/${id}/reversar`, {
    motivo,
  });
}
