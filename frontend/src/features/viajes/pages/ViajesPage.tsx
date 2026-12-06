import { useCallback, useEffect, useState, type FormEvent } from 'react';
import { ArrowLeft, Search, Truck } from 'lucide-react';
import type { User } from '../../../shared/types/api.types';
import { TripCreateForm } from '../components/TripCreateForm';
import { TripDetail } from '../components/TripDetail';
import {
  closeTrip,
  createTrip,
  getTrip,
  listConductors,
  listTripOrders,
  listTrucks,
} from '../services/viajesApi';
import type {
  Conductor,
  Trip,
  TripOrder,
  Truck as TruckType,
} from '../types/viajes.types';

import styles from './ViajesPage.module.css';
import { cx } from '../../../shared/utils/cx';

function lastTripKey(tenantId: number): string {
  return `maiz.last-trip.${tenantId}`;
}

export function ViajesPage({ user }: { user: User }) {
  const [orders, setOrders] = useState<TripOrder[]>([]);
  const [trucks, setTrucks] = useState<TruckType[]>([]);
  const [conductors, setConductors] = useState<Conductor[]>([]);
  const [trip, setTrip] = useState<Trip | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [tripNumber, setTripNumber] = useState('');
  const [searching, setSearching] = useState(false);

  const reloadOperations = useCallback(async () => {
    if (user.rol !== 'Jefe') return;
    setError('');
    try {
      const [orderList, truckList, conductorList] = await Promise.all([
        listTripOrders(),
        listTrucks(),
        listConductors(),
      ]);
      setOrders(orderList);
      setTrucks(truckList);
      setConductors(conductorList);
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudieron cargar los datos del viaje.',
      );
    } finally {
      setLoading(false);
    }
  }, [user.rol]);

  useEffect(() => {
    let active = true;
    const storedId = sessionStorage.getItem(lastTripKey(user.tenant_id));
    if (user.rol !== 'Jefe') {
      if (storedId)
        getTrip(Number(storedId))
          .then((storedTrip) => active && setTrip(storedTrip))
          .catch(() => sessionStorage.removeItem(lastTripKey(user.tenant_id)))
          .finally(() => active && setLoading(false));
      else setLoading(false);
      return () => {
        active = false;
      };
    }
    Promise.all([listTripOrders(), listTrucks(), listConductors()])
      .then(async ([orderList, truckList, conductorList]) => {
        if (!active) return;
        setOrders(orderList);
        setTrucks(truckList);
        setConductors(conductorList);
        if (storedId) {
          try {
            setTrip(await getTrip(Number(storedId)));
          } catch {
            sessionStorage.removeItem(lastTripKey(user.tenant_id));
          }
        }
      })
      .catch(
        (exception: Error) =>
          active &&
          setError(
            exception.message || 'No se pudieron cargar los datos del viaje.',
          ),
      )
      .finally(() => active && setLoading(false));
    return () => {
      active = false;
    };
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
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se encontró ese viaje.',
      );
    } finally {
      setSearching(false);
    }
  }

  async function searchTrip(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (Number(tripNumber) > 0) await openTrip(Number(tripNumber));
  }

  async function submitTrip(payload: {
    camion_id: number;
    conductor_id: number | null;
    fecha: string;
    recepcion_ids: number[];
  }) {
    const created = await createTrip(payload);
    sessionStorage.setItem(lastTripKey(user.tenant_id), String(created.id));
    setTrip(created);
    try {
      setTrip(await getTrip(created.id));
    } catch {
      /* El detalle creado sigue visible mientras la API responde. */
    }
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
  const availableCount = canCreate
    ? orders.filter((order) => order.recepcion && !order.recepcion.viaje_id)
        .length
    : null;

  return (
    <div
      className={[styles['trips-page'], styles['page-content']]
        .filter(Boolean)
        .join(' ')}
    >
      <div className={styles['page-heading-row']}>
        <div>
          <div
            className={[styles['eyebrow'], styles['page-eyebrow']]
              .filter(Boolean)
              .join(' ')}
          >
            CONSOLIDACIÓN Y ENTREGA
          </div>
          <h1>Viajes</h1>
          <p>
            {canCreate
              ? 'Combina recepciones, controla la capacidad y registra la merma al entregar.'
              : 'Consulta la carga asignada y confirma el peso recibido en destino.'}
          </p>
        </div>
        {canCreate && (
          <div className={styles['trip-availability']}>
            <Truck size={17} />
            <span>
              <strong>{availableCount}</strong> recepciones listas
            </span>
          </div>
        )}
      </div>
      {error && (
        <div
          className={styles['dashboard-alert']}
          role="alert"
        >
          <span>{error}</span>
          <button
            className={styles['text-button']}
            onClick={() => setError('')}
          >
            Cerrar
          </button>
        </div>
      )}
      <div className={styles['trip-search-row']}>
        <div>
          <span className={styles['section-kicker']}>CONSULTA</span>
          <strong>¿Buscas un viaje existente?</strong>
        </div>
        <form onSubmit={searchTrip}>
          <label className={styles['trip-search-input']}>
            <Search size={16} />
            <input
              type="number"
              min="1"
              inputMode="numeric"
              value={tripNumber}
              onChange={(event) => setTripNumber(event.target.value)}
              placeholder="Ingresa el número de viaje"
              aria-label="Número de viaje"
              required
            />
          </label>
          <button
            className={styles['secondary-button']}
            disabled={searching}
          >
            {searching ? 'Buscando…' : 'Consultar'}
          </button>
        </form>
      </div>

      <div
        className={cx(
          styles,
          `trips-workspace ${trip && canCreate ? 'has-trip' : ''}`,
        )}
      >
        {canCreate && (
          <section
            className={[styles['trip-create-panel'], styles['panel']]
              .filter(Boolean)
              .join(' ')}
          >
            <div className={styles['panel-heading']}>
              <div>
                <span className={styles['section-kicker']}>
                  NUEVA CONSOLIDACIÓN
                </span>
                <h2>Armar viaje</h2>
              </div>
              <span className={styles['count-chip']}>
                {trucks.length} camiones
              </span>
            </div>
            {loading ? (
              <div className={styles['catalog-loading']}>
                <span className={styles['loader']} />
                Cargando operación…
              </div>
            ) : (
              <TripCreateForm
                orders={orders}
                trucks={trucks}
                conductors={conductors}
                onCreate={submitTrip}
              />
            )}
          </section>
        )}
        {trip ? (
          <div className={styles['trip-detail-column']}>
            {canCreate && (
              <button
                className={[styles['inline-link'], styles['back-to-trip']]
                  .filter(Boolean)
                  .join(' ')}
                onClick={() => setTrip(null)}
              >
                <ArrowLeft size={15} />
                Ocultar detalle del viaje
              </button>
            )}
            <TripDetail
              trip={trip}
              canClose={user.rol === 'Jefe' || user.rol === 'Conductor'}
              onClose={submitClose}
            />
          </div>
        ) : (
          <aside className={styles['trip-guide-card']}>
            <div className={styles['guide-number']}>01</div>
            <span className={styles['section-kicker']}>
              {canCreate ? 'PASOS DEL VIAJE' : 'CONSULTA DE VIAJE'}
            </span>
            <h2>
              {canCreate
                ? 'De la finca al destino'
                : 'Ingresa el número de tu viaje'}
            </h2>
            {!loading && !canCreate && (
              <p role="status">
                No tienes viajes asignados o consultados todavía. Pide al Jefe
                el número de viaje para consultar tu carga.
              </p>
            )}
            <div className={styles['guide-step']}>
              <span>01</span>
              <div>
                <strong>{canCreate ? 'Consolida' : 'Consulta tu carga'}</strong>
                <p>
                  {canCreate
                    ? 'Selecciona recepciones y asigna camión.'
                    : 'Pide al Jefe el número asignado a tu viaje.'}
                </p>
              </div>
            </div>
            <div className={styles['guide-step']}>
              <span>02</span>
              <div>
                <strong>
                  {canCreate ? 'Revisa la carga' : 'Revisa la capacidad'}
                </strong>
                <p>
                  {canCreate
                    ? 'La alerta aparece al superar el 90 %.'
                    : 'Confirma las recepciones que transportas.'}
                </p>
              </div>
            </div>
            <div className={styles['guide-step']}>
              <span>03</span>
              <div>
                <strong>Cierra en destino</strong>
                <p>Registra el peso recibido y calcula la merma.</p>
              </div>
            </div>
          </aside>
        )}
      </div>
    </div>
  );
}
