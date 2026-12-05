import { useCallback, useEffect, useState, type FormEvent } from 'react';
import { ArrowLeft, Search, Truck } from 'lucide-react';
import type { User } from '../../../shared/types/api.types';
import { TripCreateForm } from '../components/TripCreateForm';
import { TripDetail } from '../components/TripDetail';
import { closeTrip, createTrip, getTrip, listTripOrders, listTrucks } from '../services/viajesApi';
import type { Trip, TripOrder, Truck as TruckType } from '../types/viajes.types';

function lastTripKey(tenantId: number): string {
  return `maiz.last-trip.${tenantId}`;
}

export function ViajesPage({ user }: { user: User }) {
  const [orders, setOrders] = useState<TripOrder[]>([]);
  const [trucks, setTrucks] = useState<TruckType[]>([]);
  const [trip, setTrip] = useState<Trip | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [tripNumber, setTripNumber] = useState('');
  const [searching, setSearching] = useState(false);

  const reloadOperations = useCallback(async () => {
    if (user.rol !== 'Jefe') return;
    setError('');
    try {
      const [orderList, truckList] = await Promise.all([listTripOrders(), listTrucks()]);
      setOrders(orderList);
      setTrucks(truckList);
    } catch (exception) {
      setError(exception instanceof Error ? exception.message : 'No se pudieron cargar los datos del viaje.');
    } finally {
      setLoading(false);
    }
  }, [user.rol]);

  useEffect(() => {
    let active = true;
    const storedId = sessionStorage.getItem(lastTripKey(user.tenant_id));
    if (user.rol !== 'Jefe') {
      if (storedId) getTrip(Number(storedId)).then((storedTrip) => active && setTrip(storedTrip)).catch(() => sessionStorage.removeItem(lastTripKey(user.tenant_id))).finally(() => active && setLoading(false));
      else setLoading(false);
      return () => { active = false; };
    }
    Promise.all([listTripOrders(), listTrucks()])
      .then(async ([orderList, truckList]) => {
        if (!active) return;
        setOrders(orderList);
        setTrucks(truckList);
        if (storedId) {
          try { setTrip(await getTrip(Number(storedId))); } catch { sessionStorage.removeItem(lastTripKey(user.tenant_id)); }
        }
      })
      .catch((exception: Error) => active && setError(exception.message || 'No se pudieron cargar los datos del viaje.'))
      .finally(() => active && setLoading(false));
    return () => { active = false; };
  }, [user.tenant_id]);

  async function openTrip(id: number) {
    setSearching(true);
    setError('');
    try {
      const result = await getTrip(id);
      setTrip(result);
      sessionStorage.setItem(lastTripKey(user.tenant_id), String(result.id));
      setTripNumber('');
    } catch (exception) {
      setError(exception instanceof Error ? exception.message : 'No se encontró ese viaje.');
    } finally {
      setSearching(false);
    }
  }

  async function searchTrip(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (Number(tripNumber) > 0) await openTrip(Number(tripNumber));
  }

  async function submitTrip(payload: { camion_id: number; conductor_id: number; fecha: string; recepcion_ids: number[] }) {
    const created = await createTrip(payload);
    sessionStorage.setItem(lastTripKey(user.tenant_id), String(created.id));
    setTrip(created);
    try { setTrip(await getTrip(created.id)); } catch { /* El detalle creado sigue visible mientras la API responde. */ }
    await reloadOperations();
  }

  async function submitClose(weight: string) {
    if (!trip) return;
    await closeTrip(trip.id, weight);
    const closed = await getTrip(trip.id);
    setTrip(closed);
    await reloadOperations();
  }

  const canCreate = user.rol === 'Jefe';
  const availableCount = canCreate ? orders.filter((order) => order.recepcion && !order.recepcion.viaje_id).length : null;

  return (
    <div className="trips-page page-content">
      <div className="page-heading-row"><div><div className="eyebrow page-eyebrow">CONSOLIDACIÓN Y ENTREGA</div><h1>Viajes</h1><p>{canCreate ? 'Combina recepciones, controla la capacidad y registra la merma al entregar.' : 'Consulta la carga asignada y confirma el peso recibido en destino.'}</p></div>{canCreate && <div className="trip-availability"><Truck size={17} /><span><strong>{availableCount}</strong> recepciones listas</span></div>}</div>
      {error && <div className="dashboard-alert" role="alert"><span>{error}</span><button className="text-button" onClick={() => setError('')}>Cerrar</button></div>}
      <div className="trip-search-row"><div><span className="section-kicker">CONSULTA</span><strong>¿Buscas un viaje existente?</strong></div><form onSubmit={searchTrip}><label className="trip-search-input"><Search size={16} /><input type="number" min="1" inputMode="numeric" value={tripNumber} onChange={(event) => setTripNumber(event.target.value)} placeholder="Ingresa el número de viaje" aria-label="Número de viaje" required /></label><button className="secondary-button" disabled={searching}>{searching ? 'Buscando…' : 'Consultar'}</button></form></div>

      <div className={`trips-workspace ${trip && canCreate ? 'has-trip' : ''}`}>
        {canCreate && <section className="trip-create-panel panel"><div className="panel-heading"><div><span className="section-kicker">NUEVA CONSOLIDACIÓN</span><h2>Armar viaje</h2></div><span className="count-chip">{trucks.length} camiones</span></div>{loading ? <div className="catalog-loading"><span className="loader" />Cargando operación…</div> : <TripCreateForm user={user} orders={orders} trucks={trucks} onCreate={submitTrip} />}</section>}
        {trip ? <div className="trip-detail-column">{canCreate && <button className="inline-link back-to-trip" onClick={() => setTrip(null)}><ArrowLeft size={15} />Ocultar detalle del viaje</button>}<TripDetail trip={trip} canClose={user.rol === 'Jefe' || user.rol === 'Conductor'} onClose={submitClose} /></div> : <aside className="trip-guide-card"><div className="guide-number">01</div><span className="section-kicker">{canCreate ? 'PASOS DEL VIAJE' : 'CONSULTA DE VIAJE'}</span><h2>{canCreate ? 'De la finca al destino' : 'Ingresa el número de tu viaje'}</h2><div className="guide-step"><span>01</span><div><strong>{canCreate ? 'Consolida' : 'Consulta tu carga'}</strong><p>{canCreate ? 'Selecciona recepciones y asigna camión.' : 'Pide al Jefe el número asignado a tu viaje.'}</p></div></div><div className="guide-step"><span>02</span><div><strong>{canCreate ? 'Revisa la carga' : 'Revisa la capacidad'}</strong><p>{canCreate ? 'La alerta aparece al superar el 90 %.' : 'Confirma las recepciones que transportas.'}</p></div></div><div className="guide-step"><span>03</span><div><strong>Cierra en destino</strong><p>Registra el peso recibido y calcula la merma.</p></div></div></aside>}
      </div>
    </div>
  );
}
