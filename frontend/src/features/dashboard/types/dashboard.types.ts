export interface InventorySummary {
  nodos: Array<{
    nodo_id: number;
    nombre: string;
    tipo: string;
    stock_qq: string;
  }>;
  stock_total: string;
  total_en_transito: string;
}

export interface BalanceGroup {
  entidad_id: number;
  nombre: string;
  saldo_pendiente: string;
  cuentas: Array<{
    id: number;
    origen_type: string;
    origen_id: number;
    monto_total: string;
    saldo_pendiente: string;
    estado: string;
  }>;
}

export interface FinanceSummary {
  por_pagar: { saldo_total: string; finqueros: BalanceGroup[] };
  por_cobrar: { saldo_total: string; compradores: BalanceGroup[] };
}

export interface DashboardMetrics {
  stock: InventorySummary | null;
  finances: FinanceSummary | null;
}
