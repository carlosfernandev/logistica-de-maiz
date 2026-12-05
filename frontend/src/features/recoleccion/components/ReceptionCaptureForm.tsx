import { useState, type FormEvent } from 'react';
import { CheckCircle2, ClipboardCheck, Info, ShieldCheck } from 'lucide-react';
import { formatQuantity } from '../../../shared/utils/formatters';
import type {
  OrdenRecoleccion,
  ReceptionPayload,
} from '../types/recoleccion.types';

import styles from '../pages/AcopioPage.module.css';

interface ReceptionCaptureFormProps {
  orders: OrdenRecoleccion[];
  onSubmit: (payload: ReceptionPayload) => Promise<void>;
}

function localDateTime(): string {
  const offset = new Date().getTimezoneOffset() * 60000;
  return new Date(Date.now() - offset).toISOString().slice(0, 16);
}

export function ReceptionCaptureForm({
  orders,
  onSubmit,
}: ReceptionCaptureFormProps) {
  const [orderId, setOrderId] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [saved, setSaved] = useState(false);
  const selectedOrder = orders.find((order) => order.id === Number(orderId));

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!orderId) return setError('Selecciona la orden de recolección.');
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    const payload: ReceptionPayload = {
      orden_id: Number(orderId),
      qq_reales: String(form.get('qq_reales')),
      humedad: String(form.get('humedad')),
      impurezas: String(form.get('impurezas')),
      fecha_hora_real: String(form.get('fecha_hora_real')),
      observaciones: String(form.get('observaciones') || '').trim(),
    };
    setError('');
    setSubmitting(true);
    try {
      await onSubmit(payload);
      setSaved(true);
      formElement.reset();
      setOrderId('');
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo guardar la recepción.',
      );
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <form
      className={styles['reception-form']}
      onSubmit={handleSubmit}
    >
      {saved && (
        <div className={styles['success-banner']}>
          <CheckCircle2 size={18} />
          Recepción guardada. El Jefe revisará el precio final.
        </div>
      )}
      {error && (
        <div
          className={styles['form-alert']}
          role="alert"
        >
          {error}
        </div>
      )}
      <label className={styles['field-label']}>
        Orden de recolección
        <select
          name="orden_id"
          value={orderId}
          onChange={(event) => setOrderId(event.target.value)}
          required
        >
          <option value="">Elige la finca que estás recibiendo</option>
          {orders.map((order) => (
            <option
              key={order.id}
              value={order.id}
            >
              Orden #{order.id} · {order.nodo?.nombre || 'Finca'} ·{' '}
              {formatQuantity(order.qq_estimados)} qq
            </option>
          ))}
        </select>
      </label>
      {selectedOrder && (
        <div className={styles['order-context']}>
          <div className={styles['order-context-icon']}>
            <ClipboardCheck size={19} />
          </div>
          <div>
            <strong>{selectedOrder.nodo?.nombre}</strong>
            <span>
              {selectedOrder.nodo?.territorio?.parroquia},{' '}
              {selectedOrder.nodo?.territorio?.canton} ·{' '}
              {selectedOrder.nodo?.finquero?.nombre}
            </span>
          </div>
          <span className={styles['estimate-chip']}>
            {formatQuantity(selectedOrder.qq_estimados)} qq estimados
          </span>
        </div>
      )}
      <label className={styles['field-label']}>
        Cantidad real recibida <span className={styles['field-unit']}>qq</span>
        <input
          name="qq_reales"
          type="number"
          inputMode="decimal"
          min="0.01"
          max="99999999.99"
          step="0.01"
          placeholder="58.50"
          required
        />
      </label>
      <div
        className={[styles['form-grid-two'], styles['capture-physical-grid']]
          .filter(Boolean)
          .join(' ')}
      >
        <label className={styles['field-label']}>
          Humedad <span className={styles['field-unit']}>%</span>
          <input
            name="humedad"
            type="number"
            inputMode="decimal"
            min="0"
            max="100"
            step="0.01"
            placeholder="13.5"
            required
          />
        </label>
        <label className={styles['field-label']}>
          Impurezas <span className={styles['field-unit']}>%</span>
          <input
            name="impurezas"
            type="number"
            inputMode="decimal"
            min="0"
            max="100"
            step="0.01"
            placeholder="1.2"
            required
          />
        </label>
      </div>
      <label className={styles['field-label']}>
        Fecha y hora real de captura
        <input
          name="fecha_hora_real"
          type="datetime-local"
          defaultValue={localDateTime()}
          required
        />
        <span className={styles['field-hint']}>
          <Info size={13} />
          Registra cuándo recibiste el maíz. Puedes corregirla si capturas
          después.
        </span>
      </label>
      <label className={styles['field-label']}>
        Observaciones <span className={styles['field-optional']}>Opcional</span>
        <textarea
          name="observaciones"
          rows={3}
          maxLength={255}
          placeholder="Calidad del grano, condición de sacos u otra nota"
        />
      </label>
      <button
        className={[styles['primary-button'], styles['capture-submit']]
          .filter(Boolean)
          .join(' ')}
        disabled={submitting || !orders.length}
      >
        {submitting ? 'Guardando recepción…' : 'Guardar recepción'}
      </button>
      <div className={styles['price-policy-note']}>
        <ShieldCheck
          size={14}
          aria-hidden="true"
        />
        El precio final lo valida el Jefe. Este formulario solo registra datos
        físicos.
      </div>
    </form>
  );
}
