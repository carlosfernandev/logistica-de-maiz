import { get } from '../../../shared/api/httpClient';
import type { UserRole } from '../../../shared/types/api.types';
import type {
  ActionableSummary,
  DashboardMetrics,
  DashboardOrderSummary,
  DashboardSaleSummary,
  FinanceSummary,
  InventorySummary,
} from '../types/dashboard.types';

function computeActionable(
  stock: InventorySummary | null,
  finances: FinanceSummary | null,
  orders: DashboardOrderSummary[],
  sales: DashboardSaleSummary[],
): ActionableSummary {
  const pendingPriceCount = orders.filter(
    (order) => order.recepcion && order.recepcion.precio_final === null,
  ).length;

  const stockByNode = new Map<number, number>(
    (stock?.nodos ?? []).map((nodo) => [
      nodo.nodo_id,
      Number(nodo.stock_qq || 0),
    ]),
  );

  const openSales = sales.filter(
    (sale) => sale.estado === 'Pendiente' || sale.estado === 'Pagado',
  );

  const stockCommittedQq = openSales.reduce(
    (acc, sale) => acc + Number(sale.cantidad_solicitada || 0),
    0,
  );

  const dispatchableOrdersCount = openSales.filter((sale) => {
    const requested = Number(sale.cantidad_solicitada || 0);
    const available = stockByNode.get(sale.nodo_origen_id) ?? 0;
    return requested > 0 && available >= requested;
  }).length;

  return {
    pendingPriceCount,
    stockAvailableQq: Number(stock?.stock_total || 0),
    stockCommittedQq,
    dispatchableOrdersCount,
    pendingReceivablesCount: finances?.por_cobrar.compradores.length ?? 0,
    pendingReceivablesTotal: finances?.por_cobrar.saldo_total ?? '0.00',
  };
}

export async function getDashboardMetrics(
  role: UserRole,
): Promise<DashboardMetrics> {
  const canReadInventory = role !== 'Conductor';
  const canReadFinances = role === 'Jefe';
  const canReadOrders = role === 'Jefe' || role === 'Recolector';
  const canReadSales = role === 'Jefe' || role === 'Admin';

  const [stock, finances, orders, sales] = await Promise.all([
    canReadInventory
      ? get<InventorySummary>('/inventario')
      : Promise.resolve(null),
    canReadFinances
      ? get<FinanceSummary>('/finanzas/saldos')
      : Promise.resolve(null),
    canReadOrders
      ? get<DashboardOrderSummary[]>('/ordenes')
      : Promise.resolve([]),
    canReadSales
      ? get<DashboardSaleSummary[]>('/pedidos')
      : Promise.resolve([]),
  ]);

  return {
    stock,
    finances,
    actionable: computeActionable(stock, finances, orders, sales),
  };
}
