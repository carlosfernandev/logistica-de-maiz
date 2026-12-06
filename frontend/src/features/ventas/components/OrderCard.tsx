import { useState, type FormEvent } from 'react';
import {
  AlertTriangle,
  Download,
  FileText,
  PackageCheck,
  Truck,
  XCircle,
} from 'lucide-react';
import {
  formatCurrency,
  formatDate,
  formatQuantity,
} from '../../../shared/utils/formatters';
import { NextStepBanner } from '../../../shared/components/NextStepBanner';
import { StatusStepper } from './StatusStepper';
import type { EstadoPedido, Pedido } from '../types/ventas.types';

import styles from '../pages/PedidosPage.module.css';
import { cx } from '../../../shared/utils/cx';

interface Props {
  order: Pedido;
  canManage: boolean;
  availableStock: number;
  busy: boolean;
  onNavigate: (page: string) => void;
  onStatus: (
    id: number,
    status: EstadoPedido,
    received?: string,
  ) => Promise<void>;
  onInvoice: (id: number, number: string) => Promise<void>;
  onDownload: (id: number) => Promise<void>;
}
const NEXT: Partial<
  Record<
    EstadoPedido,
    { status: EstadoPedido; label: string; icon: typeof PackageCheck }
  >
> = {
  Pendiente: { status: 'Pagado', label: 'Marcar pagado', icon: PackageCheck },
  Pagado: { status: 'Procesando', label: 'Iniciar procesamiento', icon: Truck },
  Procesando: {
    status: 'Enviado',
    label: 'Confirmar entrega',
    icon: PackageCheck,
  },
};

