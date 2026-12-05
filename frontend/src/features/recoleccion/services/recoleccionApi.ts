import { get, post, put } from '../../../shared/api/httpClient';
import type {
  FincaOption,
  OrdenRecoleccion,
  PriceResult,
  ReceptionPayload,
  Recepcion,
} from '../types/recoleccion.types';

export function listOrders(state?: string): Promise<OrdenRecoleccion[]> {
  return get<OrdenRecoleccion[]>(
    `/ordenes${state ? `?estado=${encodeURIComponent(state)}` : ''}`,
  );
}

export function listFarms(): Promise<FincaOption[]> {
  return get<FincaOption[]>('/nodos?tipo=finca');
}

export function createOrder(
  payload: Record<string, unknown>,
): Promise<OrdenRecoleccion> {
  return post<OrdenRecoleccion>('/ordenes', payload);
}

export function registerReception(
  payload: ReceptionPayload,
): Promise<Recepcion> {
  return post<Recepcion>('/recepciones', payload);
}

export function confirmReceptionPrice(
  id: number,
  price: string,
  confirmarFueraBanda = false,
): Promise<PriceResult> {
  return put<PriceResult>(`/recepciones/${id}/precio`, {
    precio_final: price,
    confirmar_fuera_banda: confirmarFueraBanda,
  });
}
