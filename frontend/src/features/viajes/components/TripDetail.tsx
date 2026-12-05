import { useState, type FormEvent } from 'react';
import { AlertTriangle, CheckCircle2, Scale, Truck } from 'lucide-react';
import { CapacityBar } from '../../../shared/components/CapacityBar';
import { formatDate, formatQuantity } from '../../../shared/utils/formatters';
import type { Trip } from '../types/viajes.types';

interface TripDetailProps {
  trip: Trip;
  canClose: boolean;
  onClose: (weight: string) => Promise<void>;
}

export function TripDetail({ trip, canClose, onClose }: TripDetailProps) {
  const [weight, setWeight] = useState('');
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setError('');
    try {
      await onClose(weight);
    } catch (exception) {
      setError(exception instanceof Error ? exception.message : 'No se pudo cerrar el viaje.');
    } finally {
      setSaving(false);
    }
  }

  return (
    <section className="trip-detail panel">
      <div className="trip-detail-header"><div><span className="section-kicker">VIAJE · #{String(trip.id).padStart(4, '0')}</span><h2>{trip.camion?.placa || `Camión ${trip.camion_id}`}</h2><p>{trip.conductor?.name || `Conductor ${trip.conductor_id}`} · {formatDate(trip.fecha, { day: '2-digit', month: 'long', year: 'numeric' })}</p></div><span className={`trip-status ${trip.estado === 'Cerrado' ? 'closed' : 'open'}`}>{trip.estado}</span></div>
      <div className="trip-capacity-block"><div className="trip-capacity-heading"><span><Truck size={16} /> Carga consolidada</span>{trip.excede_capacidad && <span className="overload-badge"><AlertTriangle size={14} /> Exceso {formatQuantity(trip.exceso_qq)} qq</span>}</div><CapacityBar load={trip.carga_total} capacity={trip.capacidad_qq} /></div>
      <div className="trip-receptions"><div className="trip-receptions-head"><strong>Recepciones asignadas</strong><span>{trip.recepciones?.length || 0} fincas</span></div>{trip.recepciones?.map((receipt) => <div className="trip-reception-row" key={receipt.id}><div><strong>{receipt.nodo?.nombre || `Recepción #${receipt.id}`}</strong><span>{receipt.nodo?.territorio?.canton || 'Finca'}</span></div><strong className="tabular-nums">{formatQuantity(receipt.qq_reales)} qq</strong></div>)}</div>
      {trip.estado === 'Cerrado' ? <div className="trip-closed-summary"><CheckCircle2 size={19} /><div><strong>Viaje entregado</strong><span>Entregado: {formatQuantity(trip.peso_entregado)} qq</span></div><div className="merma-value"><span>Merma</span><strong className="tabular-nums">{formatQuantity(trip.merma)} qq</strong></div></div> : canClose ? <form className="trip-close-form" onSubmit={submit}>{error && <div className="form-alert" role="alert">{error}</div>}<div className="close-form-heading"><div><Scale size={18} /><strong>Cerrar viaje</strong></div><span>Registra el peso que llegó a destino</span></div><label>Peso entregado <span className="field-unit">qq</span><input type="number" inputMode="decimal" min="0" step="0.01" value={weight} onChange={(event) => setWeight(event.target.value)} placeholder={trip.carga_total} required /></label><button className="primary-button" disabled={saving}>{saving ? 'Guardando cierre…' : 'Confirmar entrega y calcular merma'}</button></form> : <p className="trip-readonly-note">El cierre del viaje está disponible para el Jefe o el Conductor asignado.</p>}
    </section>
  );
}
