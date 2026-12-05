import { MapPin, Pencil, Phone, Trash2, Truck } from 'lucide-react';
import { formatQuantity } from '../../../shared/utils/formatters';
import type { CatalogKey, CatalogRecord } from '../types/catalogos.types';

interface CatalogCardProps {
  kind: CatalogKey;
  record: CatalogRecord;
  onEdit: () => void;
  onDelete: () => void;
}

export function CatalogCard({ kind, record, onEdit, onDelete }: CatalogCardProps) {
  let title = '';
  let detail = '';
  let meta = '';
  let marker = 'neutral';
  let hasPhone = false;

  if (kind === 'nodos' && 'tipo' in record) {
    title = record.nombre;
    detail = record.territorio ? `${record.territorio.parroquia} · ${record.territorio.canton}` : 'Territorio registrado';
    meta = record.finquero?.nombre || record.coordenadas || 'Sin finquero asignado';
    marker = record.tipo === 'finca' ? 'farm' : record.tipo === 'acopio' ? 'acopio' : record.tipo === 'punto_venta' ? 'sale' : 'warehouse';
  } else if (kind === 'finqueros' && 'nodos' in record) {
    title = record.nombre;
    detail = record.telefono || `${record.nodos?.length || 0} fincas asociadas`;
    meta = `${record.nodos?.length || 0} fincas asociadas`;
    hasPhone = Boolean(record.telefono);
  } else if (kind === 'compradores' && 'punto_entrega' in record) {
    title = record.nombre;
    detail = record.punto_entrega || 'Sin punto de entrega registrado';
    meta = record.telefono || 'Sin teléfono registrado';
  } else if (kind === 'camiones' && 'placa' in record) {
    title = record.placa;
    detail = `${formatQuantity(record.capacidad_qq)} qq de capacidad`;
    meta = 'Unidad de transporte';
    marker = 'truck';
  }

  return (
    <article className="catalog-card">
      <span className={`catalog-pin ${marker}`}>{kind === 'camiones' ? <Truck size={17} /> : <MapPin size={17} />}</span>
      <div className="catalog-card-main"><div className="catalog-card-title-row"><h3>{title}</h3>{kind === 'nodos' && 'tipo' in record && <span className={`node-type-badge ${marker}`}>{record.tipo.replace('_', ' ')}</span>}</div><p>{detail}</p><span className="catalog-card-meta">{hasPhone ? <Phone size={12} /> : null}{meta}</span></div>
      <div className="catalog-card-actions"><button className="catalog-action" aria-label={`Editar ${title}`} onClick={onEdit}><Pencil size={15} /></button><button className="catalog-action delete" aria-label={`Eliminar ${title}`} onClick={onDelete}><Trash2 size={15} /></button></div>
    </article>
  );
}
