import { get, post, put } from '../../../shared/api/httpClient';
import type { Trip, TripOrder, Truck } from '../types/viajes.types';

export function listTripOrders(): Promise<TripOrder[]> {
  return get<TripOrder[]>('/ordenes');
}

export function listTrucks(): Promise<Truck[]> {
  return get<Truck[]>('/camiones');
}

export function createTrip(payload: { camion_id: number; conductor_id: number; fecha: string; recepcion_ids: number[] }): Promise<Trip> {
  return post<Trip>('/viajes', payload);
}

export function getTrip(id: number): Promise<Trip> {
  return get<Trip>(`/viajes/${id}`);
}

export function closeTrip(id: number, pesoEntregado: string): Promise<Trip> {
  return put<Trip>(`/viajes/${id}/cerrar`, { peso_entregado: pesoEntregado });
}
