import { get } from '../../../shared/api/httpClient';
import type {
  DashboardMetrics,
  FinanceSummary,
  InventorySummary,
} from '../types/dashboard.types';

export async function getDashboardMetrics(
  isJefe: boolean,
): Promise<DashboardMetrics> {
  const [stock, finances] = await Promise.all([
    get<InventorySummary>('/inventario'),
    isJefe ? get<FinanceSummary>('/finanzas/saldos') : Promise.resolve(null),
  ]);
  return { stock, finances };
}
