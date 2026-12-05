export type EstadoPedido =
  'Pendiente' | 'Pagado' | 'Procesando' | 'Enviado' | 'Cancelado';

export interface ItemPedido {
  id?: number;
  descripcion: string;
  qq_solicitados: string;
  precio_qq: string;
  subtotal?: string;
}

export interface Pedido {
  id: number;
  comprador_id: number;
  comprador?: { id: number; nombre: string; punto_entrega?: string | null };
  nodo_origen_id: number;
  nodo_origen?: { id: number; nombre: string };
  fecha_entrega: string;
  numero_factura: string | null;
  estado: EstadoPedido;
  total: string;
  cantidad_solicitada: string;
  cantidad_recibida: string | null;
  comprobante_disponible: boolean;
  items: ItemPedido[];
}

export interface BuyerOption {
  id: number;
  nombre: string;
  punto_entrega?: string | null;
}
export interface NodeOption {
  id: number;
  nombre: string;
  tipo: string;
}
export interface StockOption {
  nodo_id: number;
  nombre: string;
  tipo: string;
  stock_qq: string;
}
export interface OrderCreated extends Pedido {
  stock_disponible: string;
  advertencia_stock: boolean;
}
