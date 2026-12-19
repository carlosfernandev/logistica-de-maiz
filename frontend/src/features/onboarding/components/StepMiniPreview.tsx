import type { StepPreviewVariant } from '../types/onboarding.types';

import styles from './StepMiniPreview.module.css';

interface StepMiniPreviewProps {
  variant: StepPreviewVariant;
}

interface PreviewMeta {
  title: string;
  badge: string;
  tone: 'accent' | 'primary' | 'success' | 'danger';
  rows: Array<{ label: string; value: string }>;
  barPercent?: number;
}

const PREVIEW_META: Record<StepPreviewVariant, PreviewMeta> = {
  prices: {
    title: 'Banda de precios',
    badge: 'Base $18,50',
    tone: 'accent',
    rows: [
      { label: 'Piso', value: '$17,45' },
      { label: 'Techo', value: '$19,61' },
    ],
  },
  order: {
    title: 'Orden de recolección',
    badge: 'Pendiente',
    tone: 'accent',
    rows: [
      { label: 'Finca', value: 'La Esperanza' },
      { label: 'Cantón', value: 'Vinces' },
    ],
  },
  reception: {
    title: 'Captura móvil (360px)',
    badge: 'Sin precios',
    tone: 'primary',
    rows: [
      { label: 'Peso', value: '48,50 qq' },
      { label: 'Humedad', value: '13,2 %' },
    ],
  },
  approval: {
    title: 'Aprobación de precio',
    badge: 'Por aprobar',
    tone: 'danger',
    rows: [
      { label: 'Lote', value: '48,50 qq' },
      { label: 'Cuenta', value: 'Por pagar' },
    ],
  },
  trip: {
    title: 'Viaje en ruta',
    badge: 'Abierto',
    tone: 'primary',
    rows: [
      { label: 'Camión', value: 'GBA-1024' },
      { label: 'Carga', value: '180 qq' },
    ],
    barPercent: 82,
  },
  dispatch: {
    title: 'Pedido de venta',
    badge: '03 Procesando',
    tone: 'primary',
    rows: [
      { label: 'Stock', value: '240 qq' },
      { label: 'Pedido', value: '120 qq' },
    ],
  },
  finance: {
    title: 'Caja y Saldos',
    badge: 'Inmutable',
    tone: 'success',
    rows: [
      { label: 'Por cobrar', value: '$2.450' },
      { label: 'Reversa', value: 'Con motivo' },
    ],
  },
  users: {
    title: 'Usuarios operativos',
    badge: 'Activo',
    tone: 'success',
    rows: [
      { label: 'Recolector', value: 'Permitido' },
      { label: 'Conductor', value: 'Permitido' },
    ],
  },
  catalogs: {
    title: 'Catálogos base',
    badge: 'Territorio',
    tone: 'primary',
    rows: [
      { label: 'Nodos', value: 'Finca / Acopio' },
      { label: 'Actores', value: 'Finquero / Cliente' },
    ],
  },
  capacity: {
    title: 'Capacidad de camión',
    badge: '90 %',
    tone: 'accent',
    rows: [
      { label: 'Cargado', value: '180 qq' },
      { label: 'Máximo', value: '200 qq' },
    ],
    barPercent: 90,
  },
  'close-trip': {
    title: 'Cierre y merma',
    badge: 'Cerrado',
    tone: 'danger',
    rows: [
      { label: 'Entregado', value: '177 qq' },
      { label: 'Merma', value: '3,00 qq' },
    ],
  },
};

export function StepMiniPreview({ variant }: StepMiniPreviewProps) {
  const meta = PREVIEW_META[variant];

  return (
    <div
      className={styles.frame}
      aria-hidden="true"
    >
      <header className={styles.header}>
        <span className={styles.title}>{meta.title}</span>
        <span className={`${styles.badge} ${styles[meta.tone]}`}>
          {meta.badge}
        </span>
      </header>
      <dl className={styles.rows}>
        {meta.rows.map((row) => (
          <div
            key={row.label}
            className={styles.row}
          >
            <dt>{row.label}</dt>
            <dd className="tabular-nums">{row.value}</dd>
          </div>
        ))}
      </dl>
      {typeof meta.barPercent === 'number' && (
        <div className={styles.track}>
          <div
            className={styles.fill}
            style={{ width: `${meta.barPercent}%` }}
          />
        </div>
      )}
    </div>
  );
}