export function OrderCard({
  order,
  canManage,
  availableStock,
  busy,
  onNavigate,
  onStatus,
  onInvoice,
  onDownload,
}: Props) {
  const [received, setReceived] = useState(order.cantidad_solicitada);
  const [invoice, setInvoice] = useState(order.numero_factura || '');
  const [showInvoice, setShowInvoice] = useState(false);
  const [error, setError] = useState('');
  const next = NEXT[order.estado];
  const requestedQq = Number(order.cantidad_solicitada || 0);
  const insufficientStock =
    (order.estado === 'Pendiente' || order.estado === 'Pagado') &&
    requestedQq > availableStock;
  const shortageQq = Math.max(0, requestedQq - availableStock);
  async function transition(status: EstadoPedido) {
    setError('');
    try {
      await onStatus(
        order.id,
        status,
        status === 'Enviado' ? received : undefined,
      );
    } catch (e) {
      setError(
        e instanceof Error ? e.message : 'No se pudo cambiar el estado.',
      );
    }
  }
  async function saveInvoice(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setError('');
    try {
      await onInvoice(order.id, invoice.trim());
      setShowInvoice(false);
    } catch (e) {
      setError(
        e instanceof Error ? e.message : 'No se pudo guardar la factura.',
      );
    }
  }
  return (
    <article className={styles['sales-order-card']}>
      <header className={styles['sales-order-header']}>
        <div>
          <span className={styles['section-kicker']}>
            PEDIDO · #{String(order.id).padStart(4, '0')}
          </span>
          <h3>
            {order.comprador?.nombre || `Comprador ${order.comprador_id}`}
          </h3>
          <p>
            {order.nodo_origen?.nombre || 'Nodo de origen'} · entrega{' '}
            {formatDate(order.fecha_entrega, {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
            })}
          </p>
        </div>
        <strong className={cx(styles, `order-total tabular-nums`)}>
          {formatCurrency(order.total)}
        </strong>
      </header>
      <StatusStepper status={order.estado} />
      {canManage && insufficientStock && (
        <NextStepBanner
          tone="warning"
          title="Stock insuficiente para despachar"
          description={`Faltan ${formatQuantity(shortageQq)} qq en ${order.nodo_origen?.nombre || 'el nodo'} (disponible: ${formatQuantity(availableStock)} qq).`}
          actionLabel="Crear orden de recolección"
          onAction={() => onNavigate('acopio')}
        />
      )}
      {canManage && !insufficientStock && next && (
        <NextStepBanner
          tone="info"
          title="Siguiente paso recomendado"
          description={
            next.status === 'Pagado'
              ? 'Registra el pago previo o inicia el procesamiento cuando corresponda.'
              : next.status === 'Procesando'
                ? 'Hay stock suficiente en el nodo origen para iniciar el despacho.'
                : 'Ingresa la cantidad recibida y confirma la entrega en destino.'
          }
          actionLabel={next.label}
          disabled={busy}
          onAction={() => void transition(next.status)}
        />
      )}
      {canManage && order.estado === 'Enviado' && (
        <NextStepBanner
          tone="success"
          title="Entrega confirmada"
          description="El pedido fue entregado. Registra el cobro correspondiente en finanzas."
          actionLabel="Registrar cobro en Caja y Saldos"
          onAction={() => onNavigate('finanzas')}
        />
      )}
      <div className={styles['sales-items-table']}>
        <div className={styles['sales-items-head']}>
          <span>Descripción</span>
          <span>Cantidad</span>
          <span>Precio / qq</span>
          <span>Subtotal</span>
        </div>
        {order.items.map((item) => (
          <div
            className={styles['sales-item-row']}
            key={item.id || item.descripcion}
          >
            <strong>{item.descripcion}</strong>
            <span className={'tabular-nums'}>
              {formatQuantity(item.qq_solicitados)} qq
            </span>
            <span className={'tabular-nums'}>
              {formatCurrency(item.precio_qq)}
            </span>
            <strong className={'tabular-nums'}>
              {formatCurrency(item.subtotal)}
            </strong>
          </div>
        ))}
      </div>
      {order.cantidad_recibida && (
        <div className={styles['received-summary']}>
          <PackageCheck size={15} /> Recibido:{' '}
          <strong className={'tabular-nums'}>
            {formatQuantity(order.cantidad_recibida)} qq
          </strong>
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
      <footer className={styles['sales-order-actions']}>
        {order.numero_factura ? (
          <span className={styles['invoice-chip']}>
            <FileText size={14} /> Factura {order.numero_factura}
          </span>
        ) : (
          canManage &&
          order.estado !== 'Cancelado' && (
            <button
              className={styles['text-action']}
              onClick={() => setShowInvoice((v) => !v)}
            >
              <FileText size={14} /> Registrar factura
            </button>
          )
        )}
        {order.comprobante_disponible && (
          <button
            className={styles['text-action']}
            onClick={() => void onDownload(order.id)}
          >
            <Download size={15} /> Descargar comprobante
          </button>
        )}
        {canManage && next && (
          <>
            {next.status === 'Enviado' && (
              <label className={styles['received-input']}>
                Recibido (qq)
                <input
                  type="number"
                  min="0.01"
                  step="0.01"
                  value={received}
                  onChange={(e) => setReceived(e.target.value)}
                />
              </label>
            )}
            <button
              className={[styles['primary-button'], styles['small-action']]
                .filter(Boolean)
                .join(' ')}
              disabled={
                busy || (next.status === 'Procesando' && insufficientStock)
              }
              onClick={() => void transition(next.status)}
            >
              {next.label}
            </button>
            <button
              className={styles['cancel-order-button']}
              disabled={busy}
              onClick={() => void transition('Cancelado')}
            >
              <XCircle size={15} />
              Cancelar
            </button>
          </>
        )}
        {order.estado === 'Cancelado' && (
          <span className={styles['cancelled-chip']}>
            <AlertTriangle size={14} /> Pedido cancelado
          </span>
        )}
        {showInvoice && (
          <form
            className={styles['invoice-form']}
            onSubmit={saveInvoice}
          >
            <label>
              Número de factura externa
              <input
                value={invoice}
                onChange={(e) => setInvoice(e.target.value)}
                maxLength={100}
                placeholder="001-002-00004589"
                required
              />
            </label>
            <button
              className={[styles['primary-button'], styles['small-action']]
                .filter(Boolean)
                .join(' ')}
              disabled={busy}
            >
              Guardar número
            </button>
          </form>
        )}
      </footer>
    </article>
  );
}
