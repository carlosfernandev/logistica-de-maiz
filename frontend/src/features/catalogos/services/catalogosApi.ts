import { get, post, put, remove } from '../../../shared/api/httpClient';
import type {
  CatalogKey,
  CatalogRecord,
  Territorio,
} from '../types/catalogos.types';

const COLLECTIONS: Record<CatalogKey, string> = {
  nodos: '/nodos',
  finqueros: '/finqueros',
  compradores: '/compradores',
  camiones: '/camiones',
};

export function listCatalog<T extends CatalogRecord>(
  key: CatalogKey,
): Promise<T[]> {
  return get<T[]>(COLLECTIONS[key]);
}

export function listTerritories(): Promise<Territorio[]> {
  return get<Territorio[]>('/territorios');
}

export function saveCatalog<T extends CatalogRecord>(
  key: CatalogKey,
  id: number | null,
  payload: Record<string, unknown>,
): Promise<T> {
  const path = `${COLLECTIONS[key]}${id ? `/${id}` : ''}`;
  return id ? put<T>(path, payload) : post<T>(path, payload);
}

export function deleteCatalog(key: CatalogKey, id: number): Promise<null> {
  return remove<null>(`${COLLECTIONS[key]}/${id}`);
}
