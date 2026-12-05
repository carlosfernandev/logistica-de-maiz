export interface AvailableReception {
  id: number;
  viaje_id: number | null;
  qq_reales: string;
  humedad: string;
  impurezas: string;
  fecha_hora_real: string;
}

export interface TripOrder {
  id: number;
  estado: string;
  recepcion?: AvailableReception | null;
  nodo?: {
    id: number;
    nombre: string;
    territorio?: { canton: string; parroquia: string };
  };
}

export interface Truck {
  id: number;
  placa: string;
  capacidad_qq: string;
}

export interface Conductor {
  id: number;
  name: string;
  email: string;
  rol: 'Conductor';
}

export interface TripReception extends AvailableReception {
  nodo?: { nombre: string; territorio?: { canton: string } };
}

export interface Trip {
  id: number;
  camion_id: number;
  camion?: Truck;
  conductor_id: number | null;
  conductor?: { id: number; name: string; rol: string } | null;
  conductor_display: string;
  fecha: string;
  estado: 'Abierto' | 'Cerrado';
  peso_entregado: string | null;
  merma: string | null;
  carga_total: string;
  capacidad_qq: string;
  excede_capacidad: boolean;
  exceso_qq: string;
  recepciones?: TripReception[];
}
