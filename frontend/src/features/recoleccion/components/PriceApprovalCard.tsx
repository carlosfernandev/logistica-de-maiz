import { useState, type FormEvent } from 'react';
import { AlertTriangle, Check, MapPin } from 'lucide-react';
import { formatDate, formatQuantity } from '../../../shared/utils/formatters';
import type { OrdenRecoleccion, PriceResult } from '../types/recoleccion.types';

import styles from '../pages/AcopioPage.module.css';
import { cx } from '../../../shared/utils/cx';

interface PriceApprovalCardProps {
  order: OrdenRecoleccion;
  floor?: string | null;
  ceiling?: string | null;
  onConfirm: (
    receptionId: number,
    price: string,
    confirmarFueraBanda: boolean,
  ) => Promise<PriceResult>;
  onConfirmed: () => void;
}

export function PriceApprovalCard({
  order,
  floor,
  ceiling,
  onConfirm,
  onConfirmed,
}: PriceApprovalCardProps) {
  const reception = order.recepcion!;
  const [price, setPrice] = useState(order.precio_pactado || '');
  const [saving, setSaving] = useState(false);
  const [result, setResult] = useState('');
  const [error, setError] = useState('');
  const [requiereConfirmacion, setRequiereConfirmacion] = useState(false);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setSaving(true);
    setError('');
    setResult('');
    try {
      const response = await onConfirm(
        reception.id,
        price,
        requiereConfirmacion,
      );
      if (!response.confirmada) {
        setRequiereConfirmacion(true);
        setResult(
          response.mensaje ||
            'El precio está fuera de la banda configurada. Confirma nuevamente para continuar.',
        );
        setError('warning');
        return;
      }

      setRequiereConfirmacion(false);
      setResult(
        response.advertencia_precio
          ? 'Precio fuera de banda confirmado. Se creó la cuenta por pagar.'
          : 'Precio confirmado y cuenta por pagar creada.',
      );
      if (response.advertencia_precio) setError('warning');
      window.setTimeout(onConfirmed, 3500);
    } catch (exception) {
      setError(
        exception instanceof Error
          ? exception.message
          : 'No se pudo confirmar el precio.',
      );
    } finally {
      setSaving(false);
    }
  }

  return (
    <article className={styles['price-card']}>
      <div className={styles['price-card-heading']}>
        <span className={styles['receipt-number']}>
          REC.{String(reception.id).padStart(4, '0')}
        </span>
        <span className={styles['pending-badge']}>Pendiente de precio</span>
      </div>
      <div className={styles['price-card-farm']}>
        <div className={styles['price-pin']}>
          <MapPin size={17} />
        </div>
        <div>
          <strong>{order.nodo?.nombre || 'Finca'}</strong>
          <span>
            {order.nodo?.finquero?.nombre || 'Finquero'} ·{' '}
            {order.nodo?.territorio?.parroquia || 'Territorio'}
          </span>
        </div>
        <time>
          {formatDate(reception.fecha_hora_real, {
            day: '2-digit',
            month: 'short',
          })}
        </time>
      </div>
      <div className={styles['physical-summary']}>
        <span>
          <strong className={'tabular-nums'}>
            {formatQuantity(reception.qq_reales)}
          </strong>{' '}
          qq recibidos
        </span>
        <span>
          <strong className={'tabular-nums'}>
            {formatQuantity(reception.humedad)}%
          </strong>{' '}
          humedad
        </span>
        <span>
          <strong className={'tabular-nums'}>
            {formatQuantity(reception.impurezas)}%
          </strong>{' '}
          impurezas
        </span>
      </div>
      <form
        className={styles['price-confirm-form']}
        onSubmit={submit}
      >
        <label>
          Precio final <span>$/qq</span>
          <input
            type="number"
            inputMode="decimal"
            min="0.01"
            max="9999999999.99"
            step="0.01"
            value={price}
            onChange={(event) => {
              setPrice(event.target.value);
              setRequiereConfirmacion(false);
              setResult('');
              setError('');
            }}
            placeholder="18.00"
            required
          />
        </label>
        <div className={styles['price-range-note']}>
          Banda: ${floor || '—'} – ${ceiling || '—'} / qq
        </div>
        <button
          className={styles['primary-button']}
          disabled={saving || (Boolean(result) && !requiereConfirmacion)}
        >
          {saving ? (
            'Guardando…'
          ) : (
            <>
              <Check size={16} />
              {requiereConfirmacion
                ? 'Confirmar fuera de banda'
                : 'Confirmar precio'}
            </>
          )}
        </button>
      </form>
      {result && (
        <div
          className={cx(
            styles,
            error === 'warning'
              ? 'price-result warning'
              : 'price-result success',
          )}
        >
          {error === 'warning' && <AlertTriangle size={15} />}
          {result}
        </div>
      )}
      {error && error !== 'warning' && (
        <div
          className={styles['form-alert']}
          role="alert"
        >
          {error}
        </div>
      )}
    </article>
  );
}
