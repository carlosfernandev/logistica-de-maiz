export interface FinancialAccount {
  id: number;
  origen_type: string;
  origen_id: number;
  monto_total: string;
  saldo_pendiente: string;
  estado: string;
}
export interface BalanceGroup {
  entidad_id: number;
  nombre: string;
  saldo_pendiente: string;
  cuentas: FinancialAccount[];
}
export interface FinanceSummary {
  por_pagar: { saldo_total: string; finqueros: BalanceGroup[] };
  por_cobrar: { saldo_total: string; compradores: BalanceGroup[] };
}
export interface FinancialMovement {
  id: number;
  cuenta_id: number;
  tipo: 'pago' | 'cobro' | 'reversa';
  monto: string;
  metodo: string;
  motivo: string | null;
  user_id: number;
  fecha: string;
  saldo_anterior: string;
  saldo_posterior: string;
  movimiento_origen_id: number | null;
  cuenta_origen: string;
  entidad: string;
}
