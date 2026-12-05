import { useMemo, useState, type FormEvent } from 'react';
import { CalendarDays, Check, Truck } from 'lucide-react';
import {
  formatQuantity,
  localDateInput,
} from '../../../shared/utils/formatters';
import type {
  Conductor,
  TripOrder,
  Truck as TruckType,
} from '../types/viajes.types';

import styles from '../pages/ViajesPage.module.css';
import { cx } from '../../../shared/utils/cx';

interface TripCreateFormProps {
  orders: TripOrder[];
  trucks: TruckType[];
  conductors: Conductor[];
  onCreate: (payload: {
    camion_id: number;
    conductor_id: number | null;
    fecha: string;
    recepcion_ids: number[];
  }) => Promise<void>;
}

export function TripCreateForm({
  orders,
  trucks,
  conductors,
  onCreate,
}: TripCreateFormProps) {
  const [truckId, setTruckId] = useState('');
  const [conductorId, setConductorId] = useState('');
  const [selected, setSelected] = useState<number[]>([]);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const available = orders.filter(
    (order) => order.recepcion && !order.recepcion.viaje_id,
  );
  const selectedTruck = trucks.find((truck) => truck.id === Number(truckId));
  const selectedOrders = available.filter((order) =>
    selected.includes(order.recepcion!.id),
  );
  const totalLoad = useMemo(
    () =>
      selectedOrders.reduce(
        (sum, order) => sum + Number(order.recepcion?.qq_reales || 0),
        0,
      ),
    [selectedOrders],
  );

  function toggleReception(id: number) {
    setSelected((current) =>
      current.includes(id)
        ? current.filter((value) => value !== id)
        : [...current, id],
    );
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!selected.length)
      return setError(
        'Selecciona al menos una recepción para consolidar el viaje.',
      );
    setSaving(true);
    setError('');
    const form = new FormData(event.currentTarget);
    try {
      await onCreate({
        camion_id: Number(truckId),
        conductor_id: conductorId ? Number(conductorId) : null,
        fecha: String(form.get('fecha')),
        recepcion_ids: selected,
      });
      setSelected([]);
      setTruckId('');
      setConductorId('');
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo crear el viaje.',
      );
    } finally {
      setSaving(false);
    }
  }

  return (
    <form
      className={styles['trip-create-form']}
      onSubmit={submit}
    >
      {error && (
        <div
          className={styles['form-alert']}
          role="alert"
        >
          {error}
        </div>
      )}
      <div className={styles['trip-form-fields']}>
        <label className={styles['field-label']}>
          Camión
          <select
            name="camion_id"
            required
            value={truckId}
            onChange={(event) => setTruckId(event.target.value)}
          >
            <option value="">Selecciona unidad</option>
            {trucks.map((truck) => (
              <option
                key={truck.id}
                value={truck.id}
              >
                {truck.placa} · {formatQuantity(truck.capacidad_qq)} qq
              </option>
            ))}
          </select>
        </label>
        <label className={styles['field-label']}>
          Conductor <span className={styles['field-unit']}>Opcional</span>
          <select
            name="conductor_id"
            value={conductorId}
            onChange={(event) => setConductorId(event.target.value)}
          >
            <option value="">Sin especificar</option>
            {conductors.map((conductor) => (
              <option
                key={conductor.id}
                value={conductor.id}
              >
                {conductor.name}
              </option>
            ))}
          </select>
          <span className={styles['field-hint']}>
            Elige un conductor registrado o deja “Sin especificar”.
          </span>
        </label>
        <label className={styles['field-label']}>
          Fecha del viaje
          <input
            name="fecha"
            type="date"
            defaultValue={localDateInput()}
            required
          />
        </label>
      </div>
      <div className={styles['reception-pick-heading']}>
        <div>
          <span className={styles['section-kicker']}>
            RECEPCIONES DISPONIBLES
          </span>
          <h3>Consolida la carga</h3>
          <p>Selecciona las recepciones sin viaje asignado.</p>
        </div>
        <span className={styles['count-chip']}>
          {selected.length} seleccionadas
        </span>
      </div>
      {available.length ? (
        <div className={styles['reception-pick-list']}>
          {available.map((order) => {
            const receipt = order.recepcion!;
            const checked = selected.includes(receipt.id);
            return (
              <label
                className={cx(
                  styles,
                  `reception-pick-row ${checked ? 'selected' : ''}`,
                )}
                key={receipt.id}
              >
                <input
                  type="checkbox"
                  checked={checked}
                  onChange={() => toggleReception(receipt.id)}
                />
                <span className={styles['custom-check']}>
                  <Check size={13} />
                </span>
                <span className={styles['reception-pick-copy']}>
                  <strong>{order.nodo?.nombre || `Orden #${order.id}`}</strong>
                  <small>
                    {order.nodo?.territorio?.canton || 'Territorio'} · Recepción
                    #{receipt.id}
                  </small>
                </span>
                <span
                  className={[styles['reception-pick-quantity'], 'tabular-nums']
                    .filter(Boolean)
                    .join(' ')}
                >
                  {formatQuantity(receipt.qq_reales)} qq
                </span>
              </label>
            );
          })}
        </div>
      ) : (
        <div
          className={[styles['empty-state'], styles['compact']]
            .filter(Boolean)
            .join(' ')}
        >
          <strong>No hay recepciones disponibles</strong>
          <p>
            Las recepciones registradas aparecerán aquí mientras no estén
            asignadas a otro viaje.
          </p>
        </div>
      )}
      <div className={styles['trip-form-total']}>
        <CalendarDays size={17} />
        <span>Carga seleccionada</span>
        <strong className={'tabular-nums'}>
          {formatQuantity(totalLoad)} qq
        </strong>
        {selectedTruck && (
          <small>de {formatQuantity(selectedTruck.capacidad_qq)} qq</small>
        )}
      </div>
      <button
        className={[styles['primary-button'], styles['trip-submit']]
          .filter(Boolean)
          .join(' ')}
        disabled={saving || !available.length || !truckId}
      >
        {saving ? (
          'Creando viaje…'
        ) : (
          <>
            <Truck size={17} />
            Crear viaje
          </>
        )}
      </button>
    </form>
  );
}
