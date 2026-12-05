interface ReceptionNode {
  id: number;
  nombre: string;
  territorio?: { canton: string; parroquia: string };
  finquero?: { id: number; nombre: string };
}

export interface FincaOption {
  id: number;
  nombre: string;
  territorio?: { canton: string; parroquia?: string };
}

export interface Recepcion {
  id: number;
  orden_recoleccion_id: number;
  nodo_id: number;
  viaje_id: number | null;
  qq_reales: string;
  humedad: string;
  impurezas: string;
  precio_final: string | null;
  total: string | null;
  fecha_hora_real: string;
  observaciones?: string | null;
  nodo?: ReceptionNode;
}

export interface OrdenRecoleccion {
  id: number;
  nodo_id: number;
  nodo?: ReceptionNode;
  qq_estimados: string;
  fecha_prevista: string;
  precio_pactado: string | null;
  estado: string;
  recepcion?: Recepcion | null;
}

export interface ReceptionPayload {
  orden_id: number;
  qq_reales: string;
  humedad: string;
  impurezas: string;
  fecha_hora_real: string;
  observaciones?: string;
}

export interface PriceResult {
  confirmada: boolean;
  advertencia_precio: boolean;
  mensaje?: string;
  cuenta_por_pagar_id?: number;
}
