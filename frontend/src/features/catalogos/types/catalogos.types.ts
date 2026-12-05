export type CatalogKey = 'nodos' | 'finqueros' | 'compradores' | 'camiones';

export interface Territorio {
  id: number;
  provincia: string;
  canton: string;
  parroquia: string;
}

export interface Nodo {
  id: number;
  nombre: string;
  tipo: 'finca' | 'acopio' | 'bodega' | 'punto_venta';
  territorio_id: number;
  territorio?: Territorio;
  finquero_id: number | null;
  finquero?: Finquero;
  coordenadas?: string | null;
}

export interface Finquero {
  id: number;
  nombre: string;
  telefono?: string | null;
  nodos?: Nodo[];
}

export interface Comprador {
  id: number;
  nombre: string;
  telefono?: string | null;
  punto_entrega?: string | null;
}

export interface Camion {
  id: number;
  placa: string;
  capacidad_qq: string;
}

export type CatalogRecord = Nodo | Finquero | Comprador | Camion;

export const CATALOG_TABS: Array<{ key: CatalogKey; label: string }> = [
  { key: 'nodos', label: 'Fincas y nodos' },
  { key: 'finqueros', label: 'Finqueros' },
  { key: 'compradores', label: 'Compradores' },
  { key: 'camiones', label: 'Camiones' },
];
