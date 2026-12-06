import { get } from '../../../shared/api/httpClient';
import type { UserRole } from '../../../shared/types/api.types';
import type {
  DashboardMetrics,
  FinanceSummary,
  InventorySummary,
} from '../types/dashboard.types';

export async function getDashboardMetrics(
  role: UserRole,
): Promise<DashboardMetrics> {
  const canReadInventory = role !== 'Conductor';
  const canReadFinances = role === 'Jefe';

  const [stock, finances] = await Promise.all([
    canReadInventory
      ? get<InventorySummary>('/inventario')
      : Promise.resolve(null),
    canReadFinances
      ? get<FinanceSummary>('/finanzas/saldos')
      : Promise.resolve(null),
  ]);
  return { stock, finances };
}
