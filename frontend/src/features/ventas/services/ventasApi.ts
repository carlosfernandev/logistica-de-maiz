import {
  downloadFile,
  get,
  patch,
  post,
  put,
} from '../../../shared/api/httpClient';
import type {
  BuyerOption,
  NodeOption,
  OrderCreated,
  Pedido,
  StockOption,
} from '../types/ventas.types';

export function listOrders(): Promise<Pedido[]> {
  return get<Pedido[]>('/pedidos');
}
export function listBuyers(): Promise<BuyerOption[]> {
  return get<BuyerOption[]>('/compradores');
}
export function listNodes(): Promise<NodeOption[]> {
  return get<NodeOption[]>('/nodos');
}
export function listStock(): Promise<{ nodos: StockOption[] }> {
  return get<{ nodos: StockOption[] }>('/inventario');
}
export function createOrder(
  payload: Record<string, unknown>,
): Promise<OrderCreated> {
  return post<OrderCreated>('/pedidos', payload);
}
export function changeOrderStatus(
  id: number,
  estado: string,
  cantidad_recibida?: string,
): Promise<Pedido> {
  return put<Pedido>(`/pedidos/${id}/estado`, {
    estado,
    ...(cantidad_recibida ? { cantidad_recibida } : {}),
  });
}
export function saveInvoice(
  id: number,
  numero_factura: string,
): Promise<Pedido> {
  return patch<Pedido>(`/pedidos/${id}/factura`, { numero_factura });
}
export function downloadReceipt(id: number): Promise<void> {
  return downloadFile(`/pedidos/${id}/comprobante`, `pedido-${id}.pdf`);
}
